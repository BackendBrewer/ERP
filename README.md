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

The Students Directory includes Admissions by date, printable student ID cards and QR check-in. For new admissions, the class determines monthly base tuition: PKR 4,000 below matric, PKR 6,000 for matric and PKR 7,000 for intermediate. A positive Fee Adjustment reduces the admission Net Charges, not recurring monthly invoices. Editing the same class preserves existing tuition; changing the class in Edit Student sets the new default without changing issued invoices.

## Communication

The **Communication** sidebar combines a staff notice inbox, reusable templates,
SMS campaigns, and campaign history. Existing class announcements, absence SMS,
result SMS, and (when present) fee reminders still use their existing workflows.

1. In a backed-up environment, run the new migration and update the permission catalog:
   `php artisan migrate` and `php artisan db:seed --class=PermissionSeeder`.
2. Verified staff can sign into their own notice inbox. Grant `send communication sms`
   for SMS, `publish communication notices` for notices, and `manage communication`
   for academy-wide scope, all campaign history, and template administration.
   Principals have the standard full academy access; vice principals have
   academy-wide scope and need the applicable sending permissions. Other senders
   can address authorized sections only and see their own in-scope history.
3. Save a template or type a message using `{{name}}`, `{{academy}}`, `{{class}}`,
   `{{section}}`, or `{{student_id}}`. Staff messages fill only the first two
   variables. The preview skips invalid contacts and duplicate numbers. SMS
   uses the contact saved on the active student record, or the staff phone for
   staff campaigns. In-app notices go to staff accounts; there is no guardian portal.
4. Review the preview, then explicitly confirm. The preview expires in 15
   minutes and must be repeated when a recipient or rendered message changes.
   Limit each campaign to 250 source records. Rendered SMS is limited to 500
   characters and may cost multiple provider segments. Only contact audiences
   authorized by academy policy to receive these messages.

### WhatsApp from your own number

Open **Academy Setup → Settings → Academy WhatsApp** to link the academy’s
default WhatsApp number by QR. Send a direct message from
**Communication → WhatsApp**. See the [WhatsApp setup guide](docs/whatsapp.md).

### SMS gateway integration

SMS is off until `COMMUNICATION_SMS_URL` and `COMMUNICATION_SMS_TOKEN` are set.
Configure the gateway (or a small provider adapter) to accept an HTTPS POST with
bearer authentication, JSON fields `to`, `message`, `client_reference`, and
the `Idempotency-Key` header. The same reference/key is used for every
attempt. Jobs skip changed contacts and campaigns older than 24 hours rather
than sending stale content. A successful response means accepted; for delivery tracking it must
include an `id` field. Explicit HTTP rejections can be retried from history,
up to three attempts. Timeouts/ambiguous outcomes are not retried automatically;
check the provider before sending a replacement.

Run the dedicated worker after setup:

```sh
php artisan queue:work database --queue=communication-sms --tries=1 --timeout=20
```

Configure `COMMUNICATION_WEBHOOK_SECRET` (at least 32 bytes) for verified delivery.
The adapter should post JSON to `/api/communication/sms-receipt` with
`client_reference`, gateway `id`, and `status` (`delivered` or `undelivered`).
Set `X-Communication-Timestamp` to current Unix seconds and
`X-Communication-Signature` to lowercase hex HMAC-SHA256 of
`timestamp + '.' + raw JSON` with the webhook secret. Keep secrets out of Git.
A signed receipt with the same sender reference and gateway ID is required
before the UI reports handset delivery. Replays are idempotent. Existing
attendance/result/fee SMS adapters and histories are not rewritten.

Run feature tests on an in-memory SQLite database with fake HTTP and queue
providers. Do not configure real secrets for the tests or run migrations
against live family data as part of verification.

## Student ID cards

Open **Students → Student ID Cards** for a class section, or print an individual card from the student profile. Use A4 at 100% scale (Actual size), with browser headers and footers disabled.

The verification QR is generated locally, with no external QR service. Before printing, set `APP_URL` to the stable ERP address reachable from the scanning phone. Use HTTPS for a deployed ERP. For a local phone test, use a private LAN address on a trusted network rather than `127.0.0.1`. Do not expose the local development server to the internet. When the address or application key changes, reprint affected cards.

The verification page is read-only and only shows the academy name, initials and the last two roll-number characters for an active student at an enabled academy. It does not show the full student record. A verified result does not prove that the person holding the card is the student.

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

### QR attendance from a student ID card

Open **Attendance & Leave → Mark Attendance**, then select **Start camera** and allow access, take or choose a photo of the card, or paste the card's QR link. The front and rear camera choices are preferences; the browser uses an available camera if the preferred one is missing. Live camera access requires HTTPS or localhost and browser permission; for a phone using a plain HTTP LAN address, use the photo picker or the six-digit Std. ID. Photos and camera frames are decoded on the device. Existing academy-wide attendance permissions apply, and re-scanning on the same day does not replace the original check-in. The public card verification page never marks attendance. A QR identifies a student record, not the person holding the card: staff should check the printed name/photo as needed.

### Coordinator face check-in pilot (off by default)

Use only in a local test environment, after enabling ATTENDANCE_FACE_PILOT=true and running npm install and npm run build. From the Principal dashboard, open Face Attendance to grant or remove access for each Class Coordinator. The same controls are also available in HR → Advanced Rights. The coordinator also needs Mark Attendance on that assigned section. Removing the grant blocks the scanner and new check-ins without changing their other attendance rights. The coordinator must deliberately save a face reference and confirm a suggested match before today's attendance is recorded. The pilot does not include liveness detection or enroll from student profile photos. It is not intended for unattended or production use.

The same signed-in coordinator must use the same browser, device, section and ERP URL to reuse references. Encrypted references stay in that browser and expire for use after 30 days; expired or out-of-section references are removed when the local list is read. Use the Remove or Clear controls (or clear the site's browser data) for immediate deletion. No camera frames or face reference are sent to the server. Only the confirmed student ID is sent; no enrollment migration is required. Use standard attendance when a match is absent, ambiguous, or unsuitable.


### WhatsApp test queue

With Meta test credentials configured locally, run `php artisan whatsapp:test --queue`
and confirm the single verified test recipient. In a separate terminal run:

```sh
php artisan queue:work database --queue=communication-whatsapp-test --timeout=20
```

The database queue and cache tables must already exist. The test worker spaces API
attempts by at least 15 seconds, pauses the pilot after a provider rate-limit
response, and does not automatically resend an uncertain attempt. This is not
a parent broadcast queue. No token or recipient is stored in its job payload.

### Before a live pilot

- First confirm mocked SMS/WhatsApp tests pass. For a live test, use provider test credentials and a separately opted-in test handset, not a parent list. Keep tokens and the recipient in the local environment. Run php artisan whatsapp:test first for configuration only. Verify a sent test on the handset or with a verified delivery receipt; provider acceptance alone is not delivery.
- Print one dummy student card on A4 at Actual size (100%). Scan it on the intended phone on a trusted connection. Check the public verification page, then staff check-in (including a repeat scan) and the photo-picker fallback if camera access is unavailable.
- Test face check-in only as a supervised local pilot, using consenting adults and dummy students. Include different lighting, a non-match and a camera-permission denial; confirm manual attendance works as a fallback. Clear test references afterwards. Passing a simulated-camera check does not establish face-match accuracy.
