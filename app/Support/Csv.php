<?php

namespace App\Support;

use App\Tenancy\TenantContext;
use Closure;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** A list as a file for Excel, written row by row so a long one does not fill the memory. */
class Csv
{
    /**
     * @param  list<string>  $head
     * @param  Closure(): iterable<mixed>  $rows
     * @param  Closure(mixed): list<mixed>  $line
     */
    public static function download(string $name, array $head, Closure $rows, Closure $line): StreamedResponse
    {
        // The file is written after the request has left the hotel, so the hotel is entered again.
        $tenant = app(TenantContext::class);
        $hotel = $tenant->hotel();

        return response()->streamDownload(fn () => $tenant->runFor($hotel, function () use ($head, $rows, $line) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF"); // Excel shows Bangla names right only with this mark.
            fputcsv($file, $head);
            foreach ($rows() as $row) {
                fputcsv($file, array_map(self::cell(...), $line($row)));
            }
            fclose($file);
        }), $name.'-'.date('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Excel runs a text that starts like a formula. A quote in front keeps a guest's name a name. */
    private static function cell(mixed $value): mixed
    {
        return is_string($value) && ! is_numeric($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
