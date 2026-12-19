# Realized development deployment audit

Audit date: 2026-10-31. Scope: the current Windows/XAMPP development deployment, not a proposed production architecture.

## Actual environment and verification

The source is deployed at `C:/xampp/htdocs/balsiu-kebabai`. The current application is reachable at **`http://localhost/balsiu-kebabai/`**. Apache executes procedural PHP on the server, renders the customer/admin pages and serves the static client resources. PHP uses PDO_MYSQL to connect to a MariaDB process on the same Windows workstation. There is no separate frontend server.

Evidence was gathered from the current source, executable configuration and read-only runtime probes, rather than relying on README/deployment plans:

| Observation | Direct evidence |
| --- | --- |
| Windows/XAMPP workstation | Current workspace path; running `httpd` processes at `C:/xampp/apache/bin/httpd.exe` and `mysqld` at `C:/xampp/mysql/bin/mysqld.exe`, obtained with `Get-Process`. No separate physical database device is indicated. |
| Live Apache application | GET `http://localhost/balsiu-kebabai/index.php` returned HTTP 200 with `Server: Apache/2.4.58 (Win64) OpenSSL/3.1.3 PHP/8.2.12` and `X-Powered-By: PHP/8.2.12`. The OpenSSL header identifies the build; it does not prove this application uses HTTPS. |
| Actual Apache configuration | `C:/xampp/apache/conf/httpd.conf`: ServerRoot `C:/xampp/apache`, `Listen 80`, DocumentRoot `C:/xampp/htdocs`, `AllowOverride All` for that directory, inclusion of `conf/extra/httpd-xampp.conf`. `C:/xampp/apache/conf/extra/httpd-xampp.conf` loads `php8apache2_4.dll`, applies `application/x-httpd-php` to PHP files and sets PHPINIDir to `C:/xampp/php`. Thus this deployment uses the Apache PHP module, not PHP-FPM or a separate PHP HTTP service. |
| PHP runtime and extensions | `C:/xampp/php/php.exe -v`: PHP 8.2.12 CLI, Windows ZTS build. Apache response confirms web PHP 8.2.12. `C:/xampp/php/php.ini` enables `pdo_mysql`, `mbstring` and `curl`; read-only CLI checks also confirmed PDO_MYSQL, mbstring, session, curl and JSON loaded. |
| Current application configuration | `includes/config.php` reads environment overrides first, then `config/local.php`. Selected non-secret effective values read through `appConfig()`: `APP_ENV=development`, `DB_HOST=127.0.0.1`, `DB_NAME=balsiu_kebabai`. Credentials were not copied into these artifacts. |
| Live database | A read-only PDO connection through `includes/db.php` returned `10.4.32-MariaDB` from `SELECT VERSION()` and `127.0.0.1 via TCP/IP` as connection status. Both `balsiu_kebabai` and `balsiu_kebabai_test` are present. `C:/xampp/mysql/bin/my.ini` configures server port 3306 and data directory `C:/xampp/mysql/data`. |
| PHP sessions | `includes/bootstrap.php` calls `session_start()` and sets cookie parameters. Live Apache response issued a PHPSESSID cookie with HttpOnly, SameSite=Lax and path `/`, with no Secure flag on the observed development HTTP request. `C:/xampp/php/php.ini` configures `session.save_handler=files`, `session.save_path=C:/xampp/tmp`; CLI inspection confirmed those configured values. No application override exists for the normal Apache path. No session IDs or contents are reproduced here. |
| Test deployment state | `tests/bootstrap.php` targets `http://127.0.0.1:8091/` and requires the `__test_environment` proof. The read-only endpoint probe did not respond within its timeout; `Get-Process` did not list a PHP server process. The dedicated test server is implemented but was not verified as currently running. Its database schema exists. |

Process command-line inspection through CIM was denied by the environment, so no unobserved launch flags are asserted. Process executable paths, readable configuration, live HTTP responses and PDO connection metadata establish the development deployment without needing those flags. No services were started, configuration changed, database records edited or tests that seed/mutate data run for this audit.

## Nodes, devices and execution environments

The [instance-level diagram](deployment-diagram.puml) uses `instanceName : type` labels. A single Windows workstation contains the locally accessed browser and server components. This describes localhost development access, not a claim that a separate customer phone, tablet or remote machine is deployed.

