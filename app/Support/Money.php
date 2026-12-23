<?php

namespace App\Support;

/** Taka the way it is written in Bangladesh: ৳12,34,567.50 */
class Money
{
    public static function format(int|float|string|null $amount): string
    {
        if ($amount === null) {
            return '—';
        }
        $amount = round((float) $amount, 2);
        [$whole, $paisa] = explode('.', number_format(abs($amount), 2, '.', ''));
        $last = substr($whole, -3);
        $rest = substr($whole, 0, -3);
        $grouped = $rest === '' ? $last : preg_replace('/\B(?=(\d{2})+$)/', ',', $rest).','.$last;

        return ($amount < 0 ? '-' : '').'৳'.$grouped.($paisa === '00' ? '' : '.'.$paisa);
    }

    /** @return list<float> $parts amounts that add up to exactly $amount; the last one carries the leftover paisa */
    public static function split(float $amount, int $parts): array
    {
        $cents = (int) round($amount * 100);
        $share = intdiv($cents, $parts);
        $list = array_fill(0, $parts, $share / 100);
        $list[$parts - 1] = ($share + $cents - $share * $parts) / 100;

        return $list;
    }
}
