# Conceptual class diagram audit

Audit date: 2026-10-31.

## Implementation note and evidence method

The current PHP implementation is primarily procedural. The classes below are **conceptual domain classes**, not claims that corresponding PHP class declarations, constructors, methods, repositories or ORM mappings exist. Persisted records are read through PDO into associative arrays; the cart is a session array. Operations shown on a class assign responsibility for implemented behavior to a domain concept, even where a page handler or free function performs it. Operation names are conceptual labels, with the actual procedural evidence identified below. They are not proposed future methods.

The audit covers `index.php`, `menu.php`, `cart.php`, `checkout.php`, `order-success.php`, every `admin/*.php` and `api/*.php` entry point, shared `includes/*.php`, the baseline schema and every migration, and domain-relevant behavior in `js/main.js` and `service-worker.js`. Authentication/bootstrap/configuration and command-line provisioning were checked to distinguish infrastructure from the domain. Tests, documentation, demo fixtures and comments are not evidence of a business feature by themselves.

**Schema verification:** a read-only inspection of the configured database used `SHOW TABLES`, `SHOW COLUMNS` and `information_schema.KEY_COLUMN_USAGE`. Its current domain columns and foreign keys match `database/balsiu_kebabai.sql` plus migrations `002_staff.php`, `003_order_model.php`, `004_history.php`, `006_pickup.php`, `007_catalog.php`, `009_allergens.php` and `010_snapshots.php`. `001_baseline.php` loads the baseline; `008_supplied_menu.php` supplies catalog data rather than additional domain types. No application source was modified.

In this specification, `?` denotes nullable storage, `decimal` denotes the persisted monetary decimal or the corresponding calculated cart amount, and a derived field is explicitly marked. Database foreign-key IDs are listed in the audit; the diagram usually expresses them as associations instead of duplicating them as attributes. Technical timestamps/security fields are documented here but mostly omitted from the report diagram for readability.

## Conceptual classes and evidence

All operations in this section are **IMPLEMENTED** in the cited executable code. Where an entity has no independent editor, snapshot capture or history recording is the only supported creation operation. None of these operations implies a PHP instance method.

### Category — persisted domain entity

- Table/attributes: `categories`: `id:int`, `name:string(100)`, `sort_order:int?` (default 0).
- Operations: `create(name, sortOrder)`, `edit(name, sortOrder)`; the edit includes renaming/reordering. No delete operation.
- Evidence: `database/balsiu_kebabai.sql`; `admin/categories.php` INSERT/UPDATE handlers; `includes/functions.php::getMenuByCategory()` and `getMenuItems()`; `menu.php`.

### Product — persisted domain entity

- Table/attributes: `products`: `id:int`, `category_id:int`, `name:string(150)`, `description:text?`, `price:decimal(10,2)`, `image:string(255)?`, `is_active:bool?`, `created_at:timestamp`, `menu_key:string(100)?`, `availability:AVAILABLE|SOLD_OUT`. `menu_key` is populated by supplied-menu migration code; it is not an editable business identifier in the UI.
- Operations: `create(details)`, `edit(details)` (including category, description, price and existing image filename), `setVisibility(active)`, `setAvailability(value)`, `loadConfiguration()`.
- Evidence: `database/balsiu_kebabai.sql`; `database/migrations/007_catalog.php`, `008_supplied_menu.php`; `admin/products.php`, `admin/product-add.php`, `admin/product-edit.php`, `includes/admin-product-form.php`; `includes/functions.php::adminProductData()`; `admin/availability.php`; `includes/catalog.php::productConfiguration()`; `menu.php`.

### ProductVariant — persisted domain entity

- Table/attributes: `product_variants`: `id:int`, `product_id:int`, `name:string(150)`, `price:decimal(10,2)`, `is_active:bool`, `availability:AVAILABLE|SOLD_OUT`, `sort_order:int`. Product/name is unique.
- Operations: `create(details)`, `edit(details)` including product assignment, price, ordering and active state; `setAvailability(value)`.
- Evidence: `database/migrations/007_catalog.php`; `admin/catalog.php` (`kind=product_variants`); `admin/availability.php`; `includes/catalog.php::productConfiguration()` and `configuredItem()`; `menu.php`. Selecting an available active variant replaces the base product price; it does not add to it.

