# Lost & Found (Symfony 6.4)

## Install (after pulling these changes)
    composer install
    php bin/console doctrine:migrations:migrate
    php bin/console app:create-admin admin@example.com "A-strong-password1"   # first time only

Put `DATABASE_URL` and a new `APP_SECRET` in `.env.local` (never committed).

## Tests
    php bin/phpunit

They use a separate database (`<your database>_test`), emptied before each test.

## Security measures
| Threat | Protection | Test |
|---|---|---|
| XSS | Twig auto-escaping, security headers | XssTest |
| SQL injection | Doctrine with bound parameters | SqlInjectionTest |
| CSRF | Tokens on forms, login, logout, deletions, decisions | CsrfTest |
| Brute force and spam | Login throttling (5 per 15 min); limits on claims, reports, registrations | RateLimiterTest |
| Access control | ROLE_ADMIN area, owner checks | AccessControlTest |
| Malicious upload | Image type and size check, generated name, no PHP in uploads | UploadTest |
| CSV injection | Formula cells are prefixed | UploadTest |

## Production
1. In `.env.local`: `APP_ENV=prod`, `APP_DEBUG=0`, a random `APP_SECRET`, the hosting `DATABASE_URL`.
2. `composer install --no-dev --optimize-autoloader`
3. `php bin/console doctrine:migrations:migrate -n`
4. `php bin/console cache:clear`
5. Point the web server at `public/` and enable HTTPS.

On Apache hosting, add the rewrite file with `composer require symfony/apache-pack`.

## How matching works
Only approved and unresolved items are compared. A lost item and a found item of the same category get a score out of 100:

| Criterion | Points |
|---|---|
| Same category | 30 |
| Same location | 20 |
| Event dates within 3 / 7 / 30 days | 20 / 15 / 8 |
| Similar words in title and description | up to 30 |

A match is created from 60 points, and both owners are notified.
