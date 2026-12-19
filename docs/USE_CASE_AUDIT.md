# Balsių Kebabai use case audit

Audit date: 2026-10-31. This is a static source audit of the current working tree, not a claim that production data, hours, prices or allergens have been confirmed. IMPLEMENTED means an executable page, handler or endpoint provides direct evidence; database columns, comments, documentation and tests alone do not qualify.

## Scope and actors

Inspected all five customer-facing PHP entry pages (`index.php`, `menu.php`, `cart.php`, `checkout.php`, `order-success.php`), every `admin/*.php` page, both `api/*.php` endpoints, their shared `includes/*.php` logic, `js/main.js`, `service-worker.js`, `offline.html` and the web manifest. Also checked database/schema and utility code and role tests for supporting context. Generated storage copies, third-party audit dependencies and test fixtures are not application features. No README or TODO is used as implementation evidence.

The ordering application's actors are:

| Actor | Evidence and meaning |
| --- | --- |
| Customer / Guest | Public pages use the session cart without customer login. Checkout collects name and telephone; tracking uses a private order link. This is a guest role, not a registered customer account. |
| STAFF | `admin/login.php` authenticates active `staff_users`; `includes/admin-bootstrap.php` calls `requireAdmin()`, which actually requires an authenticated staff session, irrespective of STAFF versus ADMIN. |
| ADMIN | The same authentication plus exact `ADMIN` checks through `requireRole()` on administration pages. `admin/staff.php` explicitly permits only the two role values `STAFF` and `ADMIN`. |

**Actor generalization is confirmed:** `includes/functions.php::adminLoggedIn()` accepts either active role; `requireAdmin()` imposes no ADMIN-only check. All STAFF operations use that shared gate, and `includes/orders.php::changeOrderStatus()` also accepts either authenticated role. ADMIN therefore inherits all STAFF use cases. `requireRole()` defaults to exact ADMIN and adds the administration permissions. No application route calls `requireRole('STAFF')` to exclude ADMIN. Page names containing “admin” do not by themselves establish ADMIN-only access. Public browsing is available to anyone; the diagram associates it with the customer role without implying that staff are forbidden from browsing.

CLI installation, schema auditing, demo seeding and initial administrator provisioning (including `database/create-admin.php`) are deployment tools outside this ordering-system use case boundary. They do not establish an additional business actor or a customer registration feature.

## Implemented Use Cases

IDs match the PlantUML aliases. Source paths are relative to the project root; named functions identify the proving logic. ADMIN inherits every row marked STAFF.

