<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Inquiry;
use App\Models\Payout;
use App\Models\Review;
use App\Models\SearchLog;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\Auth\AdminAccess;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * The live headline strip in the admin top bar: the newest things people did on the site.
 *
 * Every line comes from a stored row. A staff member only gets lines from the menus they may open.
 */
class ActivityTicker
{
    public const LIMIT = 20;

    /** @return list<array{icon:string,tone:string,who:string,text:string,detail:string,time:string,at:int,url:?string}> */
    public static function for(?User $user): array
    {
        if (! $user) {
            return [];
        }

        // One admin polls every 25 seconds from every open tab: answer those from a short cache.
        return Cache::remember('pb_activity_ticker_' . $user->id, 15, fn () => self::build($user));
    }

    private static function build(User $user): array
    {
        $may = fn (string $permission): bool => AdminAccess::can($user, $permission);
        $items = [];

        if ($may('bookings.view')) {
            foreach (Booking::with('property:id,name')->latest('id')->limit(8)->get() as $b) {
                $items[] = self::item(
                    'fa-calendar-check', 'green', (string) ($b->guest_name ?: 'Guest'),
                    'booked ' . ($b->property?->name ?? 'a stay'),
                    array_filter([
                        $b->booking_reference,
                        $b->check_in && $b->check_out ? Carbon::parse($b->check_in)->format('d M') . ' – ' . Carbon::parse($b->check_out)->format('d M') : null,
                        $b->nights ? $b->nights . ' ' . Str::plural('night', (int) $b->nights) : null,
                        '৳' . number_format((float) $b->total_price),
                        'payment ' . ($b->payment_status ?: 'pending'),
                        $b->guest_phone,
                    ]),
                    $b->created_at, self::url('admin.bookings.show', $b->id)
                );
                if ($b->cancelled_at) {
                    $items[] = self::item(
                        'fa-ban', 'red', (string) ($b->guest_name ?: 'Guest'), 'booking cancelled',
                        [$b->booking_reference, $b->property?->name, '৳' . number_format((float) $b->total_price)],
                        Carbon::parse($b->cancelled_at), self::url('admin.bookings.show', $b->id)
                    );
                }
            }
        }

        if ($may('users.view')) {
            foreach (User::latest('id')->limit(5)->get(['id', 'name', 'email', 'phone', 'role', 'city', 'created_at']) as $u) {
                $items[] = self::item(
                    'fa-user-plus', 'blue', (string) $u->name, 'opened a ' . str_replace('_', ' ', (string) $u->role) . ' account',
                    array_filter([$u->email, $u->phone, $u->city]),
                    $u->created_at, self::url('admin.users.show', $u->id)
                );
            }
        }

        if ($may('reviews.view')) {
            foreach (Review::with('property:id,name')->latest('id')->limit(4)->get() as $r) {
                $items[] = self::item(
                    'fa-star', 'amber', (string) ($r->guest_name ?: 'Guest'),
                    'rated ' . ($r->property?->name ?? 'a hotel') . ' ' . rtrim(rtrim(number_format((float) $r->rating, 1), '0'), '.') . '★',
                    array_filter([Str::limit(trim((string) $r->comment), 90), 'status ' . $r->status]),
                    $r->created_at, self::url('admin.reviews.index')
                );
            }
        }

        if ($may('inquiries.view')) {
            foreach (Inquiry::latest('id')->limit(4)->get() as $q) {
                $items[] = self::item(
                    'fa-envelope-open-text', 'violet', (string) ($q->name ?: 'Visitor'), 'sent an inquiry',
                    array_filter([Str::limit((string) $q->subject, 70), $q->phone, $q->email, $q->replied_at ? 'answered' : 'not answered yet']),
                    $q->created_at, self::url('admin.inquiries.index')
                );
            }
        }

        if ($may('support.view')) {
            foreach (SupportTicket::with('user:id,name')->latest('id')->limit(4)->get() as $t) {
                $items[] = self::item(
                    'fa-headset', 'violet', (string) ($t->user?->name ?? 'Partner'), 'opened support ticket ' . $t->ticket_number,
                    array_filter([Str::limit((string) $t->subject, 70), $t->category, 'priority ' . $t->priority, 'status ' . $t->status]),
                    $t->created_at, self::url('admin.support.show', $t->id)
                );
            }
        }

        if ($may('payouts.view')) {
            foreach (Payout::latest('id')->limit(4)->get() as $p) {
                $items[] = self::item(
                    'fa-money-bill-transfer', 'amber', (string) ($p->vendor_name ?: 'Partner'), 'payout ' . $p->status,
                    array_filter(['৳' . number_format((float) $p->amount), $p->payment_method, $p->reference_number]),
                    $p->created_at, self::url('admin.payouts.index')
                );
            }
        }

        if ($may('search-insights.view')) {
            foreach (SearchLog::with('user:id,name')->latest('id')->limit(5)->get() as $s) {
                $items[] = self::item(
                    'fa-magnifying-glass', 'slate', (string) ($s->user?->name ?? 'A visitor'),
                    'searched ' . ($s->resolved_city ?: ($s->query !== '' ? '"' . Str::limit((string) $s->query, 40) . '"' : 'hotels')),
                    array_filter([
                        $s->check_in && $s->check_out ? Carbon::parse($s->check_in)->format('d M') . ' – ' . Carbon::parse($s->check_out)->format('d M') : null,
                        $s->guests . ' ' . Str::plural('guest', (int) $s->guests),
                        $s->result_count . ' ' . Str::plural('result', (int) $s->result_count),
                        $s->resulted_in_booking ? 'led to a booking' : null,
                    ]),
                    $s->created_at, self::url('admin.search-insights.index')
                );
            }
        }

        if ($may('activity-log.view')) {
            $logs = ActivityLog::with('user:id,role')->latest('id')->limit(12)->get();
            foreach ($logs as $log) {
                [$icon, $tone, $verb] = match ($log->action) {
                    'login' => ['fa-right-to-bracket', 'violet', 'signed in'],
                    'logout' => ['fa-right-from-bracket', 'slate', 'signed out'],
                    'created' => ['fa-circle-plus', 'green', 'added a ' . self::noun($log->model_type)],
                    'updated' => ['fa-pen', 'blue', 'changed a ' . self::noun($log->model_type)],
                    'deleted' => ['fa-trash', 'red', 'deleted a ' . self::noun($log->model_type)],
                    default => ['fa-bolt', 'amber', str_replace('_', ' ', (string) $log->action)],
                };
                $role = $log->user?->role ? str_replace('_', ' ', (string) $log->user->role) : null;
                $items[] = self::item(
                    $icon, $tone, (string) $log->user_name, $verb,
                    array_filter([
                        in_array($log->action, ['login', 'logout'], true) ? null : Str::limit((string) $log->description, 110),
                        $role,
                        $log->ip_address ? 'IP ' . $log->ip_address : null,
                        self::device($log->user_agent),
                    ]),
                    $log->created_at, self::url('admin.activity.index')
                );
            }
        }

        usort($items, fn (array $a, array $b): int => $b['at'] <=> $a['at']);

        return array_slice($items, 0, self::LIMIT);
    }

