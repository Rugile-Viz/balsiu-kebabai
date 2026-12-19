# Menu redesign implementation report

Date: 2026-11-01. Local application: <http://localhost/balsiu-kebabai/menu.php>.

## Result

The existing procedural PHP/PDO application now serves a database-backed LT/EN menu with 26 main product cards in the five requested categories. Products open a native accessible dialog, styled as a mobile bottom sheet and a centered desktop dialog. Cards emphasize the supplied photography; burgundy/cream/gold styling is shared with the public ordering flow.

Required variant/modifier groups gate the Add button; the displayed total updates in integer cents for size, meat, sauce, extras and quantity. PHP still validates and prices every configuration. Identical complete configurations merge; different meat/sauce/size/extra choices remain separate lines. A floating cart summary, sticky horizontal category navigation, active-section tracking, reduced-motion rules, keyboard controls, Escape dismissal and focus restoration are implemented. The normal form POST/redirect flow provides success/error feedback.

## Existing files changed

- Public flow: `index.php`, `menu.php`, `cart.php`, `checkout.php`, `order-success.php`, `offline.html`.
- Shared application: `includes/bootstrap.php`, `includes/functions.php`, `includes/catalog.php`, `includes/db.php`, `includes/header.php`, `includes/footer.php`.
- Admin: `includes/admin-product-form.php`, `admin/products.php`, `admin/categories.php`, `admin/catalog.php`, `admin/relations.php`.
- Tracking/browser/PWA: `api/tracking.php`, `js/main.js`, `service-worker.js`.
- Existing tests adapted for the revised catalog/schema: `tests/cart.php`, `tests/checkout.php`, `tests/configurations.php`, `tests/lifecycle.php`, `tests/migrations.php`.

The role/authentication implementation, order creation transactions, pickup reservation logic, order-status transitions, idempotency/tracking protections and CSRF checks were retained. `admin-product-form.php` additionally enforces ADMIN at its own entry point. Filename validation now accepts the supplied `+` filenames while still requiring a basename, an allowed image extension and an existing local file. No framework, payment integration, external translation API or second catalog system was introduced.

## New source and assets

- `includes/i18n.php`: locale/session initialization, translation lookup, LT fallback, currency formatting and translation of canonical procedural validation messages at the public presentation boundary.
- `includes/translations.php`: controlled LT/EN UI, status, validation and offline text.
- `includes/product-dialog.php`: shared server-rendered configurator used for customer browsing and ADMIN preview.
- `css/ordering.css`: responsive ordering theme, cards, sticky navigation, dialogs, cart bar and admin form styling.
- `js/menu.js`: dialog interaction, configuration completeness, quantity controls, live display totals, category highlighting and optional wrap-meat image fade.
- `js/offline.js`: selects the saved public language for the static offline screen.
- `database/build-offline.php`: CLI-only regeneration of `offline.html` from the shared translations. Run after changing the offline translation keys.
- Tests: `tests/menu-redesign.php`, `tests/menu-admin.php`, `tests/menu-browser.mjs`.
- Documentation: this report and `docs/MENU_IMAGE_MAP.md`.
- All 28 original generated PNGs copied into `images/`, unchanged and hash-verified against `C:/Users/rrugi/Desktop/last semestras/kebzbai/meniu`. Exact filenames/mappings are listed in `MENU_IMAGE_MAP.md`; typos were deliberately preserved.

## Migrations and schema

Both new migrations were applied to `balsiu_kebabai` and `balsiu_kebabai_test`, and tested through the actual runner on a fresh disposable schema.

1. `database/migrations/011_localization.php` adds nullable `name_en` to products, categories, variants, modifier groups, modifier options and allergens; nullable product `description_en`; and `sort_order` to products, modifier groups and modifier options. Existing LT columns remain the default. No new tables are needed.
2. `database/migrations/012_current_menu.php` implements the supplied current menu. It reuses 19 compatible existing product records, adds seven newly specified products, updates prices/descriptions/images/translations, creates the necessary modifier groups/options and explicitly assigns them through `product_modifier_groups`. It hides superseded supplied combinations and the six original sample items; it does not delete their records or rewrite order snapshots.