| ID / use case | Actor | Exact source files providing evidence | What the code actually allows | Status |
| --- | --- | --- | --- | --- |
| UC01 — View business contacts and opening hours | Customer / Guest | `index.php`; `includes/pickup.php` (`setting`) | Read configured phone/address and the weekly hours when `hours_confirmed=1`; otherwise see an unconfirmed-information message. The home page does not list dated exceptions. | IMPLEMENTED |
| UC02 — Browse menu and product allergen information | Customer / Guest | `menu.php`; `index.php`; `includes/functions.php` (`getMenuItems`, `getMenuByCategory`); `includes/catalog.php` (`productConfiguration`, `itemAllergens`) | Browse active products grouped by category, descriptions, prices, images, sizes and modifiers. Sold-out products/variants/options are indicated or disabled. The menu displays base-product allergen names or an unconfirmed-information message. | IMPLEMENTED |
| UC03 — Configure product and add to cart | Customer / Guest | `menu.php`; `includes/catalog.php` (`configuredItem`); `includes/functions.php` (`addProductToCart`) | Choose a required variant where active variants exist and modifier options within each group's limits. Add one configured unit; repeated identical configurations merge quantities, while distinct configurations get separate cart lines. Variant price replaces base price and modifiers add price deltas. | IMPLEMENTED |
| UC04 — View and manage cart | Customer / Guest | `cart.php`; `includes/functions.php` (`handleCartAction`, quantity/remove/clear helpers, total helpers, `refreshCart`); `includes/bootstrap.php` | Review configurations, quantities, unit/line prices and total; increase, decrease or enter quantity (0 removes), remove a line or clear the cart. Cart lines are refreshed against current catalog availability and prices, with a change message. Quantity is limited to 99 per configuration. No in-place variant/modifier editor exists. | IMPLEMENTED |
| UC05 — Place pickup order (pay at pickup) | Customer / Guest | `checkout.php`; `includes/functions.php` (`checkoutData`, `saveOrder`); `includes/pickup.php` (`validatePickup`, `reservePickup`); `database/migrations/003_order_model.php` | Review the summary and submit name, phone, requested pickup time and an optional note. Only `PAY_AT_PICKUP` is accepted. Orders are created pending restaurant confirmation, with configured item snapshots, and the cart is cleared. Submission requires enabled/unpaused ordering, confirmed hours, an eligible time and remaining slot capacity. No payment is collected online. | IMPLEMENTED |
| UC06 — Track order status and ready-time estimate | Customer / Guest | `order-success.php`; `api/tracking.php`; `includes/orders.php` (`orderStatusLabel`); `js/main.js` | View confirmation, pickup time, total, status and estimated ready time using the last-order session or a saved private tracking link. JavaScript polls every 9 seconds and displays status/estimate changes and connection errors. Tracking is unavailable for anonymized records. No customer login or cancellation control is provided. | IMPLEMENTED |
| UC07 — Sign in / sign out | STAFF, ADMIN | `admin/login.php`; `admin/logout.php`; `includes/functions.php` (`adminLoggedIn`, `requireAdmin`); `includes/admin-bootstrap.php` | Sign in using an active employee account's username/password and sign out. Account changes can revoke sessions; inactive, revoked and expired sessions cannot continue protected operations. | IMPLEMENTED |
| UC08 — Monitor orders and view order details / history | STAFF, ADMIN | `admin/orders.php`; `api/orders.php`; `includes/order-cards.php`; `admin/order.php`; `js/main.js`; `includes/admin-bootstrap.php` | Read the latest 100 orders grouped into new, in-progress, ready and finished buckets. Read customer contact details, notes, item configurations, total and displayed payment status; open order details and status history. Dashboard polling every 7 seconds refreshes cards and connection status. This is not a full searchable archive. | IMPLEMENTED |
| UC09 — Enable dashboard sound alerts | STAFF, ADMIN | `admin/orders.php`; `js/main.js` | Explicitly enable browser audio; subsequent dashboard polls play a short tone when a previously unseen order ID appears. This operates in the open dashboard and is not background push delivery. | IMPLEMENTED |
| UC10 — Manage order status and preparation estimate | STAFF, ADMIN | `admin/order.php`; `includes/orders.php` (`allowedOrderTransitions`, `changeOrderStatus`); `includes/functions.php` (`orderStatuses`, `adminLoggedIn`) | Accept with a required 1–240 minute preparation estimate, reject, cancel, mark preparing, ready, completed or no-show only along permitted transitions. Record a reason/note and expose history. Acceptance computes an estimated ready time. See the exact transition and estimate limitation below. | IMPLEMENTED |
| UC11 — Set product, variant and modifier availability | STAFF, ADMIN | `admin/availability.php`; `includes/admin-bootstrap.php`; `includes/catalog.php` | List active products, variants and modifier options and mark each `AVAILABLE` or `SOLD_OUT`. Customer configuration checks enforce these values. This does not edit prices or catalog definitions. | IMPLEMENTED |
| UC12 — Pause / resume online ordering | STAFF, ADMIN | `admin/online.php`; `includes/pickup.php` (`orderingEnabled`, `reservePickup`); `checkout.php` | Pause for 15, 30 or 60 minutes, pause until manually resumed, or clear the pause. Resuming does not override the administrator's global enable flag or hours-confirmation requirement. | IMPLEMENTED |
| UC13 — Create / edit products and control visibility | ADMIN | `admin/products.php`; `admin/product-add.php`; `admin/product-edit.php`; `includes/admin-product-form.php`; `includes/functions.php` (`adminProductData`, `requireRole`) | List, create and edit product name, description, category, price, existing local image filename and active/hidden state; activate/hide from the list. This is not image upload or permanent product deletion. | IMPLEMENTED |
| UC14 — Create / edit categories and their order | ADMIN | `admin/categories.php`; `includes/functions.php` (`requireRole`) | List, create and rename categories and edit their numeric display order. No category deletion action exists. | IMPLEMENTED |
| UC15 — Create / edit variants | ADMIN | `admin/catalog.php` (`kind=product_variants`); `includes/functions.php` (`requireRole`) | List, create and edit product variants with product association, name, price, ordering and active flag. Availability is handled separately by UC11. | IMPLEMENTED |
| UC16 — Create / edit modifier groups and options | ADMIN | `admin/catalog.php` (`kind=modifier_groups`, `kind=modifier_options`); `includes/catalog.php`; `includes/functions.php` (`requireRole`) | Define group name, SINGLE/MULTIPLE selection rules, minimum/maximum and active flag; define option group, name, additional price and active flag. Customer configuration enforces these rules. No hard-delete controls exist. | IMPLEMENTED |
| UC17 — Assign / unassign product modifier groups | ADMIN | `admin/relations.php` (`product_modifier_groups`); `includes/catalog.php` (`productConfiguration`); `includes/functions.php` (`requireRole`) | List relationships and assign/remove a group's association with a product using record IDs. This determines which active groups are offered for that product. | IMPLEMENTED |
| UC18 — Create / edit allergens and manage assignments | ADMIN | `admin/catalog.php` (`kind=allergens`); `admin/relations.php` (`product_allergens`, `variant_allergens`, `modifier_option_allergens`); `includes/catalog.php` (`itemAllergens`); `menu.php`; `includes/functions.php` (`requireRole`) | Create/edit allergen names and list/add/remove assignments to products, variants and modifier options. The customer menu currently displays only base-product assignments; assignment storage does not imply a dynamic configured-item allergen display. | IMPLEMENTED |
| UC19 — Set opening hours and dated exceptions | ADMIN | `admin/hours.php`; `includes/pickup.php` (`pickupHours`, `validatePickup`); `includes/functions.php` (`requireRole`) | Update weekly hours/closed days and create or overwrite a dated exception with hours/closed state and note. Pickup validation gives dated exceptions precedence. No exception-delete action or overnight opening interval exists. | IMPLEMENTED |
| UC20 — Configure pickup timing and slot capacity | ADMIN | `admin/settings.php`; `includes/pickup.php` (`validatePickup`, `reservePickup`); `includes/functions.php` (`requireRole`) | Set minimum preparation lead time, slot interval, per-slot order capacity and closing cutoff. Checkout enforces a maximum seven-day horizon, aligned intervals and capacity. This is a settings form, not an interactive available-slot calendar or per-slot capacity editor. | IMPLEMENTED |
| UC21 — Edit business and online ordering settings | ADMIN | `admin/settings.php`; `includes/pickup.php` (`setting`, `orderingEnabled`); `index.php`; `includes/functions.php` (`requireRole`) | Save business identity/contact/legal-information fields, global ordering enable and hours/menu/allergen confirmation flags, plus default preparation and retention-day values. Only global enable and hours confirmation participate in `orderingEnabled()`; menu/allergen confirmation flags do not gate checkout. Saving default preparation or retention days does not establish automatic estimation or data deletion. | IMPLEMENTED |
| UC22 — Manage staff accounts | ADMIN | `admin/staff.php`; `admin/login.php`; `includes/functions.php` (`adminLoggedIn`, `requireRole`) | List/create/edit employee accounts, change username, set/reset password, assign STAFF or ADMIN and activate/deactivate. Updates invalidate previous sessions. An administrator cannot deactivate or demote their own account. No self-registration or account-delete action exists. | IMPLEMENTED |