    /** @param array<int, mixed> $detail */
    private static function item(string $icon, string $tone, string $who, string $text, array $detail, mixed $when, ?string $url): array
    {
        $when = $when ? Carbon::parse($when) : null;

        return [
            'icon' => $icon,
            'tone' => $tone,
            'who' => Str::limit(trim($who), 40),
            'text' => $text,
            'detail' => implode(' · ', array_map(fn ($d): string => trim((string) $d), array_values($detail))),
            'time' => $when ? $when->diffForHumans(null, true, true) . ' ago' : '',
            'clock' => $when ? $when->copy()->timezone(site_tz())->format('d M, h:i A') : '',
            'at' => $when ? $when->getTimestamp() : 0,
            'url' => $url,
        ];
    }

    private static function url(string $route, mixed ...$parameters): ?string
    {
        return Route::has($route) ? route($route, $parameters) : null;
    }

    private static function noun(?string $modelType): string
    {
        return $modelType ? Str::lower(Str::headline(class_basename($modelType))) : 'record';
    }

    /** "Chrome on Windows" from a browser's user agent line; null when it says nothing useful. */
    private static function device(?string $agent): ?string
    {
        if (! $agent) {
            return null;
        }
        $browser = match (true) {
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'OPR/') => 'Opera',
            str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'Chrome/') => 'Chrome',
            str_contains($agent, 'Safari/') => 'Safari',
            default => null,
        };
        $system = match (true) {
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'iPhone'), str_contains($agent, 'iPad') => 'iOS',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Mac OS') => 'Mac',
            str_contains($agent, 'Linux') => 'Linux',
            default => null,
        };

        return $browser || $system ? trim(($browser ?? 'Browser') . ($system ? ' on ' . $system : '')) : null;
    }
}