### ModifierGroup — persisted domain entity

- Table/attributes: `modifier_groups`: `id:int`, `name:string(100)`, `selection_type:SINGLE|MULTIPLE`, `min_selected:int`, `max_selected:int`, `is_active:bool`.
- Operations: `create(details)`, `edit(details)` (including selection limits), `assignToProduct(product)`, `unassignFromProduct(product)`.
- Evidence: `database/migrations/007_catalog.php`; `admin/catalog.php` (`kind=modifier_groups`); `admin/relations.php` (`product_modifier_groups`); `includes/catalog.php::productConfiguration()` and `configuredItem()`. Minimum/maximum selection constraints are enforced when pricing/configuring a cart line; group rules do not express database row-count multiplicities.

### ModifierOption — persisted domain entity

- Table/attributes: `modifier_options`: `id:int`, `group_id:int`, `name:string(150)`, `price_delta:decimal(10,2)`, `is_active:bool`, `availability:AVAILABLE|SOLD_OUT`. Group/name is unique.
- Operations: `create(details)`, `edit(details)` (including group, additional price and active state), `setAvailability(value)`.
- Evidence: `database/migrations/007_catalog.php`; `admin/catalog.php` (`kind=modifier_options`); `admin/availability.php`; `includes/catalog.php::configuredItem()`; `menu.php`. Selected available options add their price deltas once each; duplicate option IDs are rejected.

### Allergen — persisted domain entity

- Table/attributes: `allergens`: `id:int`, `name:string(150)` unique.
- Operations: `create(name)`, `rename(name)`, `assignTo(subject)`, `unassignFrom(subject)` where subject is Product, ProductVariant or ModifierOption.
- Evidence: `database/migrations/009_allergens.php`; `admin/catalog.php` (`kind=allergens`); `admin/relations.php`; `includes/catalog.php::itemAllergens()`; `menu.php`. The helper can combine all three assignment kinds, but the current menu calls it with only the product ID and displays base-product allergens. The diagram does not imply a dynamic allergen preview for selected configurations.

### Order — persisted domain entity

- Table/attributes: `orders`: `id:int`, `customer_name:string(100)`, `customer_phone:string(30)`, `pickup_time:datetime`, `payment_method:string(50)`, `status:string(50)?`, `total_price:decimal(10,2)`, `created_at:timestamp`; migration additions: `public_number:string(30)?` unique, `payment_status:UNPAID|PAID`, `customer_note:string(1000)`, `pickup_type:string(20)` default SCHEDULED, `requested_pickup_at:datetime?`, `accepted_at:datetime?`, `estimated_prep_minutes:int?`, `estimated_ready_at:datetime?`, `ready_at:datetime?`, `completed_at:datetime?`, `tracking_token_hash:char(64)?` unique, `idempotency_key:char(64)?` unique, `version:int`, `updated_at:timestamp`, `anonymized_at:datetime?`.
- Operations: `place(cart, contact, pickupTime, note)`; `allowedTransitions()`; `changeStatus(next, reason, prepMinutes)`; `track(privateToken)` (read status/estimate and public confirmation information).
- Evidence: `database/balsiu_kebabai.sql`; `database/migrations/003_order_model.php`; `checkout.php`; `includes/functions.php::checkoutData()` and `saveOrder()`; `includes/orders.php::allowedOrderTransitions()` and `changeOrderStatus()`; `admin/order.php`; `order-success.php`; `api/tracking.php`.
- Behavior: checkout creates PENDING orders with PAY_AT_PICKUP, default UNPAID, and matching `pickup_time`/`requested_pickup_at`. Customer name/phone are order fields, not a Customer entity. Acceptance requires 1–240 preparation minutes and computes ready time; READY and COMPLETED set their respective timestamps. No mark-paid, refund, customer cancellation, pickup rescheduling or anonymization operation exists. `pickup_type` is stored but has no implemented alternative pickup-mode selection.
- Transitions: PENDING → ACCEPTED/REJECTED/CANCELLED; ACCEPTED → PREPARING/CANCELLED; PREPARING → READY/CANCELLED; READY → COMPLETED/NO_SHOW; terminal states have no outgoing transitions. Same-state estimate updates for ACCEPTED/PREPARING are supported by the handler when preparation minutes are supplied, but the rendered selector only offers outgoing statuses, so a separate estimate-edit UI must not be inferred.

