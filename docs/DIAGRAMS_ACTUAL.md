# Realizuotos sistemos diagramos – 2026-10-19

Šaltiniai: dabartiniai PHP/JS failai, HTTP auditai ir `DB_SCHEMA_ACTUAL.json`. ER duomenys atskirai `DB_SCHEMA_ACTUAL.md` ir `ER_ACTUAL.mmd`. Čia nėra suplanuotų, bet neįgyvendintų klasių ar paslaugų.

## Use Case informacija

| Aktorius | Realizuoti veiksmai | Įėjimo puslapiai / moduliai |
|---|---|---|
| Svečias / klientas | Peržiūrėti meniu, pasirinkti dydį / priedus, valdyti sesijos krepšelį, pateikti užsakymą atsiimti, stebėti užsakymą su slapta nuoroda | index, menu, cart, checkout, order-success, api/tracking |
| STAFF | Prisijungti / atsijungti, peržiūrėti užsakymus, priimti su prognoze, keisti leidžiamas būsenas, peržiūrėti istoriją, keisti prieinamumą, pristabdyti užsakymus | admin/login, logout, index, orders, order, availability, online, api/orders |
| ADMIN | Visi STAFF veiksmai ir produktų / kategorijų / variantų / priedų / alergenų ryšių administravimas, nustatymai, darbo laikas / išimtys, darbuotojų paskyros | admin/products, product-add, product-edit, categories, catalog, relations, settings, hours, staff |

Užsakymo pateikimas apima CSRF, konfigūracijos ir kainų tikrinimą, online / darbo laiko / pickup talpos tikrinimą, snapshot, idempotency ir sekimo rakto generavimą. Užsakymo priėmimas apima privalomą 1–240 min. prognozę ir istorijos įrašą. Būsenų keitimas apima autentifikaciją, version patikrą, užraktą ir transakciją.

Nėra klientų registracijos, pristatymo kurjeriu, kortelių apmokėjimo, apmokėjimo atsiimant patvirtinimo, veikiančio serverinio Web Push siuntimo ar automatizuoto asmens duomenų ištrynimo. Fizinis atsiskaitymas už sistemos ribų nėra realizuotas Use Case sistemos viduje.

```mermaid
flowchart LR
    Customer[Klientas] --> Menu([Peržiūrėti ir komplektuoti meniu])
    Customer --> Cart([Valdyti krepšelį])
    Customer --> Checkout([Pateikti užsakymą])
    Customer --> Track([Stebėti užsakymą])
    Checkout -. apima .-> Validate([Tikrinimas ir pickup rezervavimas])
    Checkout -. apima .-> Snapshot([Išsaugoti kainų ir pasirinkimų kopiją])
    Staff[STAFF] --> Login([Prisijungti])
    Staff --> Dashboard([Peržiūrėti užsakymus])
    Staff --> Approve([Priimti su gaminimo prognoze])
    Staff --> Status([Keisti leidžiamas būsenas])
    Staff --> Availability([Valdyti prieinamumą])
    Staff --> Pause([Pristabdyti užsakymus])
    Admin[ADMIN] --> Staff
    Admin --> Catalog([Tvarkyti katalogą ir ryšius])
    Admin --> Settings([Tvarkyti nustatymus ir darbo laiką])
    Admin --> Accounts([Tvarkyti darbuotojus])
```

## Class diagramos informacija

Programoje nėra deklaruotų domeno PHP klasių. Tai procedūrinis PHP su funkcijomis, PDO ir asociatyviais masyvais. Toliau pateikta modulių / priklausomybių diagrama naudojant UML class žymėjimą su `<<module>>`; tai nėra neegzistuojančių OOP klasių aprašas. Jei universiteto darbe reikia domeno Class diagramos, lentelių modelį galima naudoti kaip konceptualų modelį, aiškiai taip ir pažymėjus.