| Diagram instance / element | Kind and realized responsibility | Evidence |
| --- | --- | --- |
| `devWorkstation : Windows PC` | `<<device>>`; physical development host for XAMPP and the local client context. | Workspace path, Windows process paths, Apache/MySQL configuration above. Chrome processes were also present, but no particular browser tab/profile was inspected. |
| `localClient : Web Browser` | `<<executionEnvironment>>`; executes received HTML/CSS/JavaScript and supplies browser APIs. One local browser context represents both customer and authenticated employee use; those roles are not extra devices. | `includes/header.php`, `includes/footer.php`, `js/main.js`, all public/admin pages; browser executable processes; local HTTP origin. No particular browser version is claimed. |
| `appWorker : Service Worker` | Browser-managed execution context for `service-worker.js`, created only when registration succeeds. This is client-side execution, not a server daemon. | `includes/header.php` supplies `data-worker-url`; `js/main.js` invokes `navigator.serviceWorker.register()` if supported; `service-worker.js` implements install/activate/fetch handlers. Current registration in a specific browser profile was not inspected. |
| `originCache : Cache Storage` | Logical browser storage environment, not a physical server. Holds only the service worker's explicit static cache entries for the origin/scope. | `service-worker.js` uses `caches.open`, `addAll`, `put`, `match`, `keys` and `delete`. It does not persist orders/cart/session data. |
| `localWeb : Apache 2.4.58 (Win64)` | HTTP server execution environment listening on configured port 80; serves the project subdirectory and applies access controls. | Live HTTP response; `httpd.conf`, `httpd-xampp.conf`; project `.htaccess` files. |
| `serverPhp : PHP 8.2.12` | Server-side execution environment loaded into Apache; includes PDO_MYSQL. Nesting reflects the configured Apache module rather than a separate process/server tier. | `httpd-xampp.conf` PHP LoadModule/SetHandler; HTTP X-Powered-By; `includes/db.php`. |
| `localDb : MariaDB 10.4.32` | Local database server execution environment; both application and isolated-test schemas belong to this server. | Running `mysqld`, PDO version/connection checks, MySQL configuration and existing schemas. The process name `mysqld.exe` does not mean a separate MySQL product is also deployed. |
| `localFilesystem : Windows File Storage` | Logical storage environment on the same device for PHP sessions, protected project files and database files; not a network filesystem or extra machine. | `php.ini`, `my.ini`, project directory structure and protection files. |
| `localCli : PHP 8.2.12 CLI` | Installed and used on demand for migrations, provisioning, schema/test tooling and read-only probes. It is not a permanently listening application node. | Executed PHP CLI; CLI guards in `database/migrate.php`, `database/create-admin.php`, `tests/setup.php`, `tests/bootstrap.php` and other test scripts. |

PHP source uses PHP 8 features such as union/mixed types, `str_starts_with()` and `str_contains()` (`includes/functions.php`, `includes/config.php`, `admin/settings.php`, migration 008). This supports the observed PHP 8 deployment; this audit does not claim a tested minimum version compatibility matrix. PDO_MYSQL is the application's database driver, mbstring supports text handling, sessions support the cart/authentication, and JSON supports endpoint responses. The cURL extension is used by the HTTP test tools. Enabled `mysqli`/SQLite extensions do not establish additional application database deployments; runtime application access is through `includes/db.php` and PDO_MYSQL.

## Deployed artifacts

Artifacts are grouped by their deployment/storage targets. UML nesting denotes deployment/storage, with explicit `<<deploy>>` dependencies for the server PHP scripts and browser worker script. The PHP application is a collection of source files, not a compiled service or an invented container image.