### OrderItem — persisted domain entity containing historical snapshots

- Table/attributes: `order_items`: `id:int`, `order_id:int`, `product_id:int?`, `product_name:string(150)`, `quantity:int`, `price:decimal(10,2)`, `options:text?`, `variant_name:string(150)`, `base_unit_price:decimal(10,2)?`, `unit_price:decimal(10,2)?`, `line_total:decimal(10,2)?`.
- Operations: `captureFrom(cartLine)` during order placement; `calculateLineTotal()` for displayed item totals, implemented by `getCartTotal([$item])`. No post-placement line editor exists.
- Evidence: `database/balsiu_kebabai.sql`; `database/migrations/010_snapshots.php`; `includes/functions.php::saveOrder()` and `getCartTotal()`; `admin/order.php`; `includes/order-cards.php`.
- `price` and `unit_price` are both written with the configured unit price; `base_unit_price` retains the product/variant price before option deltas; `line_total` captures quantity × configured price. `options` is a textual group/name summary. `product_id` is a nullable live reference with ON DELETE SET NULL, while names/prices remain independent snapshots. **There is no `variant_id`.**

### OrderItemOption — persisted domain entity containing historical snapshots

- Table/attributes: `order_item_options`: `id:int`, `order_item_id:int`, `group_name:string(100)`, `option_name:string(150)`, `quantity:int`, `unit_price_delta:decimal(10,2)`.
- Operation: `captureFrom(selectedOption)` during order placement. The application currently inserts quantity 1 for each selected option; the column alone does not establish editable option quantities.
- Evidence: `database/migrations/010_snapshots.php`; `includes/functions.php::saveOrder()`. Current order pages render the parent's `options` summary rather than independently editing these rows.
- **No `option_id`, `group_id`, ProductVariant relationship or live ModifierOption relationship exists.** Names and price delta are snapshots.

### OrderStatusHistory — persisted domain entity

- Table/attributes: `order_status_history`: `id:int`, `order_id:int`, `from_status:string(30)?`, `to_status:string(30)`, `staff_user_id:int?`, `reason:string(1000)`, `created_at:timestamp`.
- Operation: `recordTransition(order, staff, reason)` as part of `changeOrderStatus()`; no history edit/delete workflow.
- Evidence: `database/migrations/004_history.php`; `includes/orders.php::changeOrderStatus()`; `admin/order.php` history display. Same-state estimate revisions also insert history. Checkout itself does not insert an initial PENDING history row.

### StaffUser — persisted domain entity

- Table/attributes: `staff_users`: `id:int`, `username:string(100)` unique, `password_hash:string(255)`, `role:ADMIN|STAFF`, `is_active:bool`, `session_version:int`, `created_at:timestamp`, `updated_at:timestamp`.
- Operations: `authenticate(username, password)`, `create(details)`, `editAccount(details)`, `resetPassword(password)`, `setRole(role)`, `setActive(active)`. The last three are behaviors of the same account-edit handler, not independent endpoints. Updates revoke existing sessions.
- Evidence: `database/migrations/002_staff.php`; `admin/login.php`; `admin/staff.php`; `includes/functions.php::adminLoggedIn()`, `requireAdmin()` and `requireRole()`; `includes/admin-bootstrap.php`; `database/create-admin.php` (CLI provisioning only).
- Both roles use one entity; ADMIN and STAFF are not PHP subclasses or separate tables. ADMIN has shared operational access plus exact-ADMIN administration rights. A history row optionally references its acting employee; an order has no staff-owner/assignee foreign key.

### PickupSlot — persisted domain entity

- Table/attributes: `pickup_slots`: `id:int`, `starts_at:datetime` unique, `reserved:int` default 0.
- Operation: `reserveIfCapacityAvailable(capacity)` creates a slot if necessary, checks its counter against configured capacity and increments it within successful checkout.
- Evidence: `database/migrations/006_pickup.php`; `includes/pickup.php::reservePickup()`; `includes/functions.php::saveOrder()`. Capacity is a setting, not an attribute in this table. No reservation-release behavior or per-order reservation record exists.