### Order status behavior and interface limits

The exact transitions in `includes/orders.php` are:

- PENDING → ACCEPTED, REJECTED or CANCELLED.
- ACCEPTED → PREPARING or CANCELLED.
- PREPARING → READY or CANCELLED.
- READY → COMPLETED or NO_SHOW.
- COMPLETED, REJECTED, CANCELLED and NO_SHOW have no outgoing transitions.

Cancellation is a restaurant employee action, not a customer permission. Completion records collection; it does not change payment status to PAID.

`changeOrderStatus()` also implements a same-status estimate revision when an authenticated POST supplies ACCEPTED or PREPARING with preparation minutes. `admin/order.php` passes those fields to the function, so the handler supports it, but the rendered status selector contains only outgoing transitions and does not offer the current state. The diagram keeps estimate management within UC10 and does not claim a separate visible “revise estimate” workflow. Entering preparation minutes during a normal PREPARING transition does not by itself update the estimate.

### JavaScript and endpoint coverage

Both API endpoints support existing use cases rather than introduce external actors: `api/orders.php` is staff-authenticated dashboard data; `api/tracking.php` is private-link customer tracking. Neither creates orders or accepts customer status changes.

`js/main.js` also provides failed-image fallback, clamps negative number inputs to zero and registers the service worker. `service-worker.js` caches designated static assets and returns `offline.html` when navigation fails. These are supporting interface behaviors, not separate business goals. The offline screen explicitly requires server connectivity for ordering and tracking. Manifest installation/shortcuts do not bypass authorization or implement offline ordering.

