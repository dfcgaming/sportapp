# Sportmaat

A private shared sports planner for two people. Each person can add one-off availability and recurring weekly blocks; the dashboard finds shared one-hour windows.

## Setup

1. Copy `.env.example` to `.env`, set a unique long password for each of the two usernames, and create an application key with `php artisan key:generate`.
2. Run `composer install` and `php artisan migrate --seed`.
3. Use `php artisan serve` locally, or configure the Laravel public directory as the web root.

The seeder creates only the two configured accounts. It does not expose public account registration. Change passwords before the first seed; changing the environment values later does not overwrite existing password hashes.

## Laravel Boost

Boost is a development dependency. After installing Composer dependencies in the development environment, run `php artisan boost:install` to configure the Laravel Boost tools for this project. Production installs should use `composer install --no-dev`.

## Passkeys

Users first sign in with their username and password, then choose **Add a passkey**. Registration and sign-in validate WebAuthn challenges, origin, relying-party ID, user presence, and ES256 signatures. Serve the app over HTTPS; browsers only allow passkeys on secure origins (localhost is permitted for development).
