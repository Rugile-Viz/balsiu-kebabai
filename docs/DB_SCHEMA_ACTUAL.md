# Faktinė DB schema – 2026-10-19

Šaltinis: gyvos `balsiu_kebabai` DB `information_schema`; serveris `10.4.32-MariaDB`. Ne ankstesnis SQL planas. 21 lentelė. Duomenų reikšmės ir slaptažodžiai neeksportuojami.

Visos lentelės InnoDB. Toliau išvardyti visi laukai, PK, indeksai ir visi faktiškai deklaruoti FK. `NULL` reiškia neprivalomą reikšmę. FK trynimo taisyklės yra DB taisyklės, o ne numanomas programos elgesys.

## `admins`

PK: `id`. Audito metu įrašų: 1.

| Laukas | Tipas | NULL | Raktas / papildomai | Numatytoji reikšmė |
|---|---|---|---|---|
| `id` | `int(11)` | NO | PRI; auto_increment | `—` |
| `username` | `varchar(100)` | NO | UNI | `—` |
| `password` | `varchar(255)` | NO |  | `—` |

Indeksai: `PRIMARY(id)` UNIQUE; `username(username)` UNIQUE.

Deklaruotų FK nėra.


## `allergens`

PK: `id`. Audito metu įrašų: 0.

| Laukas | Tipas | NULL | Raktas / papildomai | Numatytoji reikšmė |
|---|---|---|---|---|
| `id` | `int(11)` | NO | PRI; auto_increment | `—` |
| `name` | `varchar(150)` | NO | UNI | `—` |

Indeksai: `name(name)` UNIQUE; `PRIMARY(id)` UNIQUE.

Deklaruotų FK nėra.


## `categories`

PK: `id`. Audito metu įrašų: 6.

| Laukas | Tipas | NULL | Raktas / papildomai | Numatytoji reikšmė |
|---|---|---|---|---|
| `id` | `int(11)` | NO | PRI; auto_increment | `—` |
| `name` | `varchar(100)` | NO |  | `—` |
| `sort_order` | `int(11)` | YES |  | `0` |

Indeksai: `PRIMARY(id)` UNIQUE.

Deklaruotų FK nėra.


## `modifier_groups`

PK: `id`. Audito metu įrašų: 2.

| Laukas | Tipas | NULL | Raktas / papildomai | Numatytoji reikšmė |
|---|---|---|---|---|
| `id` | `int(11)` | NO | PRI; auto_increment | `—` |
| `name` | `varchar(100)` | NO |  | `—` |
| `selection_type` | `enum('SINGLE','MULTIPLE')` | NO |  | `'SINGLE'` |
| `min_selected` | `int(11)` | NO |  | `0` |
| `max_selected` | `int(11)` | NO |  | `1` |
| `is_active` | `tinyint(4)` | NO |  | `1` |

Indeksai: `PRIMARY(id)` UNIQUE.

Deklaruotų FK nėra.


## `modifier_options`

PK: `id`. Audito metu įrašų: 15.

| Laukas | Tipas | NULL | Raktas / papildomai | Numatytoji reikšmė |
|---|---|---|---|---|
| `id` | `int(11)` | NO | PRI; auto_increment | `—` |
| `group_id` | `int(11)` | NO | MUL; FK | `—` |
| `name` | `varchar(150)` | NO |  | `—` |
| `price_delta` | `decimal(10,2)` | NO |  | `0.00` |
| `is_active` | `tinyint(4)` | NO |  | `1` |
| `availability` | `enum('AVAILABLE','SOLD_OUT')` | NO |  | `'AVAILABLE'` |

Indeksai: `group_id(group_id, name)` UNIQUE; `PRIMARY(id)` UNIQUE.

- `modifier_groups.id` 1 → N `modifier_options.group_id`; vaiko nuoroda 1; DELETE RESTRICT; UPDATE RESTRICT

## `modifier_option_allergens`

PK: `option_id, allergen_id`. Audito metu įrašų: 0.

| Laukas | Tipas | NULL | Raktas / papildomai | Numatytoji reikšmė |
|---|---|---|---|---|
| `option_id` | `int(11)` | NO | PRI; FK | `—` |
| `allergen_id` | `int(11)` | NO | PRI; FK | `—` |

Indeksai: `allergen_id(allergen_id)`; `PRIMARY(option_id, allergen_id)` UNIQUE.