## Excluded / Not Implemented

These must not appear as implemented use cases in the diagram:

| Excluded functionality | Source-based reason |
| --- | --- |
| Online card payment, payment gateway, refunds | `checkout.php` states payment at pickup; `includes/functions.php::checkoutData()` rejects any method other than `PAY_AT_PICKUP`. No gateway request, callback or payment integration exists. |
| Mark order paid / reconcile payments | `payment_status` is present and displayed by `includes/order-cards.php` and returned by `api/tracking.php`, but no application action updates it. `changeOrderStatus()` does not mark completion paid. A schema field is insufficient evidence. |
| Customer registration, login, profile or account order history | Authentication reads `staff_users` in `admin/login.php`; public checkout uses guest contact data and a cart session. Private tracking links are not customer accounts. |
| Delivery, courier assignment or delivery tracking | Checkout captures pickup time and no delivery address. The implemented lifecycle is pickup-only. No courier role or delivery handler exists. |
| Customer cancellation, order editing or rescheduling after submission | `order-success.php` only displays tracking; `api/tracking.php` only reads an order. Status mutations are protected restaurant operations in `admin/order.php` and `includes/orders.php`. |
| Push notifications | `service-worker.js` has `push` and notification-click handlers, but no subscription registration/storage flow or server-side sender exists. An incoming-event handler alone is not an implemented push service. UC09 is only an open-dashboard audio alert. |
| SMS/email notifications | No server sender or customer subscription/delivery workflow exists. Business email settings do not implement messaging. |
| Dynamic allergen display for selected variant/modifiers | `itemAllergens()` can combine assignments, but `menu.php` calls it with `null` variant and empty options. Cart/checkout/tracking do not render combined allergens. Only base-product allergen viewing and administration of assignments qualify. |
| Allergen/menu confirmation as an ordering gate | These flags can be saved in `admin/settings.php`, but `orderingEnabled()` checks only global enable, hours confirmation and pause state. |
| Automatic retention/anonymization | `retention_days` is editable and tracking excludes already-anonymized rows; no executable cleanup routine sets `anonymized_at` or deletes personal data on a schedule. |
| Automatic default preparation estimate | `default_prep` is stored by settings, but acceptance requires an explicit preparation time; storing a value alone does not implement automatic estimation. |
| Search/filter/export orders, reports or analytics | `admin/orders.php` and `api/orders.php` select only the latest 100 records; no such controls/handlers exist. Status buckets are implemented, not a general filtering/reporting facility. |
| Hard-delete catalog entries, delete staff, delete opening exceptions, image upload | Catalog/staff/hours forms implement the specific edits above, not these actions. Relationship removal in `admin/relations.php` is implemented and is distinct from deleting the associated entities. Product images reference existing local files. |
| Live slot picker, capacity restoration after cancellation | Checkout uses a datetime input and server validation. `reservePickup()` increments reservations; status-change logic does not decrement them. Do not claim a displayed live slot inventory or automatic release. |
| Offline order placement, guaranteed background alerts | The service worker caches static resources and a fallback page. Order and tracking requests require the server; there is no offline submission queue. |
| Technical infrastructure as actor goals | Session checks, CSRF, database access, transactions, locking, hashes, idempotency and validation support the workflows and are not user use cases. |