### OpeningHours — persisted domain entity (one weekly day)

- Table/attributes: `opening_hours`: `weekday:tinyint` primary key, `opens:time?`, `closes:time?`, `is_closed:bool`. Migration seeds days 1–7; the UI validates that range. This class represents one row, not a separate schedule container.
- Operation: `updateHours(opens, closes, closed)` for the selected weekday; closed rows store null times. The form requires an opening time before the closing time for an open day.
- Evidence: `database/migrations/006_pickup.php`; `admin/hours.php`; `includes/pickup.php::pickupHours()`; `index.php`. No overnight-interval editor exists.

### OpeningException — persisted domain entity (one dated override)

- Table/attributes: `opening_exceptions`: `day:date` primary key, `opens:time?`, `closes:time?`, `is_closed:bool`, `note:string(255)`.
- Operation: `saveForDate(day, opens, closes, closed, note)` inserts or overwrites the dated exception. No delete operation.
- Evidence: `database/migrations/006_pickup.php`; `admin/hours.php`; `includes/pickup.php::pickupHours()`. A matching date overrides weekly hours, including a closed-day override; this is a lookup rule, not a foreign key to OpeningHours.

### Setting — persisted domain entity (key/value entry)

- Table/attributes: `settings`: `setting_key:string(100)` primary key, `setting_value:text`. The diagram intentionally models an actual key/value row, not a fictitious singleton database row with dozens of typed columns.
- Operations: `read(key, default)`, `updateConfiguredValues(values)` via the administration form, `activateOnlineOrdering()` via the ADMIN-only multi-step confirmation, and `pauseOrdering(durationOrManual)` / `resumeOrdering()` via the `paused_until` entry. Global activation (`online_enabled`) is separate from the temporary pause.
- Evidence: `database/migrations/006_pickup.php`; `includes/pickup.php::setting()`; `admin/settings.php`; `admin/online.php`; `index.php`.
- Implemented keys: `online_enabled`, `paused_until`, `minimum_prep`, `default_prep`, `slot_interval`, `slot_capacity`, `cutoff`, `hours_confirmed`, `menu_confirmed`, `allergens_confirmed`, `retention_days`, `business_name`, `business_legal_name`, `business_code`, `business_address`, `business_phone`, `business_email`, `business_vmvt`, `business_internet_trade`. Numeric/boolean meanings are interpreted by code; storage remains text.
- `default_prep` and `retention_days` are editable values but have no automatic estimation/cleanup consumer. Menu/allergen confirmation flags are editable but do not gate ordering. The activation checklist is confirmed in the ADMIN session flow; `hours_confirmed` is also required for actual order acceptance. Pause values are empty (resumed), `manual`, or a future expiry datetime; timed pauses cease blocking when expired.

### Cart — transient/application object

- Representation/attributes: `$_SESSION['cart']`, conceptually `items:map<line_id,CartLine>`; `/count:int` and `/total:decimal` are derived, not stored database columns.
- Operations: `add(product, variant, options)`, `changeQuantity(lineId, quantity)`, `remove(lineId)`, `clear()`, `refresh()`, `calculateTotal()`.
- Evidence: `includes/bootstrap.php`; `includes/functions.php::addProductToCart()`, `updateCartItemQuantity()`, `removeCartItem()`, `clearCart()`, `refreshCart()`, `getCartCount()` and `getCartTotal()`; `menu.php`; `cart.php`; `checkout.php`.
- Identical configurations merge quantities; different configurations occupy different lines. Quantity is 1–99 on existing lines; setting zero removes a line. Refresh rebuilds prices/options and removes configurations no longer purchasable. Checkout empties the cart after saving the order. There is no persisted cart table or customer owner FK.

### CartLine — transient/application object (configured-item associative array)