- `modifier_options.id` 1 → N `modifier_option_allergens.option_id`; vaiko nuoroda 1; DELETE RESTRICT; UPDATE RESTRICT
- `allergens.id` 1 → N `modifier_option_allergens.allergen_id`; vaiko nuoroda 1; DELETE RESTRICT; UPDATE RESTRICT

## `opening_exceptions`

PK: `day`. Audito metu įrašų: 0.

| Laukas | Tipas | NULL | Raktas / papildomai | Numatytoji reikšmė |
|---|---|---|---|---|
| `day` | `date` | NO | PRI | `—` |
| `opens` | `time` | YES |  | `NULL` |
| `closes` | `time` | YES |  | `NULL` |
| `is_closed` | `tinyint(4)` | NO |  | `1` |
| `note` | `varchar(255)` | NO |  | `''` |

Indeksai: `PRIMARY(day)` UNIQUE.

Deklaruotų FK nėra.


## `opening_hours`

PK: `weekday`. Audito metu įrašų: 7.

| Laukas | Tipas | NULL | Raktas / papildomai | Numatytoji reikšmė |
|---|---|---|---|---|
| `weekday` | `tinyint(4)` | NO | PRI | `—` |
| `opens` | `time` | YES |  | `NULL` |
| `closes` | `time` | YES |  | `NULL` |
| `is_closed` | `tinyint(4)` | NO |  | `1` |

Indeksai: `PRIMARY(weekday)` UNIQUE.

Deklaruotų FK nėra.


## `orders`

PK: `id`. Audito metu įrašų: 0.

| Laukas | Tipas | NULL | Raktas / papildomai | Numatytoji reikšmė |
|---|---|---|---|---|
| `id` | `int(11)` | NO | PRI; auto_increment | `—` |
| `customer_name` | `varchar(100)` | NO |  | `—` |
| `customer_phone` | `varchar(30)` | NO |  | `—` |
| `pickup_time` | `datetime` | NO |  | `—` |
| `payment_method` | `varchar(50)` | NO |  | `—` |
| `status` | `varchar(50)` | YES |  | `'PENDING'` |
| `total_price` | `decimal(10,2)` | NO |  | `—` |
| `created_at` | `timestamp` | NO |  | `current_timestamp()` |
| `public_number` | `varchar(30)` | YES | UNI | `NULL` |
| `payment_status` | `enum('UNPAID','PAID')` | NO |  | `'UNPAID'` |
| `customer_note` | `varchar(1000)` | NO |  | `''` |
| `pickup_type` | `varchar(20)` | NO |  | `'SCHEDULED'` |
| `requested_pickup_at` | `datetime` | YES |  | `NULL` |
| `accepted_at` | `datetime` | YES |  | `NULL` |
| `estimated_prep_minutes` | `int(11)` | YES |  | `NULL` |
| `estimated_ready_at` | `datetime` | YES |  | `NULL` |
| `ready_at` | `datetime` | YES |  | `NULL` |
| `completed_at` | `datetime` | YES |  | `NULL` |
| `tracking_token_hash` | `char(64)` | YES | UNI | `NULL` |
| `idempotency_key` | `char(64)` | YES | UNI | `NULL` |
| `version` | `int(11)` | NO |  | `1` |
| `updated_at` | `timestamp` | NO | on update current_timestamp() | `current_timestamp()` |
| `anonymized_at` | `datetime` | YES |  | `NULL` |

Indeksai: `PRIMARY(id)` UNIQUE; `unique_idempotency_key(idempotency_key)` UNIQUE; `unique_public_number(public_number)` UNIQUE; `unique_tracking_token_hash(tracking_token_hash)` UNIQUE.

Deklaruotų FK nėra.


## `order_items`

PK: `id`. Audito metu įrašų: 0.

| Laukas | Tipas | NULL | Raktas / papildomai | Numatytoji reikšmė |
|---|---|---|---|---|
| `id` | `int(11)` | NO | PRI; auto_increment | `—` |
| `order_id` | `int(11)` | NO | MUL; FK | `—` |
| `product_id` | `int(11)` | YES | MUL; FK | `NULL` |
| `product_name` | `varchar(150)` | NO |  | `—` |
| `quantity` | `int(11)` | NO |  | `—` |
| `price` | `decimal(10,2)` | NO |  | `—` |
| `options` | `text` | YES |  | `NULL` |
| `variant_name` | `varchar(150)` | NO |  | `''` |
| `base_unit_price` | `decimal(10,2)` | YES |  | `NULL` |
| `unit_price` | `decimal(10,2)` | YES |  | `NULL` |
| `line_total` | `decimal(10,2)` | YES |  | `NULL` |

