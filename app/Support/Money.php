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
}
