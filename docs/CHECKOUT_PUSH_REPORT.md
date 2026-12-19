# Checkout and order notifications

Implemented on 2026-11-02 in the procedural PHP application.

## Customer flow

- Phone and pickup choice are required. Name and note are optional.
- Pickup choices: ASAP, after 30, 40 or 50 minutes. The server resolves the choice again at final submission, enforcing opening exceptions, preparation lead time, cutoff, ordering pause and capacity. ASAP searches the first available minute within 50 minutes. Fixed choices can be unavailable. A note asks customers to call for a later time; the configured business phone is linked when present.
- A separate confirmation screen is mandatory. No order is created at the review step. Confirmation is bound to the cart and submitted fields. Existing idempotency protection prevents duplicate orders.
- Optional device remembering uses origin-local `localStorage`, with a forget control. Phone/name are not retrieved from other customers' orders or shared across devices by phone number.
- New orders remain PENDING until a staff member accepts them and enters a preparation estimate. STAFF and ADMIN can update the estimate while ACCEPTED/PREPARING. The tracking page polls the latest status and estimate.

Evidence: `checkout.php`, `includes/functions.php`, `includes/pickup.php`, `admin/order.php`, `includes/orders.php`, `api/tracking.php`, `js/main.js`.

## Implemented Web Push

- Actual browser permission and PushManager subscription, authenticated to a secret order tracking link plus session CSRF token.
- Subscribe/status/remove API; per-order opt-out preserves other orders' browser subscriptions. Subscription data is persisted by migration `013_push_notifications.php`.
- Staff status and estimate changes insert an outbox event in the same database transaction. Sending happens after commit. Sending failures cannot roll back the staff decision.
- [Minishlink WebPush](https://github.com/web-push-libs/web-push-php) v10.1.0 supplies VAPID signing and aes128gcm encryption; dependencies are locked in `composer.lock`. Do not replace this with a hand-written encryption implementation.
- Only HTTPS push endpoints from FCM, Mozilla and Apple are accepted. Maximum 10 subscriptions per order. HTTP 404/410 subscriptions are removed; transient errors remain queued for up to five attempts. A queue retry can resend to a device that already received an event; the order notification tag replaces the previous notification.
- Payload: order number, current status and current ready estimate. No phone, customer name or private tracking token is sent in the payload. The tracking token remains in this browser's local storage; clicking a notification restores the private link locally. If browser storage was cleared, use the saved tracking link.
- The Service Worker displays notifications while the page is closed and opens customer tracking, never the admin page. The OS/browser still controls delivery, permission and battery restrictions.
- Dynamic PHP, API, admin and POST responses remain excluded from Cache Storage. No offline ordering/background order sync was added.
- Subscription API is limited to orders from the past seven days. Queue processing removes subscriptions for anonymized/older orders. Tracking/order retention continues to use existing application policy.

Evidence: `includes/push.php`, `api/push.php`, `bin/push.php`, `order-success.php`, `service-worker.js`, `js/main.js`, `database/migrations/013_push_notifications.php`.

## HTTPS and deployment status

Target supplied by owner: **https://balsiukebabai.lt**. The protected local VAPID configuration has this subject and generated keys. `config/push.php` is excluded from version control and denied over HTTP. Preserve this key pair when deploying: rotating it invalidates existing browser subscriptions.

The current locally inspected installation remains Windows/XAMPP. A domain name alone does not install a public certificate or publish this workstation. No DNS, hosting account, public certificate or remote deployment credentials were available in this task. Public HTTPS and delivery to a closed phone PWA have **not** been verified. The root `.htaccess` redirects requests for the supplied domain from HTTP to HTTPS; it deliberately leaves localhost development available.

Public deployment requirements:

1. Point the supplied domain to the server running this application, and configure an Apache TLS virtual host for it with a trusted certificate and its private key. Serve the project through PHP, retaining the private-directory `.htaccess` protections and `Options -Indexes`. Do not publish the project through a static file server.
2. Install PHP 8.2+ with PDO_MYSQL, OpenSSL, curl and mbstring; run `composer install --no-dev --prefer-dist` and `php database/migrate.php` using the production database configuration. Configure APP_ENV=production with a dedicated database user/password, as already required by the application. Copy the protected VAPID configuration securely; do not expose or print its private key.
3. Windows/XAMPP OpenSSL requires `OPENSSL_CONF=C:\xampp\apache\conf\openssl.cnf` **before PHP starts**. Staff-triggered sending starts a child PHP CLI process with this environment automatically (`dispatchPushQueue`); Apache itself need not be restarted. Do not disable TLS certificate validation in Guzzle/curl. Install/configure a current CA bundle if the server's PHP lacks one.
4. Schedule a retry worker every minute using Windows Task Scheduler (or the actual host's equivalent): program `C:\xampp\php\php.exe`, argument `C:\xampp\htdocs\balsiu-kebabai\bin\push.php`, working directory the project root, and the same DB configuration/environment as the application. Start it with OPENSSL_CONF set as above. Immediate sending already runs after staff changes; the scheduled retry is required to recover without another staff update after temporary network failures. No scheduled OS task was installed by this source change.
5. At the public HTTPS address, place a test order, tap Enable notifications, grant permission, close the PWA, then accept/prepare/delay/ready the order as staff. Confirm delivery and that tapping it opens the correct order. Test Android/desktop and, on iPhone/iPad, an installed Home Screen PWA. Test opt-out, revoked permission and offline/reconnection too. Delivery when a user force-stops the browser/app is platform-controlled.

For a fresh installation only, generate keys with `php bin/push.php --setup` (set OPENSSL_CONF before launching on XAMPP, and VAPID_SUBJECT=https://balsiukebabai.lt). The command preserves existing keys. Queue retries: `php bin/push.php`. Windows worker launch errors are recorded in protected `var/push-worker.log`.

The included XAMPP wrapper `bin/push.ps1` sets OpenSSL's environment before starting PHP. It can be used as the scheduled task action: `powershell.exe -NoProfile -WindowStyle Hidden -File C:\xampp\htdocs\balsiu-kebabai\bin\push.ps1`. Run it with the same environment/database configuration and filesystem permissions as the application. The script is denied over HTTP by `bin/.htaccess`.

## Verification

- `tests/checkout.php`: invalid phone/choice/payment/token, review without creation, final creation, database pricing, replay and session ownership.
- `tests/checkout-browser.php`: mobile UI, exactly four choices, optional name, remembered contacts, review/back/final confirmation, PENDING persistence, push subscribe/status/remove API with CSRF/ownership checks, and actual Service Worker push handler execution with a stubbed OS display function. It does not subscribe a real phone to a browser vendor.
- `tests/push.php`: real VAPID signing and aes128gcm encryption through the installed library, with a mocked HTTP transport; success, transient failure/retry and expired subscription removal. No real push-provider delivery is claimed by this test.
- `tests/lifecycle.php`: staff acceptance, estimate postponement and tracking, stale version protection, subsequent lifecycle transitions and queued events. The pre-existing unrelated payment gap remains: COMPLETED does not automatically mark payment_status PAID, and that audit intentionally exits nonzero.
- `tests/deployment.php`: read-only live Apache cache/private-path probes.

The earlier UML audits describe the implementation at their audit dates; this change adds real Web Push components that were previously excluded. They were not silently rewritten as a claim of an already realized public deployment.