Indeksai: `fk_order_items_product(product_id)`; `idx_order_id(order_id)`; `PRIMARY(id)` UNIQUE.

- `orders.id` 1 → N `order_items.order_id`; vaiko nuoroda 1; DELETE RESTRICT; UPDATE RESTRICT
- `products.id` 1 → N `order_items.product_id`; vaiko nuoroda 0..1; DELETE SET NULL; UPDATE RESTRICT

## `order_item_options`

PK: `id`. Audito metu įrašų: 0.

| Laukas | Tipas | NULL | Raktas / papildomai | Numatytoji reikšmė |
|---|---|---|---|---|
| `id` | `int(11)` | NO | PRI; auto_increment | `—` |
| `order_item_id` | `int(11)` | NO | MUL; FK | `—` |
| `group_name` | `varchar(100)` | NO |  | `—` |
| `option_name` | `varchar(150)` | NO |  | `—` |
| `quantity` | `int(11)` | NO |  | `1` |
| `unit_price_delta` | `decimal(10,2)` | NO |  | `—` |

Indeksai: `order_item_id(order_item_id)`; `PRIMARY(id)` UNIQUE.

- `order_items.id` 1 → N `order_item_options.order_item_id`; vaiko nuoroda 1; DELETE RESTRICT; UPDATE RESTRICT

## `order_status_history`

PK: `id`. Audito metu įrašų: 0.

| Laukas | Tipas | NULL | Raktas / papildomai | Numatytoji reikšmė |
|---|---|---|---|---|
| `id` | `int(11)` | NO | PRI; auto_increment | `—` |
| `order_id` | `int(11)` | NO | MUL; FK | `—` |
| `from_status` | `varchar(30)` | YES |  | `NULL` |
| `to_status` | `varchar(30)` | NO |  | `—` |
| `staff_user_id` | `int(11)` | YES | MUL; FK | `NULL` |
| `reason` | `varchar(1000)` | NO |  | `''` |
| `created_at` | `timestamp` | NO |  | `current_timestamp()` |

Indeksai: `history_order(order_id, created_at)`; `PRIMARY(id)` UNIQUE; `staff_user_id(staff_user_id)`.

- `orders.id` 1 → N `order_status_history.order_id`; vaiko nuoroda 1; DELETE RESTRICT; UPDATE RESTRICT
- `staff_users.id` 1 → N `order_status_history.staff_user_id`; vaiko nuoroda 0..1; DELETE SET NULL; UPDATE RESTRICT

## `pickup_slots`

PK: `id`. Audito metu įrašų: 0.

| Laukas | Tipas | NULL | Raktas / papildomai | Numatytoji reikšmė |
|---|---|---|---|---|
| `id` | `int(11)` | NO | PRI; auto_increment | `—` |
| `starts_at` | `datetime` | NO | UNI | `—` |
| `reserved` | `int(11)` | NO |  | `0` |

Indeksai: `PRIMARY(id)` UNIQUE; `starts_at(starts_at)` UNIQUE.

Deklaruotų FK nėra.


## `products`

PK: `id`. Audito metu įrašų: 37.

| Laukas | Tipas | NULL | Raktas / papildomai | Numatytoji reikšmė |
|---|---|---|---|---|
| `id` | `int(11)` | NO | PRI; auto_increment | `—` |
| `category_id` | `int(11)` | NO | MUL; FK | `—` |
| `name` | `varchar(150)` | NO |  | `—` |
| `description` | `text` | YES |  | `NULL` |
| `price` | `decimal(10,2)` | NO |  | `—` |
| `image` | `varchar(255)` | YES |  | `NULL` |
| `is_active` | `tinyint(1)` | YES |  | `1` |
| `created_at` | `timestamp` | NO |  | `current_timestamp()` |
| `menu_key` | `varchar(100)` | YES |  | `NULL` |
| `availability` | `enum('AVAILABLE','SOLD_OUT')` | NO |  | `'AVAILABLE'` |

Indeksai: `idx_category_id(category_id)`; `PRIMARY(id)` UNIQUE.

- `categories.id` 1 → N `products.category_id`; vaiko nuoroda 1; DELETE RESTRICT; UPDATE RESTRICT