| Artifact / target | Actual files or contents | Evidence |
| --- | --- | --- |
| `webApp` → server PHP | `index.php`, `menu.php`, `cart.php`, `checkout.php`, `order-success.php`; `admin/*.php`; `api/orders.php`, `api/tracking.php`; `includes/*.php`. | Current source tree. Public pages render guest workflows; admin pages perform staff authentication and role checks. `includes/admin-bootstrap.php` and `includes/functions.php` protect employee operations. |
| `publicAssets` → Apache static serving | `css/style.css`, `js/main.js`, local `images/*`, `manifest.webmanifest`, `service-worker.js`, `offline.html`. | `includes/header.php`, `includes/footer.php`; manifest and worker; HTTP probes returned 200 for manifest, worker and offline page. Client files load from the local app, with no CDN dependency. Not all served images are service-worker-cached. |
| `renderedApp` → browser | Server-generated HTML and the downloaded CSS/JavaScript/images; form controls and fetch-based polling. | Public/admin PHP templates, `includes/header.php`, `includes/footer.php`, `js/main.js`. PHP source does not execute in the browser. |
| `pwaManifest` → browser | `manifest.webmanifest`: relative id/scope `./`, start URL `./index.php`, `display=standalone`, language/theme colors, local 192/512 icons and shortcuts to menu/orders/settings. | Manifest and its link in `includes/header.php`. Installation is supported by supplied web artifacts, but an installed PWA instance was not verified. It is the same web app/browser engine, not a native mobile application or separate frontend deployment. |
| `workerScript` → browser worker | `service-worker.js` registered using a root-project script URL, with the default directory scope corresponding to `/balsiu-kebabai/` for the Apache deployment. | `includes/header.php`, `includes/functions.php::siteUrl()`, `js/main.js`, `service-worker.js`. Registration errors are swallowed by the client; source presence does not prove successful registration in every profile. |
| `staticCache` → browser Cache Storage | Cache name `balsiu-static-v2`; six exact scope-relative resources listed below. | `service-worker.js` CACHE/STATIC declarations and handlers. This is the behavior of the deployed code, not an asserted observation of a particular profile's current cache contents. |
| `apacheConfig` → Apache | External `httpd.conf`, `httpd-xampp.conf`, root `.htaccess` and per-private-directory `.htaccess`. | Readable local XAMPP config plus repository access control files. Configuration files themselves are server artifacts, not public frontend assets. |
| `privateConfig` → server-side PHP | `config/local.php`; environment variables can override each setting. | `includes/config.php`; `includes/db.php`; `config/.htaccess`; `.gitignore` excludes `/config/local.php` and `/.env`. The current local config exists but is denied over HTTP. |
| `phpSessions` → filesystem | Configured PHP file-session storage `C:/xampp/tmp`. Session data includes guest cart, employee authentication/session metadata, checkout and last-order tracking state. | `php.ini`; `includes/bootstrap.php`, `includes/functions.php`, `checkout.php`, `admin/login.php`, `order-success.php`. Cookie carries a session identifier; it is not the cart database or an authentication microservice. |
| `privateProjectFiles` → filesystem | `includes/`, `config/`, `database/`, `tests/`, `storage/`, `var/`; login attempt limiter files `var/login-*.json`, test fixtures and audit tools. | Each directory's `.htaccess`; `includes/functions.php::adminLoginAttempt()`; actual directory structure. These are local supporting artifacts, not separately deployed public services. |
| `databaseFiles` → filesystem | MariaDB configured data directory `C:/xampp/mysql/data`. | `C:/xampp/mysql/bin/my.ini` datadir. No remote database volume or cloud storage is indicated. |
| `applicationDb` → MariaDB | `balsiu_kebabai`: catalog, orders, historical snapshots, employee accounts, hours, settings and pickup counters; InnoDB tables. | Live schema inspection; `database/balsiu_kebabai.sql`; `database/migrations/*.php`; `includes/db.php`. |
| `isolatedTestDb` → same MariaDB | Existing `balsiu_kebabai_test` schema, selected by test tools instead of application data. | Live schema listing; `tests/setup.php`, `tests/bootstrap.php`, `includes/config.php`. This is schema isolation on the same engine, not a separate database host. |
| `cliTools` → PHP CLI | `database/migrate.php`, `database/create-admin.php`, schema/demo tools, `tests/*.php`; `tests/router.php` defines the optional isolated built-in-server routing. | Executable CLI guards and code in those files. Migration/bootstrap tools access private source locally instead of exposing it as HTTP endpoints. |

The main schema includes `categories`, `products`, `product_variants`, `modifier_groups`, `modifier_options`, `product_modifier_groups`, `allergens`, the three allergen assignment tables, `orders`, `order_items`, `order_item_options`, `order_status_history`, `staff_users`, `opening_hours`, `opening_exceptions`, `pickup_slots` and `settings`. `admins` remains as a legacy imported table and `schema_migrations` tracks deployment migrations; runtime employee login uses `staff_users`. Tables are database contents, not separate deployment nodes.

## Communication paths and protocols