## PlantUML Use Case Diagram

The standalone diagram is [use-case-diagram.puml](use-case-diagram.puml). It contains only the 22 implemented use cases above. ADMIN specializes STAFF, inheriting the operational permissions; customer and employee roles are otherwise independent.

No `<<include>>` or `<<extend>>` relationships are needed here: catalog choices are conditional parts of adding a product, pickup-time selection is part of checkout, authentication is a precondition of protected work, and tracking follows creation rather than being obligatorily executed by it. Ordinary navigation and temporal order do not justify UML dependency relationships.

```plantuml
@startuml
left to right direction
skinparam packageStyle rectangle
skinparam shadowing false
skinparam actorStyle awesome
skinparam wrapWidth 180

actor "Customer / Guest" as Guest
actor STAFF as Staff
actor ADMIN as Admin
Admin --|> Staff

rectangle "Balsių Kebabai Ordering System" {
  package "Customer ordering" {
    usecase "View business contacts\nand opening hours" as UC01
    usecase "Browse menu and\nproduct allergen information" as UC02
    usecase "Configure product\nand add to cart" as UC03
    usecase "View and manage cart" as UC04
    usecase "Place pickup order\n(pay at pickup)" as UC05
    usecase "Track order status\nand ready-time estimate" as UC06
  }
  package "Restaurant operations" {
    usecase "Sign in / sign out" as UC07
    usecase "Monitor orders and\nview order details / history" as UC08
    usecase "Enable dashboard\nsound alerts" as UC09
    usecase "Manage order status\nand preparation estimate" as UC10
    usecase "Set product, variant and\nmodifier availability" as UC11
    usecase "Pause / resume\nonline ordering" as UC12
  }
  package "Administration" {
    usecase "Create / edit products\nand control visibility" as UC13
    usecase "Create / edit categories\nand their order" as UC14
    usecase "Create / edit variants" as UC15
    usecase "Create / edit modifier\ngroups and options" as UC16
    usecase "Assign / unassign\nproduct modifier groups" as UC17
    usecase "Create / edit allergens\nand manage assignments" as UC18
    usecase "Set opening hours\nand dated exceptions" as UC19
    usecase "Configure pickup timing\nand slot capacity" as UC20
    usecase "Edit business and\nonline ordering settings" as UC21
    usecase "Manage staff accounts" as UC22
  }
}

Guest -- UC01
Guest -- UC02
Guest -- UC03
Guest -- UC04
Guest -- UC05
Guest -- UC06
Staff -- UC07
Staff -- UC08
Staff -- UC09
Staff -- UC10
Staff -- UC11
Staff -- UC12
Admin -- UC13
Admin -- UC14
Admin -- UC15
Admin -- UC16
Admin -- UC17
Admin -- UC18
Admin -- UC19
Admin -- UC20
Admin -- UC21
Admin -- UC22
@enduml
```