The new/unreleased migration's description indexing was corrected during implementation, and its local result corrected before clean-install verification. Previously existing migration files/checksums were not edited. A repeated migration run produces no additional records or changes.

Before application/schema changes, the main database and source were saved under the HTTP-protected directory:

- `storage/menu-redesign-backup/database-before.sql`
- `storage/menu-redesign-backup/source-before.zip`

Post-change row comparisons with the backup confirmed the main database's orders, order items/options, status history, staff accounts, weekly hours, dated exceptions and pickup counters were preserved. The main database currently has 26 active menu products. The isolated test database additionally retains its pre-existing demonstration category/products; those are not main-database menu items.

## Localization

LT is the default. Header links switch the PHP session's `language` between `lt` and `en`, preserving the current page's query parameters, and the HTML language follows the public locale. The session preference survives navigation/reload. `localStorage` mirrors the public preference only to localize the static offline fallback; it is not a parallel cart/catalog store.

English catalog fields fall back to their Lithuanian fields when null/empty. Both locales use exactly the same product, variant and option IDs, images, prices, availability and configuration identities. Cart arrays retain canonical LT names plus English display fields independently of the selected language, so changing the language does not change price/configuration or the checkout signature. Order snapshots remain canonical historical data. Static strings are shared by key; browser strings are safely JSON-encoded from the same dictionary. Dynamic validation is translated when shown to the customer, with a localized modifier-group name where applicable.

Public home, menu/dialog, cart, checkout, confirmation/tracking, ordering-pause notices, validation messages and offline fallback support both languages. Currency uses two decimals, a decimal comma for LT/a point for EN, and a consistent trailing euro sign. Admin management remains primarily Lithuanian and edits both content languages.

## Catalog changes and conflicts resolved

The database and old `database/menu-data.php` contained earlier prices and a different card breakdown. For example, the old pork wrap was €3.50/€4.00, chicken €3.90/€4.40, fries without sauce €1.50/€2.80 and pork plate €4.60. These conflict with the explicit new brief. The new migration uses the brief's prices; old baseline/menu migration source files remain historical inputs and are not rewritten. Superseded records remain hidden and available for administrative review.

Implemented configuration:

- Main wrap: €5.20/€5.80; chicken/beef +€0.40; optional Stix +€0.60; one included required sauce. Separate cheese, pops, falafel and cheese-stick wraps have the specified two sizes/prices.
- Main plate: pork €6.30, chicken/beef €6.80. Six other plate products give seven plate cards overall. Plate descriptions state fries 200 g, vegetables 180 g and sauce.
- Snacks: mini chebureki, pork dumplings and chicken gyoza at €4.20/€5.70; spring rolls, cheese sticks and hot dog at their supplied prices. Soup is one configurable card within Snacks, with pork €2.70 and chicken/beef €3.00, described only as instant noodles with kebab meat.
- Standard fries: €2.30/€3.80 without sauce; €3.10/€4.60 with a normal sauce. One required sauce-choice group includes an explicit “No sauce” option. Cone fries are a separate €2.20 product.
- Loaded fries: one meat-configurable card (€5.10 pork/€5.60 chicken or beef), plus the three requested wings/pops/falafel cards at €5.10, with included sauce selection.
- One hot-drink card: coffee/3-in-1 €1.20, tea €1.00, optional cream +€0.30. Extras are modifiers, not separate customer cards, and are assigned selectively to relevant products through existing relationships.

All 28 image roles are available; no placeholder is needed for the 26 main products. The three meat photos belong to one main wrap, with a subtle image change in its modal. The original PNGs are retained and lazy-loaded; no image upload service or image-generation dependency was added. No milk-sausage wrap, dried-tomato schnitzel, sample cola/water or extra beverage was added to the current public menu.

## Admin changes

The existing product form has clear information/translation and price/image/availability sections, English fallback guidance, product sorting, a local-image picker with preview, and links to variants/relationships and LT/EN customer-modal previews. Hidden/sold-out previews remain unavailable for customer addition.