| Path | Protocol / behavior | Evidence |
| --- | --- | --- |
| Local browser ↔ Apache | HTTP over local TCP port 80 at `http://localhost/balsiu-kebabai/`. GET for pages/assets/tracking; form POST for cart, checkout, login and administration. HTML, CSS, JavaScript, images, manifest and JSON responses. | Live HTTP probe; Apache Listen; public/admin templates; `js/main.js`. No currently used production HTTPS endpoint is established. |
| Browser ↔ PHP session | HTTP cookie exchange through Apache, using PHPSESSID in this observed configuration. Server-side session data stays in files. | Live Set-Cookie response; `includes/bootstrap.php`; `php.ini`. Production cookie rules in code are not a separate production deployment. |
| Browser dashboard ↔ `api/orders.php` | Same-origin HTTP GET via fetch every 7 seconds with `cache:'no-store'`; authenticated response is JSON containing rendered cards, pending count and sync time. Guest probe returned HTTP 303 redirect to login. | `admin/orders.php`, `api/orders.php`, `includes/order-cards.php`, `includes/admin-bootstrap.php`, `js/main.js`. This API is on the same Apache/PHP deployment, not a separate API server. |
| Browser tracking ↔ `api/tracking.php` | Same-origin HTTP GET every 9 seconds, private token in URL, `cache:'no-store'`; JSON status/estimate data. Invalid-token probe returned HTTP 404 JSON. | `order-success.php`, `api/tracking.php`, `js/main.js`. No WebSocket/SSE connection or external tracking service. |
| Apache → PHP module | In-process PHP handler invocation for `.php`, not a network protocol between two servers. | `httpd-xampp.conf` LoadModule and SetHandler. |
| PHP ↔ MariaDB | PDO_MYSQL using MySQL protocol over TCP/IP to `127.0.0.1:3306`, DSN charset `utf8mb4`. | `includes/db.php` DSN/options; effective config; PDO connection status; `my.ini`. No database TLS configuration is asserted. |
| PHP/CLI ↔ local filesystem | File reads/writes: source/config loading, session handling, login limiter, test fixtures and tools. | PHP includes, `php.ini`, `adminLoginAttempt()`, test/router code. Not a cloud or network storage protocol. |
| MariaDB ↔ local filesystem | Local database data-file I/O. | `my.ini` datadir and InnoDB schema definitions. |
| Browser client → worker; worker ↔ Cache Storage | Browser Service Worker registration and fetch events; browser Cache API. No external network service is involved in cache lookup. | `js/main.js`, `service-worker.js`. |
| CLI tools ↔ MariaDB | Same PDO_MYSQL path, choosing ordinary or test schema as appropriate. | `database/migrate.php`, `database/create-admin.php`, `tests/setup.php`, `tests/bootstrap.php`, `includes/db.php`. |

## Browser/PWA caching and offline behavior

`service-worker.js` explicitly precaches only these six scope-relative GET resources:

1. `offline.html`
2. `css/style.css`
3. `js/main.js`
4. `images/logo.jpg`
5. `images/icon-192.png`
6. `images/icon-512.png`

Installation uses `cache.addAll()`; activation deletes older caches whose names begin `balsiu-static-` and claims clients. For allowlisted resources, requests use the network first, update the cache on successful responses, and fall back to cached content on network failure. The manifest itself and other images are not in the explicit service-worker cache allowlist. Ordinary HTTP/browser caching is distinct from this Cache Storage policy.

Dynamic PHP/customer/admin navigation is fetched from the network. If navigation fails, the worker returns the cached **offline page**, not a cached version of the requested PHP page. Non-navigation API fetches have no worker response/cache branch and go to the network. The fetch handler immediately returns for non-GET requests, so POST submissions are not cached, replayed or queued. `includes/bootstrap.php` supplies `Cache-Control: no-store` on dynamic PHP responses; tracking additionally supplies that header explicitly, and the live home response confirmed it.

`offline.html` states that order submission/status verification require server connectivity and does not claim success. There is no Background Sync registration, `sync` event handler or offline order queue. The “sync” text/property on the dashboard describes polling freshness, not the Background Sync API.

The worker contains incoming `push` and notification-click handlers. However, there is no PushManager subscription creation/storage flow or server-side push sender. Therefore this realized deployment has **no implemented Web Push server or subscription service**. The dashboard's optional Web Audio tone is generated locally when polling discovers a new order ID; it is not push delivery.

## Protected/private areas

Root `.htaccess` disables directory indexing and denies requests for `.sql`, `.md`, `.log`, `.json`, `.env` and `.bak` file extensions. `config/.htaccess`, `includes/.htaccess`, `database/.htaccess`, `tests/.htaccess`, `storage/.htaccess` and `var/.htaccess` each contain `Require all denied`. Apache's `AllowOverride All` makes these controls applicable in the current document root.

Read-only HTTP probes returned **403** for `config/local.php`, `includes/functions.php`, `database/create-admin.php`, `tests/admin.php`, `storage/` and `var/`. PHP can still include/read private files locally. This is protection within the same document tree, not a separate private server or an assertion that files are physically outside DocumentRoot. Administrative UI files are publicly routable but require authenticated employee sessions and role checks; that differs from directories Apache denies entirely.

