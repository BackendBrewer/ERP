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