## `product_allergens`

PK: `product_id, allergen_id`. Audito metu įrašų: 0.

| Laukas | Tipas | NULL | Raktas / papildomai | Numatytoji reikšmė |
|---|---|---|---|---|
| `product_id` | `int(11)` | NO | PRI; FK | `—` |
| `allergen_id` | `int(11)` | NO | PRI; FK | `—` |

Indeksai: `allergen_id(allergen_id)`; `PRIMARY(product_id, allergen_id)` UNIQUE.

- `products.id` 1 → N `product_allergens.product_id`; vaiko nuoroda 1; DELETE RESTRICT; UPDATE RESTRICT
- `allergens.id` 1 → N `product_allergens.allergen_id`; vaiko nuoroda 1; DELETE RESTRICT; UPDATE RESTRICT

## `product_modifier_groups`

PK: `product_id, group_id`. Audito metu įrašų: 50.

| Laukas | Tipas | NULL | Raktas / papildomai | Numatytoji reikšmė |
|---|---|---|---|---|
| `product_id` | `int(11)` | NO | PRI; FK | `—` |
| `group_id` | `int(11)` | NO | PRI; FK | `—` |

Indeksai: `group_id(group_id)`; `PRIMARY(product_id, group_id)` UNIQUE.

- `products.id` 1 → N `product_modifier_groups.product_id`; vaiko nuoroda 1; DELETE RESTRICT; UPDATE RESTRICT
- `modifier_groups.id` 1 → N `product_modifier_groups.group_id`; vaiko nuoroda 1; DELETE RESTRICT; UPDATE RESTRICT

## `product_variants`

PK: `id`. Audito metu įrašų: 22.

| Laukas | Tipas | NULL | Raktas / papildomai | Numatytoji reikšmė |
|---|---|---|---|---|
| `id` | `int(11)` | NO | PRI; auto_increment | `—` |
| `product_id` | `int(11)` | NO | MUL; FK | `—` |
| `name` | `varchar(150)` | NO |  | `—` |
| `price` | `decimal(10,2)` | NO |  | `—` |
| `is_active` | `tinyint(4)` | NO |  | `1` |
| `availability` | `enum('AVAILABLE','SOLD_OUT')` | NO |  | `'AVAILABLE'` |
| `sort_order` | `int(11)` | NO |  | `0` |

Indeksai: `PRIMARY(id)` UNIQUE; `product_id(product_id, name)` UNIQUE.

- `products.id` 1 → N `product_variants.product_id`; vaiko nuoroda 1; DELETE RESTRICT; UPDATE RESTRICT

## `schema_migrations`

PK: `version`. Audito metu įrašų: 9.

| Laukas | Tipas | NULL | Raktas / papildomai | Numatytoji reikšmė |
|---|---|---|---|---|
| `version` | `varchar(150)` | NO | PRI | `—` |
| `checksum` | `char(64)` | NO |  | `—` |
| `applied_at` | `timestamp` | NO |  | `current_timestamp()` |

Indeksai: `PRIMARY(version)` UNIQUE.

Deklaruotų FK nėra.


## `settings`

PK: `setting_key`. Audito metu įrašų: 19.

| Laukas | Tipas | NULL | Raktas / papildomai | Numatytoji reikšmė |
|---|---|---|---|---|
| `setting_key` | `varchar(100)` | NO | PRI | `—` |
| `setting_value` | `text` | NO |  | `—` |

Indeksai: `PRIMARY(setting_key)` UNIQUE.

Deklaruotų FK nėra.


## `staff_users`

PK: `id`. Audito metu įrašų: 1.

| Laukas | Tipas | NULL | Raktas / papildomai | Numatytoji reikšmė |
|---|---|---|---|---|
| `id` | `int(11)` | NO | PRI; auto_increment | `—` |
| `username` | `varchar(100)` | NO | UNI | `—` |
| `password_hash` | `varchar(255)` | NO |  | `—` |
| `role` | `enum('ADMIN','STAFF')` | NO |  | `'STAFF'` |
| `is_active` | `tinyint(4)` | NO |  | `1` |
| `session_version` | `int(11)` | NO |  | `1` |
| `created_at` | `timestamp` | NO |  | `current_timestamp()` |
| `updated_at` | `timestamp` | NO | on update current_timestamp() | `current_timestamp()` |

Indeksai: `PRIMARY(id)` UNIQUE; `username(username)` UNIQUE.

