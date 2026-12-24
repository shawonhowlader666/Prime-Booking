<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PmsHotel;
use App\Models\PmsPayment;
use App\Services\Pms\PmsClient;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Super admin: all hotels' PMS plans, use and money on one page. */
class PmsOverviewController extends Controller
{
    /** A working hotel nobody opened for this long needs a call. */
    private const QUIET_DAYS = 7;

    public function index(PmsClient $client)
    {
        $open    = PmsHotel::open()->orderBy('name')->get();
        $working = $open->reject->isLocked();
        [$from, $to] = $this->month(now(site_tz())->format('Y-m'));
        $sum = fn (string $key) => (int) $open->sum(fn (PmsHotel $h) => $h->usage($key) ?? 0);

        return view('admin.pms.overview', [
            'configured' => $client->isConfigured(),
            'totals'     => [
                'open'     => $open->count(),
                'working'  => $working->count(),
                'locked'   => $open->count() - $working->count(),
                'monthly'  => (float) $working->sum('monthly_fee'),
                'received' => (float) PmsPayment::whereBetween('created_at', [$from, $to])->sum('amount'),
                'users'    => $sum('users_active'),
                'bookings' => $sum('bookings_this_month'),
                'records'  => $sum('records'),
                'photos'   => $sum('photo_bytes'),
            ],
            // The one that ends first is on top; locked ones have already ended.
            'attention'  => $open->filter(fn (PmsHotel $h) => $h->isLocked() || ($h->daysLeft() !== null && $h->daysLeft() <= 7))
                ->sortBy(fn (PmsHotel $h) => $h->daysLeft() ?? PHP_INT_MAX)->take(15),
            'quiet'      => $working->filter(fn (PmsHotel $h) => is_array($h->remote['usage'] ?? null) && $h->opened_at?->lt(now()->subDays(self::QUIET_DAYS))
                && (! $h->usage('last_seen_at') || Carbon::parse($h->usage('last_seen_at'))->lt(now()->subDays(self::QUIET_DAYS))))->take(15),
            'plans'      => $open->groupBy('plan')->map(fn ($hotels) => ['hotels' => $hotels->count(), 'fee' => (float) $hotels->reject->isLocked()->sum('monthly_fee')])->sortByDesc('hotels'),
            'payments'   => PmsPayment::with('hotel:id,name', 'recorder:id,name')->latest('id')->limit(8)->get(),
            'readAt'     => $open->min('remote_checked_at'),
        ]);
    }

    public function payments(Request $request)
    {
        $month  = (string) $request->query('month', '');
        $month  = preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $month) ? $month : now(site_tz())->format('Y-m');
        $search = is_string($request->query('search')) ? trim($request->query('search')) : '';
        [$from, $to] = $this->month($month);

        $payments = PmsPayment::whereBetween('created_at', [$from, $to])
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('reference', 'like', $like = '%' . addcslashes($search, '%_\\') . '%')
                ->orWhereHas('hotel', fn ($q) => $q->where('name', 'like', $like)->orWhere('code', 'like', $like))));

        return view('admin.pms.payments', [
            'month'    => $month,
            'search'   => $search,
            'total'    => (float) (clone $payments)->sum('amount'),
            'payments' => $payments->with('hotel:id,name,code', 'recorder:id,name')->latest('id')->paginate(per_page(20))->withQueryString(),
        ]);
    }

    /** First and last moment of a month on the site's clock, in the time the database keeps. */
    private function month(string $month): array
    {
        $first = CarbonImmutable::parse("{$month}-01", site_tz());

        return [$first->setTimezone(config('app.timezone')), $first->endOfMonth()->setTimezone(config('app.timezone'))];
    }
}