- Actual array keys: `id:int` (product ID, not an order-item ID), `line_id:string`, `variant_id:int?`, `variant_name:string`, `selected_options:int[]`, `options:array` of `{id,group_name,name,price_delta}`, `name:string`, `base_price:decimal`, `price:decimal`, `quantity:int`.
- Operations: `configureAndPrice(product, variant, options, quantity)` and `calculateLineTotal()`.
- Evidence: `includes/catalog.php::configuredItem()`; `includes/functions.php::getCartTotal()`, cart helpers and `saveOrder()`; `menu.php`; `cart.php`; `checkout.php`.
- Configuration checks current product/variant/option availability, active flags and modifier group limits, rejects unrelated/duplicate options and calculates price. The retained variant/option IDs belong to this transient representation and are **not** copied into nonexistent columns on order snapshots. Embedded selected-option arrays do not require a further class in the report diagram.

### PickupPolicy — conceptual representation of procedural PHP logic

- No table and no independently stored attributes. It is a grouping of existing free functions, not a deployed PHP service class.
- Operations: `orderingEnabled()`, `hoursForDate(day)` (actual function `pickupHours()`), `validatePickup(time)`, `reservePickup(time)`.
- Evidence: `includes/pickup.php`; `includes/functions.php::checkoutData()` and `saveOrder()`; `checkout.php`.
- Reads settings and dated/weekly hours; requires global enable, confirmed hours and no effective pause. Validates lead time, maximum seven-day horizon, same-day opening/cutoff window and slot alignment. Reserves capacity using the timestamp slot counter. Its dashed dependencies make the implemented collaboration visible without inventing a persisted order-slot or schedule-settings relationship.

## Relationships and multiplicities

Multiplicities below describe the actual schema, including records the schema permits even if normal checkout is stricter. Every solid persisted association corresponds to the stated foreign key or join table. Plain association is used for persisted parent/child links: foreign keys alone do not establish UML lifecycle composition, and this application does not implement cascading aggregate deletion. The only composition shown is the transient cart's owned lines, whose removal/clearing is implemented.

| Relationship | Multiplicities and evidence |
| --- | --- |
| Category — Product | Each Product has **1** Category; each Category has **0..*** Products. Non-null `products.category_id` → `categories.id`, baseline SQL. |
| Product — ProductVariant | Each ProductVariant has **1** Product; Product has **0..*** variants. Non-null `product_variants.product_id` → `products.id`, migration 007. Active variants make selection required by `configuredItem()`; this is not a minimum stored child count. |
| Product — ModifierGroup | **0..*** at both ends via `product_modifier_groups(product_id,group_id)`, composite primary key and two non-null FKs, migration 007. Assignment/removal in `admin/relations.php`. No extra join entity is needed because it has no additional domain data. |
| ModifierGroup — ModifierOption | Each ModifierOption has **1** ModifierGroup; a group has **0..*** options. Non-null `modifier_options.group_id`, migration 007. Selection maximum is an order/cart rule, not an upper bound on group membership. |
| Product — Allergen | **0..*** at both ends via `product_allergens(product_id,allergen_id)`, composite PK, migration 009. |
| ProductVariant — Allergen | **0..*** at both ends via `variant_allergens(variant_id,allergen_id)`, composite PK, migration 009. |
| ModifierOption — Allergen | **0..*** at both ends via `modifier_option_allergens(option_id,allergen_id)`, composite PK, migration 009. All three allergen join tables contain only the two FK columns. |
| Order — OrderItem | Each OrderItem has **1** Order; each Order has **0..*** OrderItems by schema (`order_items.order_id`, baseline). `saveOrder()` refuses an empty cart and creates **1..*** items for a newly placed application order. The diagram shows the schema's 0..* and notes the application invariant. |
| Product — OrderItem | Each OrderItem references **0..1** Product; each Product can be referenced by **0..*** historical items. Nullable `product_id`, ON DELETE SET NULL, baseline. Snapshot names/prices are retained without requiring the current product. |
| OrderItem — OrderItemOption | Each option snapshot has **1** OrderItem; each item has **0..*** option snapshots. Non-null `order_item_id`, migration 010. No FK to a live option/group. |
| Order — OrderStatusHistory | Each event has **1** Order; each Order has **0..*** events. Non-null `order_id`, migration 004. Creation need not generate a history event. |
| StaffUser — OrderStatusHistory | Each event references **0..1** StaffUser; each employee can be referenced by **0..*** events. Nullable `staff_user_id` with ON DELETE SET NULL, migration 004. Normal status changes insert the acting employee ID. |
| Cart — CartLine | **1** owning Cart per retained CartLine and **0..*** lines per Cart; transient composition from `$_SESSION['cart']` and its remove/clear operations, not a database FK. |

