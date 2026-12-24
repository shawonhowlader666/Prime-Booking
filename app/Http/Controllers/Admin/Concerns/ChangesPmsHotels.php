<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Concerns;

use App\Exceptions\PmsRefused;
use App\Exceptions\PmsUnreachable;
use App\Models\ActivityLog;
use App\Models\PmsHotel;
use Closure;
use Illuminate\Http\RedirectResponse;

/** Changes to a hotel's PMS account: ask the PMS, record who did it, show the answer. */
trait ChangesPmsHotels
{
    /**
     * Run a change that needs the PMS and show its answer.
     *
     * @param string|null $to page to return to; else the list when asked from there, else the hotel's page
     */
    private function attempt(PmsHotel $hotel, Closure $change, bool $back = true, ?string $to = null): RedirectResponse
    {
        $to ??= request('from') === 'list' ? route('admin.pms.index') : route('admin.pms.show', $hotel);
        try {
            $message = $change();
        } catch (PmsRefused | PmsUnreachable $e) {
            return ($back || $hotel->state === PmsHotel::DRAFT ? redirect()->to($to) : back()->withInput())->with('error', $e->getMessage());
        }

        return redirect()->to($to)->with('success', $message);
    }

    private function log(string $action, PmsHotel $hotel, string $description): void
    {
        ActivityLog::create([
            'user_id'     => auth()->id(),
            'user_name'   => auth()->user()?->name,
            'action'      => $action,
            'model_type'  => 'PmsHotel',
            'model_id'    => $hotel->id,
            'description' => mb_substr($description, 0, 250),
            'ip_address'  => request()->ip(),
        ]);
    }
}
