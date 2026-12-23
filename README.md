# Prime PMS

Hotel management for one hotel or many: front desk, bills, housekeeping, staff and salary, stock, extra services and transport. Every hotel sees only its own data. Works for a small guest house and for a large hotel; the menu follows the modules of the hotel's plan.

Hotels are opened, changed, paused and closed from the Prime Booking admin panel. There is no sign-up here.

## Install

```bash
composer install --no-dev --optimize-autoloader
cp .env.example .env          # fill in the database, mail and PRIME_BOOKING_* values
php artisan key:generate
php artisan migrate --force
php artisan storage:link
php artisan optimize
```

Point the web server at `public/`. There is no JavaScript build step.

Add one cron line. It runs the night audit, availability messages, the queue and clean-up:

```
* * * * * cd /path/to/prime-pms && php artisan schedule:run >> /dev/null 2>&1
```

Keep `APP_KEY` safe and backed up with the database. Guest ID numbers and payment keys cannot be read without it.

## Backups

`php artisan pms:backup` runs every night at 02:30 and keeps 14 days. Set `PMS_BACKUP_PATH` to a folder outside the website, and copy that folder to another computer regularly: a copy on the same server does not survive losing the server. Room photos in `storage/app/public` are not in it.

To restore: `gunzip < pms_DATE.sql.gz | mysql DATABASE`, with the same `APP_KEY`.

## Connection with Prime Booking

Set the same `PRIME_BOOKING_SECRET` (32 characters or more) in both applications, and the address of the other one in each. Every request is signed with HMAC-SHA256 and accepted once, for five minutes.

To change the secret without a break: put the old value in `PRIME_BOOKING_PREVIOUS_SECRET` on both sides, set the new `PRIME_BOOKING_SECRET`, and empty the previous one later.

| Direction | What |
| --- | --- |
| Prime Booking to PMS | `/api/v1/platform/...`: hotels, plans, room types, holds, bookings, support sign-in |
| PMS to Prime Booking | free rooms per night, and check-in, check-out and no-show |

## Practice data

```bash
DEMO_PASSWORD=choose-one php artisan db:seed --class=DemoSeeder
```

Makes a guest house, a 3 star and a 5 star hotel. It refuses to run in production.

## Tests

```bash
php vendor/bin/phpunit
```

## Where things are

- `config/pms.php`: modules, permissions, roles, connection settings
- `app/Services/ReservationService.php`: the life of a booking
- `app/Services/AvailabilityService.php`: the only place that decides whether a room is free
- `app/Services/FolioBillingService.php`: the only place that writes charges and payments
- `app/Services/PrimeBooking/`: everything about Prime Booking
- `app/Tenancy/`: keeps hotels apart
- `lang/bn.json`: Bangla text

## Demo

`demo.bat` starts the PMS on this computer with a separate database (`prime_pms_demo`) and a 5 star hotel that has data on every page. `demo.bat fresh` makes the data again with today's dates.

## A hotel's own web address

Write the address in the hotel's PMS account on Prime Booking, add the domain as a website with SSL in hPanel, then run `bash connect_domain.sh hotelname.com`. The hotel sees its own name there and only its people can sign in. Links use the address after `pms:check-domains` (hourly) has seen it work; until then they use `APP_URL`.