```mermaid
classDiagram
    class Config {
        <<module>>
        appConfig(key, default)
        databaseConfig()
    }
    class Database {
        <<module>>
        getDb() PDO
    }
    class Functions {
        <<module>>
        dbStatement(sql, parameters)
        addProductToCart(cart, productId, quantity, variantId, options)
        refreshCart(cart)
        checkoutData(post)
        saveOrder(cart, customer, expectedSignature)
        adminLoggedIn()
        requireRole(role)
        adminCheckToken()
    }
    class Catalog {
        <<module>>
        productConfiguration(productId)
        configuredItem(productId, variantId, selected, quantity, lock)
        itemAllergens(productId, variantId, options)
    }
    class Pickup {
        <<module>>
        setting(key, default)
        orderingEnabled(lock)
        pickupHours(day)
        validatePickup(time)
        reservePickup(value)
    }
    class Orders {
        <<module>>
        orderStatusLabel(status)
        allowedOrderTransitions(status)
        changeOrderStatus(id, version, next, reason, prep)
    }
    class Bootstrap {
        <<module>>
        session_and_response_initialization
    }
    class BrowserJS {
        <<module>>
        tracking_poll_9s
        dashboard_poll_7s
        optional_audio
        service_worker_registration
    }
    Config <.. Database
    Database <.. Functions
    Catalog <.. Functions
    Pickup <.. Functions
    Orders <.. Functions
    Functions <.. Bootstrap
    Functions <.. Catalog : dbStatement
    Functions <.. Pickup : dbStatement
    Functions <.. Orders : auth_and_dbStatement
    Bootstrap <.. BrowserJS : renders_pages
```

Failai: `includes/config.php`, `db.php`, `functions.php`, `catalog.php`, `pickup.php`, `orders.php`, `bootstrap.php`, `admin-bootstrap.php`, `js/main.js`. Yra ciklinių funkcijų priklausomybių; PHP require_once ir funkcijų apibrėžimai jas leidžia. PDO yra naudojama bibliotekos klasė, ne projekto domeno klasė.

## Deployment informacija

Faktinė audito aplinka: Windows, XAMPP Apache HTTP, PHP 8.2.12, MariaDB 10.4.32, projektas `C:/xampp/htdocs/balsiu-kebabai`. Pagrindinė DB `balsiu_kebabai`. Audito serveris PHP CLI `127.0.0.1:8091`, atskira DB `balsiu_kebabai_test`. Produkcinis hostingas / TLS diegimas nepatvirtintas.

```mermaid
flowchart TB
    subgraph Client[Kliento įrenginys]
        Browser[Naršyklė arba įdiegta PWA]
        SW[Service worker]
        Cache[Cache Storage: tik 6 statiniai failai]
        Browser --> SW
        SW --> Cache
    end
    subgraph Windows[Vietinis Windows / XAMPP]
        Apache[Apache: localhost/balsiu-kebabai]
        PHP[PHP puslapiai ir API / PDO]
        Config[Privati config/local.php arba env]
        Session[Serverio sesijos / var prisijungimų ribojimas]
        MariaDB[(MariaDB: balsiu_kebabai)]
        Apache --> PHP
        PHP --> Config
        PHP --> Session
        PHP --> MariaDB
        subgraph Test[Testavimo aplinka]
            TestServer[PHP CLI 127.0.0.1:8091 + tests/router.php]
            TestDB[(balsiu_kebabai_test)]
            TestSessions[storage/test-sessions]
            TestServer --> TestDB
            TestServer --> TestSessions
        end
    end
    Browser -->|HTTP vietinėje aplinkoje| Apache
    Browser -. tik auditas .-> TestServer
```

Saugomi privatūs failai: `config`, `includes`, `database`, `tests`, `storage`, `var` turi `Require all denied`. Ši apsauga patikrinta ir Apache, ne vien testiniame router. Serverio backup ZIP/SQL ir DEMO prieigos duomenys laikomi `storage`; jų negalima viešai publikuoti. Statinis SW nekaupia PHP, admin, API ar POST; nėra Background Sync / offline užsakymų eilės. Push event handler yra SW faile, tačiau nėra backend prenumeratų / siuntimo realizacijos.

## Būsenų diagrama

```mermaid
stateDiagram-v2
    [*] --> PENDING: checkout
    PENDING --> ACCEPTED: STAFF + 1..240 min.
    PENDING --> REJECTED
    PENDING --> CANCELLED
    ACCEPTED --> PREPARING
    ACCEPTED --> CANCELLED
    PREPARING --> READY
    PREPARING --> CANCELLED
    READY --> COMPLETED
    READY --> NO_SHOW
```

`ACCEPTED` / `PREPARING` prognozės pakeitimas toje pačioje būsenoje leidžiamas serverio funkcijoje, tačiau dabartinė forma tokio pasirinkimo nepateikia. Terminalinės būsenos nekeičiamos. `COMPLETED` nenustato `payment_status=PAID`.
