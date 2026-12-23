<?php

declare(strict_types=1);

namespace App\Services\Staff;

use App\Models\StaffHoliday;
use App\Models\StaffMember;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriodImmutable;

/** Office time (the site's own zone, the app clock is UTC) and which days a person works. */
class WorkCalendar
{
    /** @var array<string,array<string,string>> year => [date => name] */
    private array $holidays = [];

    public function zone(): string
    {
        return site_tz();
    }

    public function now(): CarbonImmutable
    {
        return CarbonImmutable::now($this->zone());
    }

    public function today(): CarbonImmutable
    {
        return $this->now()->startOfDay();
    }

    /** A clock time on a work date, as a moment. */
    public function at(string $date, string $time): CarbonImmutable
    {
        return CarbonImmutable::parse("{$date} {$time}", $this->zone());
    }

    public function holidayName(string $date): ?string
    {
        $year = substr($date, 0, 4);
        $this->holidays[$year] ??= StaffHoliday::whereBetween('holiday_date', ["{$year}-01-01", "{$year}-12-31"])->get()
            ->mapWithKeys(fn (StaffHoliday $h) => [$h->holiday_date->toDateString() => $h->name])->all();

        return $this->holidays[$year][$date] ?? null;
    }

    /** Why nobody expects this person on that day, or null when it is a working day. */
    public function dayOff(StaffMember $member, CarbonImmutable $day): ?string
    {
        if ($holiday = $this->holidayName($day->toDateString())) {
            return $holiday;
        }

        return in_array($day->isoWeekday(), array_map('intval', $member->weekly_off ?? []), true) ? 'Weekly off' : null;
    }

    /** @return list<string> the dates in the range on which the person should work */
    public function workingDays(StaffMember $member, string $from, string $to): array
    {
        $days = [];
        foreach (CarbonPeriodImmutable::create($from, $to) as $day) {
            if ($this->dayOff($member, CarbonImmutable::parse($day)) === null) {
                $days[] = $day->toDateString();
            }
        }

        return $days;
    }
}