Deklaruotų FK nėra.


## `variant_allergens`

PK: `variant_id, allergen_id`. Audito metu įrašų: 0.

| Laukas | Tipas | NULL | Raktas / papildomai | Numatytoji reikšmė |
|---|---|---|---|---|
| `variant_id` | `int(11)` | NO | PRI; FK | `—` |
| `allergen_id` | `int(11)` | NO | PRI; FK | `—` |

Indeksai: `allergen_id(allergen_id)`; `PRIMARY(variant_id, allergen_id)` UNIQUE.

- `product_variants.id` 1 → N `variant_allergens.variant_id`; vaiko nuoroda 1; DELETE RESTRICT; UPDATE RESTRICT
- `allergens.id` 1 → N `variant_allergens.allergen_id`; vaiko nuoroda 1; DELETE RESTRICT; UPDATE RESTRICT

## Visų deklaruotų ryšių sąrašas

Iš viso 16 FK (kiekvienas 1:N):

- `modifier_groups.id` 1 → N `modifier_options.group_id`; vaiko nuoroda 1; DELETE RESTRICT; UPDATE RESTRICT
- `modifier_options.id` 1 → N `modifier_option_allergens.option_id`; vaiko nuoroda 1; DELETE RESTRICT; UPDATE RESTRICT
- `allergens.id` 1 → N `modifier_option_allergens.allergen_id`; vaiko nuoroda 1; DELETE RESTRICT; UPDATE RESTRICT
- `orders.id` 1 → N `order_items.order_id`; vaiko nuoroda 1; DELETE RESTRICT; UPDATE RESTRICT
- `products.id` 1 → N `order_items.product_id`; vaiko nuoroda 0..1; DELETE SET NULL; UPDATE RESTRICT
- `order_items.id` 1 → N `order_item_options.order_item_id`; vaiko nuoroda 1; DELETE RESTRICT; UPDATE RESTRICT
- `orders.id` 1 → N `order_status_history.order_id`; vaiko nuoroda 1; DELETE RESTRICT; UPDATE RESTRICT
- `staff_users.id` 1 → N `order_status_history.staff_user_id`; vaiko nuoroda 0..1; DELETE SET NULL; UPDATE RESTRICT
- `categories.id` 1 → N `products.category_id`; vaiko nuoroda 1; DELETE RESTRICT; UPDATE RESTRICT
- `products.id` 1 → N `product_allergens.product_id`; vaiko nuoroda 1; DELETE RESTRICT; UPDATE RESTRICT
- `allergens.id` 1 → N `product_allergens.allergen_id`; vaiko nuoroda 1; DELETE RESTRICT; UPDATE RESTRICT
- `products.id` 1 → N `product_modifier_groups.product_id`; vaiko nuoroda 1; DELETE RESTRICT; UPDATE RESTRICT
- `modifier_groups.id` 1 → N `product_modifier_groups.group_id`; vaiko nuoroda 1; DELETE RESTRICT; UPDATE RESTRICT
- `products.id` 1 → N `product_variants.product_id`; vaiko nuoroda 1; DELETE RESTRICT; UPDATE RESTRICT
- `product_variants.id` 1 → N `variant_allergens.variant_id`; vaiko nuoroda 1; DELETE RESTRICT; UPDATE RESTRICT
- `allergens.id` 1 → N `variant_allergens.allergen_id`; vaiko nuoroda 1; DELETE RESTRICT; UPDATE RESTRICT

## N:M ryšiai

- `products` ↔ `modifier_groups` per `product_modifier_groups(product_id, group_id)`.
- `products` ↔ `allergens` per `product_allergens(product_id, allergen_id)`.
- `product_variants` ↔ `allergens` per `variant_allergens(variant_id, allergen_id)`.
- `modifier_options` ↔ `allergens` per `modifier_option_allergens(option_id, allergen_id)`.

Visų keturių ryšių lentelių sudėtinis PK neleidžia pakartoti tos pačios poros.

## Svarbūs ryšiai, kurių DB NĖRA