Categories, variants, groups, options and allergens have English name fields. Variant/option forms expose availability, named parent selectors replace raw ID inputs, and sorting remains editable. Variant lists identify their product; relationship controls use named selectors, and group labels identify attached products. All four existing relationship kinds remain supported, including assign/unassign and allergen links to products, variants and modifier options. No permissions or existing management capabilities were removed.

## PWA and security

Static cache version is now `balsiu-static-v3`, including the added UI CSS/JavaScript and bilingual offline assets. Dynamic HTML/configurations, admin/API responses and POST submissions are not cached. The offline screen contains no order form and never claims an order succeeded. The existing manifest/registration remain intact; no Background Sync, subscription flow or push server was added.

CSRF, staff login/role gates, configured-option and availability checks, server-price recomputation, opening-hours/cutoff/capacity validation, transaction/locking behavior, checkout replay protection, private tracking links and version checks remain active. Client totals are display-only.

## Verification performed

Passing checks:

- PHP syntax across application, migrations and tests; JavaScript syntax for `main.js`, `menu.js`, `offline.js` and the worker.
- `tests/menu-redesign.php`: all main-wrap meat/size/Stix combinations; standard-fries sizes/sauce; plate/soup/loaded meat prices; special-wrap/snack sizes; drink type/cream; distinct/merged cart configurations; locale-independent signatures; EN fallback; required/duplicate options; product/variant/option SOLD_OUT rejection; language persistence and CSRF/posted-price/quantity handling over HTTP.
- `tests/menu-admin.php`: real authenticated create/edit tests for LT/EN product/category/variant/modifier/allergen content, local `+` filenames, sorting, availability, all four relationships, LT/EN preview and authoritative configured totals. Sold-out product, variant and option states are also verified in rendered markup. Fixtures are removed afterward.
- Existing `tests/cart.php`, `tests/checkout.php`, `tests/configurations.php`, `tests/admin.php`, `tests/roles.php`, `tests/security.php`, `tests/pickup.php`, `tests/deployment.php`.
- `tests/migrations.php`: fresh 11-migration installation, 21 tables/16 FKs, added columns, repeated-run idempotence, ordering-off/unconfirmed-hour defaults and no invented allergens.
- `tests/menu-browser.mjs`: real headless Chrome/Playwright verification using the existing local test tools. LT default; EN/reload/LT switching; modal required choices; small-chicken/Stix/quantity display agreeing with server cart; floating cart; Escape/focus restoration; responsive widths 320/375/768/1440; category navigation; EN checkout; cache contents/offline EN fallback; admin fields/image picker/modal preview. No JavaScript runtime errors and no WCAG A/AA violations in the scanned open-modal state. Screenshots were visually inspected. Results/screenshots are under `storage/menu-browser/` (private).
- Main-database preservation comparison against the pre-change backup, with no application-order or staff/hour/pickup row changes.

`tests/lifecycle.php` successfully created a real isolated-test order and verified snapshots, required acceptance estimates, stale-version rejection, STAFF transitions through COMPLETED, four history events, no-store headers, private tracking and LT/EN confirmation/tracking. It still exits 1 for its **pre-existing explicit payment-status gap**: COMPLETED remains UNPAID because no mark-paid workflow exists. That unrelated behavior was not changed, and this is not reported as a fully passing lifecycle suite.

## Remaining business confirmation / limits

- Confirm the newly supplied menu/prices/descriptions and allergen assignments before public launch. `menu_confirmed` is reset to 0; it remains informational under the original ordering gate. No allergen facts were invented.
- Existing real business contact/legal details and opening hours still require the owner's confirmation where previously unconfirmed. Global enable, pause and hours rules were not bypassed or enabled for the main database.
- The extras assignments are intentionally selective; ADMIN can adjust applicability and required/min/max rules using existing catalog relationships.
- The source images are available and correctly mapped. Their original PNG file sizes are retained; no separate production image-processing/CDN system is implied.
- Actual production hosting, native app installation and background push delivery are outside this work. The isolated test server used during verification is stopped at final teardown; Apache remains available at the local URL above.