## Implemented test environment versus running development deployment

| Aspect | Current Apache development deployment | Implemented isolated test configuration |
| --- | --- | --- |
| Web runtime | Running Apache/PHP module; application under `/balsiu-kebabai/` on port 80. | PHP built-in server (`PHP_SAPI=cli-server`) with `tests/router.php`; expected root URL `http://127.0.0.1:8091/`. Not responding during this audit, so no active test-server node is drawn. |
| Environment/schema | Effective `APP_ENV=development`, `DB_NAME=balsiu_kebabai`. | Requires `APP_ENV=test`, `DB_NAME=balsiu_kebabai_test`. `includes/config.php` refuses a different database name in test mode. Schema is actually present. |
| Sessions | PHP file handler with configured `C:/xampp/tmp`. | Router sets `storage/test-sessions/`, creating the directory if needed. This isolates test HTTP sessions from the normal session directory. |
| Private files | Apache per-directory/root `.htaccess`. | Built-in server does not apply Apache `.htaccess`; `tests/router.php` explicitly denies private/dot paths and sensitive extensions. |
| Environment proof | Ordinary application pages; no test proof route. | Router serves `/__test_environment`; `tests/bootstrap.php` requires its exact test-database proof before HTTP tests proceed. No fallback to the normal site. |
| Setup/execution | Migration/provisioning CLI tools support the local database. | `tests/setup.php` creates/selects test schema and runs migrations. PHP tests use cURL; `tests/browser-audit.mjs` uses local Node/Playwright/Chrome and axe assets under `storage/audit-tools/`, targeted at the isolated test server. These are verification tools, not production frontend services. Their code/dependencies are present; they were not launched for this audit. |

Test tooling that seeds orders/accounts or changes settings is not used to prove a currently running test deployment. Demo/test scripts and their restore files are local tooling, not additional business infrastructure. Test server launch flags beyond the router guards/expected endpoint are not asserted.

## Excluded / not implemented infrastructure

| Excluded element | Source/runtime reason |
| --- | --- |
| Production hosting provider, public DNS, cloud VM, Linux server | Current observed deployment is Windows/XAMPP localhost. Production conditionals and TODOs do not establish hosting. |
| Docker / Kubernetes / container registry | No implemented deployment artifacts or running application arrangement support these nodes. |
| Remote/cloud database or separate physical database host | Effective host is 127.0.0.1; running MariaDB and configured data directory are local. |
| CDN / separate frontend or API server | HTML, assets and both API endpoints are served from this application's local Apache origin. |
| Reverse proxy / PHP-FPM / FastCGI tier | Actual Apache module configuration executes PHP within Apache; no such extra tier is needed or evidenced. |
| Online payment gateway | Checkout only accepts PAY_AT_PICKUP; no payment transport/integration. |
| Web Push server / subscription store | Incoming worker event handlers exist, but subscription registration and server sending do not. |
| Email/SMS server, message broker or notification queue | No implemented application sending integration or associated transport. A configurable business email is not a mail service. |
| Native Android/iOS app or separately deployed mobile frontend | Manifest supplies a standalone presentation of the same web app. A particular PWA installation/device was not observed. |
| Background Sync / offline order processing | No registration/handler/queue; POST bypasses service-worker handling. |
| WebSockets / SSE / real-time push transport | Actual client updates use periodic same-origin fetch requests. |
| Redis/database-backed session service | Current PHP session handler is local files. |
| Active test HTTP server as a current node | Source implementation and schema exist, but the port-8091 environment endpoint did not respond. It is documented as an available test configuration only. |
| HTTPS as the currently used application path | The verified URL is HTTP on localhost. XAMPP's OpenSSL-capable build and production secure-cookie code do not prove a deployed HTTPS application endpoint. |

## Diagram and verification limits

The standalone PlantUML is [deployment-diagram.puml](deployment-diagram.puml). It shows one workstation, local browser/PWA runtime facilities, Apache/PHP, MariaDB, local storage and on-demand CLI tooling. It distinguishes deployed worker/manifest code from an unverified installed PWA/profile state, and keeps the non-running test-server configuration in a note.

Evidence checks are read-only. A browser profile's actual service-worker activation/cache entries and PWA installation were not inspected. No production availability, remote-device deployment or active test-server instance is claimed. PlantUML source can be rendered separately; this audit does not claim a visually verified render.
