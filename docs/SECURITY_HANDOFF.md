# Balsių Kebabai – pakeitimai ir pasirengimas viešinimui

## Saugumas ir duomenys

- Darbuotojo atsijungimas panaikina serverio sesiją ir seną slapuką. Krepšelis bei kalbos pasirinkimas prireikus perkeliami į naują anoniminę sesiją.
- Naujo užsakymo PENDING įvykis įrašomas toje pačioje transakcijoje kaip užsakymas ir jo eilutės. Senų užsakymų būsenų istorija neatkuriama spėjant.
- Nebeprašoma vardo. Ankstesni vardai išliko, naujų užsakymų istoriniame vardo stulpelyje įrašoma tuščia eilutė. Telefono numerio įsiminimas įrenginyje pasirenkamas. Po 30 dienų naršyklė išsaugotą telefoną atmeta kitą kartą atidarius užsakymo formą. Tai netaikoma užsakymų duomenų bazei.
- Alergenus tikrina administratorius per „Meniu produktai“ → „Alergenai“. Išsaugokite priskyrimus, peržiūrėkite visus dydžius, priedus ir mišinius, patikrinkite tiekėjų sudėties dokumentus. Tik tada patvirtinkite. Senoji bendra žyma nepatvirtina produkto. Pasikeitus peržiūrėtų duomenų kontrolinei sumai, rodoma nepatikrinta būsena.
- Demonstraciniai slaptažodžiai bei sekimo nuorodos pakeisti tik testinėje bazėje. Susijusius naršyklės testus paleiskite po vieną. Naujai sugeneruota prieiga panaikina ankstesnę.

## Prieš viešinimą

1. Nustatykite APP_ENV=production tik priegloboje. Įdiekite TLS sertifikatą, pasirinktam domenui sukonfigūruokite HTTP peradresavimą ir patikrinkite Secure, HttpOnly bei SameSite slapukus. Jei TLS užbaigiamas tarpiniame serveryje, PHP HTTPS požymį turi nustatyti patikimas serveris.
2. Patikrinkite, kad serveris taiko .htaccess arba lygiavertes taisykles. Neviešinkite config, database, tests, storage, includes, bin, var, docs, .git, kopijų ar žurnalų. Produkcijos PHP konfigūracijoje išjunkite display_errors, įjunkite log_errors, saugokite žurnalus už svetainės katalogo ir neregistruokite sekimo žetonų.
3. Naudokite atskirą DB paskyrą su tik programai reikalingais SELECT, INSERT, UPDATE ir DELETE leidimais programos bazėje. Migracijoms bei kopijoms naudokite atskiras paskyras. Slaptažodžius perduokite saugiais aplinkos kintamaisiais. Patikrinkite faktinius leidimus priegloboje.
4. Įjunkite PHP fileinfo ir nustatykite įkėlimo ribas 5 MB nuotraukai bei formos duomenims. Nuotraukų kataloge neleiskite vykdyti scenarijų. JPG, PNG ir WebP failai saugomi originalūs, todėl prieš įkeliant pašalinkite privačius metaduomenis.
5. Suderinkite užsakymų saugojimo politiką. retention_days pats duomenų neperkelia ir netrina. Atskirai nustatykite telefonų, senų vardų, kliento ir darbuotojų pastabų, būsenų istorijos, sekimo žetonų, naršyklės bei serverio žurnalų ir kopijų terminus. Patvirtinus politiką įdiekite ir išbandykite periodinį nuasmeninimą. Neatimkite prieigos prie aktyvių užsakymų.
6. Suplanuokite šifruotas DB bei nuotraukų kopijas už viešo katalogo ribų. Išbandykite atkūrimą izoliuotoje bazėje. Patikrinkite, ar senų demonstracinių paslapčių nėra ankstesniuose archyvuose ar versijų istorijoje.

## Pakeisti failai

- Paskyros, gamybinė aplinka ir demonstraciniai duomenys – `.htaccess`, `admin/logout.php`, `includes/bootstrap.php`, `includes/config.php`, `database/demo-seed.php`, `database/BACKUP.md`, `docs/DEMO_GUIDE.md`. Pašalintas `storage/demo-access.json`.
- Užsakymai ir atvaizdavimas – `checkout.php`, `includes/functions.php`, `includes/order-cards.php`, `admin/order.php`, `includes/footer.php`, `js/main.js`.
- Produktai ir alergenai – `database/migrations/022_allergen_review.php`, `admin/products.php`, `admin/relations.php`, `admin/settings.php`, `includes/catalog.php`, `includes/product-allergens.php`, `includes/translations.php`, `includes/admin-product-form.php`, `includes/product-photo.php`.
- Testai kataloge `tests/` – `demo-access.php`, `demo-access.mjs`, `security-regression.mjs`, `admin-layout.mjs`, `browser-audit.mjs`, `menu-browser.mjs`, `public-sync.mjs`, `admin.php`, `checkout.php`, `checkout-browser.php`, `checkout-browser.mjs`, `lifecycle.php`, `menu-admin.php`, `migrations.php`.