### Application dependencies, not stored associations

- CartLine configuration reads one Product, optionally one ProductVariant and zero or more ModifierOptions using transient IDs. These are dashed validation/selection dependencies, not new FKs. The variant must belong to the product, and options must belong to assigned active groups (`configuredItem()`).
- Order placement consumes Cart and invokes PickupPolicy. The order contains snapshots rather than an enduring Cart reference.
- PickupPolicy reads Setting entries, OpeningHours and OpeningException and increments PickupSlot. These dashed arrows have no persisted association multiplicities because no reference records exist.
- `orders.pickup_time` is used as the timestamp passed to `reservePickup()`, which looks up the unique `pickup_slots.starts_at`. **There is no `orders.pickup_slot_id` or reverse order link in PickupSlot**; equal timestamps are not a foreign key. The counter does not identify individual orders and is not decremented on cancellation.
- OpeningException overrides OpeningHours by date-to-weekday lookup. There is no FK between these tables and no stored Settings-to-schedule/slot association.
- StaffUser is associated with status events, not assigned to orders/products as an owner. Role permissions are access rules, not domain inheritance between ADMIN and STAFF classes.

## Excluded / not implemented concepts

| Concept | Reason for exclusion |
| --- | --- |
| Concrete PHP domain classes, repositories or ORM entities | Implementation uses free functions, page handlers, PDO and arrays. The diagram is conceptual only. |
| Customer account / registered Customer | No customer authentication/table; contact fields belong to Order, and Cart is guest session data. |
| PaymentGateway, online payment, refund, markPaid operation | Checkout only accepts PAY_AT_PICKUP. Payment status is persisted/displayed but has no update workflow; COMPLETED does not mark PAID. |
| Courier, Delivery, delivery address | Only pickup ordering is implemented. |
| PushSubscription / notification sender | Service worker handles incoming push events, but no subscription/storage flow or server sender is implemented. Dashboard polling/audio does not create a persisted notification model. |
| Analytics/report classes | No implemented report/analytics workflows or domain records. |
| Reservation entity / order-slot association | Only a timestamp-keyed counter exists; no per-order reservation table or FK. No release/cancellation capacity restoration operation. |
| OrderItem-to-ProductVariant / OrderItemOption-to-ModifierOption | No such snapshot FKs exist. Variant and option names/prices are copied historical data. |
| Automatic retention/anonymization service | Retention setting and `anonymized_at` column exist, but no executable cleanup routine. The tracking query's exclusion of anonymized rows is not a cleanup operation. |
| Order editing/customer cancellation | Public tracking is read-only; cancellation is an authenticated staff status transition. No customer line-edit/reschedule workflow. |
| Separate ADMIN and STAFF subclasses | One `staff_users` table and role field implement both, with shared authentication. |
| Legacy Admin entity | `admins` remains in the baseline/live schema, and migration 002 imports it into `staff_users`; runtime login and account management use `staff_users`. The unused legacy table is omitted from the main current business model. |
| Migration record / PDO / CSRF / session security types | Infrastructure, not primary business classes. `schema_migrations` is a deployment record. Security attributes on StaffUser/Order are documented but mostly suppressed in the diagram. |
| Extra classes for four simple catalog join tables | They carry only FK pairs; ordinary many-to-many associations preserve their implemented meaning without adding report clutter. |

`js/main.js` periodically fetches order/tracking data and optionally plays dashboard audio. Its image fallback and numeric-input guard do not add domain entities. `service-worker.js` supplies static caching/offline fallback; it does not implement an offline order model.

## Diagram

See [class-diagram.puml](class-diagram.puml). It includes the 15 persisted domain concepts, two transient cart concepts and one explicit grouping of procedural pickup logic. Important business fields and supported operations are shown; the full attribute audit above retains the schema detail. Solid relationships carry schema multiplicities, transient composition is labeled, and dashed arrows denote procedural dependencies. No aggregation diamonds are used merely to decorate database relationships.
