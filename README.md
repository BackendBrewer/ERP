<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## ERP production rollout

- Serve only the `public` directory over HTTPS. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` to the canonical HTTPS URL, and `SESSION_SECURE_COOKIE=true`. Keep the existing `APP_KEY` when upgrading an installation. Keep `AUTH_SELF_REGISTRATION=false` for staff-only portals. Configure the reverse proxy to preserve the canonical host if there is one.
- Build assets with `npm ci --ignore-scripts` and `npm run build`. Install PHP packages with `composer install --no-dev --optimize-autoloader`. From the new release, run `php artisan migrate --force`, `php artisan db:seed --class=PermissionSeeder --force`, and `php artisan optimize`.
- Run `php artisan erp:protect-photos` after backing up existing uploads. This moves existing student and staff photos into private storage after verifying the copies. Serve academy branding from the existing public storage link. On non-Apache servers, block direct access to `/storage/student_photos/` and `/storage/staff_photos/` during rollout and purge any cached copies.
- Rotate the password and revoke active sessions for any superadmin created by the old default seeder. For a new installation, seed roles and permissions with `php artisan db:seed --force`, then create the account interactively with `php artisan erp:create-superadmin admin@example.com "ERP Administrator"`.
- Review staff grants for `manage classes`, `manage subjects`, `edit students`, `delete students`, and `manage inquiries`. Read permissions give access to the module. The corresponding write permission authorizes changes. `manage admissions` also grants inquiry creation and editing to users who can view inquiries.
- Set `AUTH_REQUIRE_VERIFIED_EMAIL=true` after mail delivery is configured and verified. Provisioned staff who have yet to confirm their address will be prompted to request a verification link. Self-registered users always verify their address before accessing the portal.
- Set `ATTENDANCE_SMS_URL` and `ATTENDANCE_SMS_TOKEN` to an HTTPS gateway that accepts the same bearer token and JSON request format as the result SMS gateway. Attendance records are marked sent only when the gateway accepts the message.

## Academic sessions and fee billing (v1)

- Back up your local database, then run `php artisan migrate` and `php artisan db:seed --class=PermissionSeeder`. Never use `migrate:fresh` on real data.
- As Principal, open **Academic Sessions** and enter the current session. Opening a later session immediately closes the previous roster and snapshots active students in their current placements; existing history is preserved. Open the next session only at rollover. Verify student placements and tuition on the existing student profiles before billing.
- In **Fees & Cash Closing**, issue a monthly bill per student by class or section. A run uses each student's monthly tuition and any fee heads explicitly selected for the batch; skips zero-total students; and will never replace bills for the same student and month. Corrections to unpaid balances use separate approved credits, not edits to original bills.
- Grant finance staff `view fee`, plus `generate fee bills` or `collect fee` as needed. Fee reminders also require `send sms`. Credit request and approval use `manage fee discounts` and `approve fee credits`; a second authorized staff account must approve. A paid refund, payment reversal, opening-balance import and carry-forward credit are not part of v1.
- **Daily closing** uses the academy reporting date, totals accepted entries by payment method, and does not call a bank or send funds. Use the numbered receipt for the local record. Hard deletion is blocked for students with invoices; use archive when required.
- Tests: `php artisan test --filter=AcademicSessionsFeesTest` (in-memory SQLite).

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Fee office workflow

On an isolated demo database, apply the academic-session and fee-office migrations and seed permissions before opening Fees & Cash Closing.

- Search by student ID or name. Open the target invoice to compare the selected month with earlier balances, record a full or partial payment, and print or reprint the numbered receipt.
- Configure additional fee heads with a positive amount; activate them for future use. Select fees deliberately when issuing a class/section batch. The issued bill retains the original labels and amounts even if a head is later changed or disabled.
- Use **Print existing section challans** to print issued bills separately; this never issues a new bill. Legacy v1 bills without charge lines retain their recorded totals. Credits must still be approved by a different authorized user.
- Filter **Past due only**, select bills, preview the recipient and message, then confirm the batch. The history distinguishes queued, rejected, skipped, gateway-accepted, and uncertain outcomes. One reminder per invoice per report date is allowed. Confirmed rejections may be retried that day up to three attempts; uncertain outcomes should be checked with the provider rather than automatically resent.

Fee SMS is disabled until `FEE_SMS_URL` and `FEE_SMS_TOKEN` are configured. Use an HTTPS provider endpoint that accepts bearer auth and JSON `to` / `message` and respects the `Idempotency-Key` header. By default reminders use the dedicated `fee-reminders` queue on the database connection:

```sh
php artisan queue:work database --queue=fee-reminders --tries=1 --timeout=20
```

Gateway acceptance does not confirm handset delivery. Run the acceptance tests with in-memory SQLite and HTTP fakes; do not send live parent SMS during setup.

The Students Directory also includes Admissions by date (with a printable, date-filtered PDF) and printable section/student ID cards. Cards show the academy, student name, roll number, and class/section only; they do not implement a QR scanner.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