- `admins` yra palikta ankstesnė lentelė; dabartinis prisijungimas naudoja `staff_users`. Tarp jų nėra FK. Migracija 002 tik nukopijavo paskyras.
- Klientų / registruotų pirkėjų lentelės nėra. Vardas ir telefonas saugomi `orders`.
- `order_items` neturi `variant_id`: laikomas istorinis `variant_name`. `order_item_options` neturi `option_id`: laikomi grupės / pasirinkimo pavadinimai ir kainos.
- `orders` neturi FK į `pickup_slots`; rezervavimas siejamas laiku programos logikoje. Negalima piešti deklaruoto DB ryšio.
- Nėra atskiros payments, push_subscriptions, customers ar audit_log lentelės. `payment_status` yra `orders` laukas.
- `settings`, `opening_hours`, `opening_exceptions`, `schema_migrations`, `pickup_slots`, `admins` neturi deklaruotų FK.

## ER diagrama

```mermaid
erDiagram
    admins {
        int id PK
        varchar username
        varchar password
    }
    allergens {
        int id PK
        varchar name
    }
    categories {
        int id PK
        varchar name
        int sort_order
    }
    modifier_groups {
        int id PK
        varchar name
        enum selection_type
        int min_selected
        int max_selected
        tinyint is_active
    }
    modifier_options {
        int id PK
        int group_id FK
        varchar name
        decimal price_delta
        tinyint is_active
        enum availability
    }
    modifier_groups ||--o{ modifier_options : group_id
    modifier_option_allergens {
        int option_id PK,FK
        int allergen_id PK,FK
    }
    modifier_options ||--o{ modifier_option_allergens : option_id
    allergens ||--o{ modifier_option_allergens : allergen_id
    opening_exceptions {
        date day PK
        time opens
        time closes
        tinyint is_closed
        varchar note
    }
    opening_hours {
        tinyint weekday PK
        time opens
        time closes
        tinyint is_closed
    }
    orders {
        int id PK
        varchar customer_name
        varchar customer_phone
        datetime pickup_time
        varchar payment_method
        varchar status
        decimal total_price
        timestamp created_at
        varchar public_number
        enum payment_status
        varchar customer_note
        varchar pickup_type
        datetime requested_pickup_at
        datetime accepted_at
        int estimated_prep_minutes
        datetime estimated_ready_at
        datetime ready_at
        datetime completed_at
        char tracking_token_hash
        char idempotency_key
        int version
        timestamp updated_at
        datetime anonymized_at
    }
    order_items {
        int id PK
        int order_id FK
        int product_id FK
        varchar product_name
        int quantity
        decimal price
        text options
        varchar variant_name
        decimal base_unit_price
        decimal unit_price
        decimal line_total
    }
    orders ||--o{ order_items : order_id
    products |o--o{ order_items : product_id
    order_item_options {
        int id PK
        int order_item_id FK
        varchar group_name
        varchar option_name
        int quantity
        decimal unit_price_delta
    }
    order_items ||--o{ order_item_options : order_item_id
    order_status_history {
        int id PK
        int order_id FK
        varchar from_status
        varchar to_status
        int staff_user_id FK
        varchar reason
        timestamp created_at
    }
    orders ||--o{ order_status_history : order_id
    staff_users |o--o{ order_status_history : staff_user_id
    pickup_slots {
        int id PK
        datetime starts_at
        int reserved
    }
    products {
        int id PK
        int category_id FK
        varchar name
        text description
        decimal price
        varchar image
        tinyint is_active
        timestamp created_at
        varchar menu_key
        enum availability
    }
    categories ||--o{ products : category_id
    product_allergens {
        int product_id PK,FK
        int allergen_id PK,FK
    }
    products ||--o{ product_allergens : product_id
    allergens ||--o{ product_allergens : allergen_id
    product_modifier_groups {
        int product_id PK,FK
        int group_id PK,FK
    }
    products ||--o{ product_modifier_groups : product_id
    modifier_groups ||--o{ product_modifier_groups : group_id
    product_variants {
        int id PK
        int product_id FK
        varchar name
        decimal price
        tinyint is_active
        enum availability
        int sort_order
    }
    products ||--o{ product_variants : product_id
    schema_migrations {
        varchar version PK
        char checksum
        timestamp applied_at
    }
    settings {
        varchar setting_key PK
        text setting_value
    }
    staff_users {
        int id PK
        varchar username
        varchar password_hash
        enum role
        tinyint is_active
        int session_version
        timestamp created_at
        timestamp updated_at
    }
    variant_allergens {
        int variant_id PK,FK
        int allergen_id PK,FK
    }
    product_variants ||--o{ variant_allergens : variant_id
    allergens ||--o{ variant_allergens : allergen_id
```
