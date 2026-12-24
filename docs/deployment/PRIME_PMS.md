# Connecting Prime PMS

Prime Booking and Prime PMS are two applications that talk over signed HTTPS requests.

## First time

1. Make one secret: `php -r "echo bin2hex(random_bytes(32));"`
2. Prime Booking `.env`: `PMS_URL=https://<pms address>` and `PMS_SECRET=<secret>`
3. PMS `.env`: `PRIME_BOOKING_URL=https://<prime booking address>` and `PRIME_BOOKING_SECRET=<the same secret>`
4. On both servers: `php artisan migrate --force`, then `php artisan config:cache`
5. On both servers the cron job `* * * * * php artisan schedule:run` must run. It sends the queue and retries.
6. Both server clocks must be right. A request older than 5 minutes is refused.

## Daily use (super admin)

Hotel PMS in the side menu. Overview shows plans, use and money of all hotels. Accounts: open an account, check papers, record payments, suspend, close, enter a hotel for support.

- A hotel does not have to be on Prime Booking. It can be linked later from Edit.
- After opening, the hotel adds its rooms in the PMS. Until a room type has rooms there, Prime Booking sells by its own number.
- "Bookings that need attention" lists bookings the PMS refused, could not receive yet, or that are over-booked.

## Changing the secret

Set the old value as `PMS_PREVIOUS_SECRET` / `PRIME_BOOKING_PREVIOUS_SECRET` on both servers, then the new value as the secret on both, then remove the old one.

## Papers

Files are in `storage/app/private/pms-documents`. They are not in the database backup, so back up this folder too.
