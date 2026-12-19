# Puslapiai ir būsenos ekranvaizdžiams

Naudoti tik `http://127.0.0.1:8091/` ir DEMO duomenis. Viešai nerodyti `storage/demo-access.json`, slaptažodžių, tikrų klientų ar sekimo token URL. Naršyklės auditas išsaugojo PNG aplanke `storage/audit-browser`; vardas `<label>-<plotis>.png`. Plotis: 320, 375, 390, 430, 768, 1024, 1440. Universiteto darbui tinka 390 ir 1440 px poros; ilgam meniu geriau parodyti pasirinktą kategoriją.

## Automatiškai paruošti 25 puslapiai / būsenos

| Label / failo pradžia | URL / būsena | Ką rodyti |
|---|---|---|
| home | `/` arba `/index.php` | Pagrindinis puslapis, kontaktų / darbo laiko TODO |
| menu | `/menu.php` | Kategorijos, dydžiai, priedai, nepatvirtintų alergenų pranešimas, DEMO SOLD_OUT |
| cart-empty | `/cart.php` tuščias | Tuščio krepšelio būsena |
| cart-filled | `/cart.php` su DEMO | Dydis, priedas, kiekis, sumos, lentelės slinkimas mažame ekrane |
| checkout-empty | `/checkout.php` tuščias | Negalima pateikti tuščio užsakymo |
| checkout-filled | `/checkout.php` su DEMO | Forma, pasirinkimų santrauka, sustabdyto priėmimo būsena |
| tracking-pending | `/order-success.php?token=<DEMO PENDING token>` | Laukiama darbuotojo patvirtinimo |
| tracking-ready | `/order-success.php?token=<DEMO READY token>` | Paruošta atsiimti ir prognozė |
| tracking-not-found | `/order-success.php?token=bad` | HTTP 404, užsakymas nerastas |
| login | `/admin/login.php` | Tuščia prisijungimo forma |
| admin-index | `/admin/index.php` | Prisijungusio darbuotojo / ADMIN pradžia |
| admin-orders | `/admin/orders.php` | Visos keturios grupės ir 8 DEMO būsenos, ryšio būsena / garso mygtukas |
| admin-availability | `/admin/availability.php` | Produktų, variantų ir priedų prieinamumas |
| admin-online | `/admin/online.php` | Pauzė / atnaujinimas |
| admin-products | `/admin/products.php` | Produktų sąrašas ir aktyvumas |
| admin-product-add | `/admin/product-add.php` | Naujo produkto forma |
| admin-product-edit | `/admin/product-edit.php?id=<DEMO produkto ID>` | Esamo produkto forma |
| admin-categories | `/admin/categories.php` | Kategorijos ir jų forma |
| admin-catalog | `/admin/catalog.php` | Dydžių variantai |
| admin-relations | `/admin/relations.php` | N:M pasirinkimų ir alergenų ryšiai |
| admin-settings | `/admin/settings.php` | Tikri tušti TODO laukai ir pickup nustatymai |
| admin-hours | `/admin/hours.php` | Nepatvirtinta savaitė ir išimčių forma |
| admin-staff | `/admin/staff.php` | ADMIN / STAFF rolės ir paskyrų forma |
| admin-order | `/admin/order.php?id=<DEMO PENDING ID>` | Užsakymo detalė, dydis, priėmimas su prognoze |
| admin-order-completed | `/admin/order.php?id=<DEMO COMPLETED ID>` | Terminalinė būsena, išjungtas keitimas, istorija |

Papildomai yra `offline-1440.png`: GET offline puslapis be formos. Iš viso 175 pagrindiniai PNG + offline vaizdas.

## Papildomi ekranvaizdžiai, jei reikia visų formų ir klaidų

- `/admin/catalog.php?kind=modifier_groups`: pasirinkimų grupės.
- `/admin/catalog.php?kind=modifier_options`: priedai / padažai.
- `/admin/catalog.php?kind=allergens`: tuščia nepatvirtintų alergenų administravimo forma; neišgalvoti reikšmių.
- `/admin/categories.php?id=<ID>`, `/admin/catalog.php?kind=product_variants&id=<ID>`, `/admin/staff.php?id=<DEMO STAFF ID>`: redagavimo būsenos.
- `/admin/logout.php`: atsijungimo patvirtinimo forma; faktinis atsijungimas yra POST su CSRF.
- `/admin/order.php?id=bad`, `/admin/product-edit.php?id=bad`: įrašo 404.
- Prisijungimas su klaidingais DEMO duomenimis; checkout serverio validavimo klaida; STAFF bandymas atidaryti ADMIN puslapį (403).
- Gyvas checkout tik laikinai įjungus testinį DEMO priėmimą pagal `DEMO_GUIDE.md`.
- Gyvo užsakymo ACCEPTED ir PREPARING sekimo vaizdai, READY ir COMPLETED; nevaizduoti PAID kaip realizuotos funkcijos.
- Klaviatūros skip-link fokusas; didinimas / screen reader paliekami rankinei patikrai.

`api/tracking.php` ir `api/orders.php` yra duomenų endpoint, ne įprasti UI puslapiai. Manifest ir service-worker taip pat nėra ekranvaizdžių puslapiai. Vidiniai `includes`, `database`, `tests`, `config`, `storage`, `var` neturi būti viešai pasiekiami.
