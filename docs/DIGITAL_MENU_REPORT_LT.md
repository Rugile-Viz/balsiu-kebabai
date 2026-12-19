# „Balsių kebabai“ skaitmeninio meniu ir užsakymų patikra

2026-12-17 · Vietinė PHP ir MariaDB aplinka

## Rezultatas

Pagrindinėje bazėje liko 26 vieši produktai, `online_enabled=0`, `hours_confirmed=0`, tuščias `paused_until` ir 0 alergenų. Pagrindinės bazės įrašų nekeičiau. Migracijų neprireikė.

## Kas buvo rasta ir pakeista

| Sritis | Ankstesnis veikimas | Dabartinis veikimas |
|---|---|---|
| Užsakymų išjungimas | Užblokuodavo ir pradėtų užsakymų būsenas. Sąrašas bei API teberodė paskutinius 100 įrašų. | Nauji klientų veiksmai blokuojami. Darbuotojai gali užbaigti PENDING, ACCEPTED, PREPARING ir READY užsakymus. Aktyvių įrašų neriboja istorijos limitas. |
| Darbuotojo ekranas | Išlikdavo garsas ir automatinis naujinimas. | Išjungus modulį dingsta pauzė ir perspėjimai, tiesioginio naujinimo API grąžina 403. Darbuotojas mato tik likusius aktyvius užsakymus. ADMIN papildomai mato 100 naujausių baigtų įrašų. Ankstesnė istorija saugoma bazėje. |
| Mokėjimas | COMPLETED galėjo likti UNPAID. | READY užsakyme pasirinkus COMPLETED būtina pažymėti gautos sumos patvirtinimą. Serveris vienoje transakcijoje įrašo PAID, užbaigimo laiką, būseną ir darbuotojo istorijos įrašą. NO_SHOW patvirtinimo nereikia. Senų mokėjimų nekeičiau. |
| Kliento režimas | Meniu tikrino tik globalų jungiklį. | Bendras sprendimas atskiria išjungimą, pauzę, nepatvirtintą grafiką, nedarbo laiką, užimtus intervalus ir galimybę užsisakyti. |
| Krepšelis | Sesijos pradžioje perskaičiuodavo net išjungus modulį. | Kol užsakymų priimti negalima, krepšelio turinys lieka sesijoje. Vėl atvėrus tikrinamos kainos, variantai ir priedai. Netinkamos eilutės pašalinamos su pranešimu. Pateikimo metu serveris pakartotinai tikrina kainą ir rezervuoja atsiėmimą. |
| Kaina | Kortelė ir detalės skaičiavo atskirai, įtraukdavo išparduotą variantą. | Bendra funkcija parenka prieinamą dydį ir pigiausią reikiamą prieinamų priedų kiekį. Jei nėra galimo derinio, pateikiama informacija apie neprieinamumą. |
| Produkto langas | Apatinis uždarymo mygtukas nereagavo. Alergenų pateikimas dubliavosi. | Abu uždarymo mygtukai veikia. Vienas šablonas atskiria pagrindinius alergenus nuo dydžio ir priedų alergenų. Nežinomi duomenys aiškiai pažymėti. |
| LT ir EN | Angliškame meniu ir tiesioginiuose krepšelio puslapiuose likdavo lietuviškų pranešimų. | Režimų, krepšelio, peržiūros ir užsakymo būsenų tekstai naudoja vertimų sistemą. Viešame kataloge nerasta trūkstamų EN pavadinimų. |
| PWA | Pranešimas be ryšio kalbėjo tik apie užsakymus. | Abiem kalbomis paaiškinama, kad aktualiam meniu reikia ryšio. Suderinti programėlės pavadinimas ir spalvos. Statinių išteklių talpykla v5. Dinaminiai atsakymai nesaugomi. |

## Naudojimas

1. ADMIN skiltyje „Alergenai“ sukuria patikrintus LT ir EN pavadinimus. Skiltyje „Priskyrimai“ susieja produktą, variantą arba priedą su alergenu. STAFF gali keisti prieinamumą. Katalogo ir alergenų redagavimas skirtas ADMIN.
2. Prieš aktyvavimą patikrinkite darbo grafiką, išimtis, atsiėmimo taisykles ir meniu. Viešas kontaktų grafikas yra atskirame `includes/business-contact.php`, todėl jį reikia suderinti su užsakymų grafiku. Darbo laiką patvirtinkite nustatymuose.
3. ADMIN nustatymuose pradeda aktyvavimą, perskaito įspėjimą, pažymi visus keturis punktus ir įrašo „ĮJUNGTI“. Išsaugotas esamas kelių žingsnių procesas.
4. Įjungus modulį STAFF ir ADMIN gali pristabdyti užsakymus 15, 30, 60 minučių arba iki rankinio atnaujinimo. Išjungus funkciją pauzė panaikinama. Kliento puslapis būseną perskaičiuoja kitos užklausos metu. Jau atvertos kortelės savaime neatsinaujina.
5. Pasirinkta taisyklė leidžia pradėti užsakymą tik darbo metu, kai įmanomas bent vienas esamo modelio atsiėmimo laikas. Atsiskaitymas vyksta atsiimant. Kliento turima sekimo nuoroda veikia ir po išjungimo.

## Pakeisti ir nauji failai

- Vieša dalis – `index.php`, `menu.php`, `cart.php`, `checkout.php`, `css/ordering.css`, `js/main.js`, `js/menu.js`.
- Kataloge `includes/` – `bootstrap.php`, `catalog.php`, `footer.php`, `header.php`, `order-cards.php`, `orders.php`, `pickup.php`, `product-allergens.php`, `product-card.php`, `product-dialog.php`, `translations.php`.
- Valdymas – `admin/index.php`, `admin/online.php`, `admin/order.php`, `admin/orders.php`, `admin/settings.php`, `api/orders.php`.
- PWA – `manifest.webmanifest`, `service-worker.js`, `offline.html`.
- Kataloge `tests/` – `admin.php`, `bootstrap.php`, `cart.php`, `checkout-browser.php`, `checkout.php`, `lifecycle.php`, `menu-admin.php`, `menu-browser.php`, `menu-browser.mjs`, `menu-only.mjs`, `menu-redesign.php`, `ordering-modes.php`, `pickup.php`, `roles.php`.

## Patikros ir ribos

PHP sintaksė patikrinta 89 failuose, taip pat patikrinta JS sintaksė. Izoliuotoje `balsiu_kebabai_test` bazėje praėjo šie rinkiniai.

- `ordering-modes.php --browser` su `menu-only.mjs` patikrino LT ir EN, alergenų žymas su laikinais duomenimis, išparduotą pigiausią dydį, 403 atsakymus, pauzę, nedarbo laiką, 320, 390 ir 768 px pločius bei veikimą be ryšio.
- `menu-browser.php`, `checkout-browser.php` patikrino užsakymo konfigūraciją, krepšelio redagavimą, kalbos keitimą, kainas, užsakymo sekimą, pranešimų registravimą, ADMIN peržiūrą ir statinę talpyklą. Užsakymo režimo meniu patikrintas 320, 375, 768 ir 1440 px pločiais.
- `admin.php`, `roles.php`, `staff-accounts.php`, `menu-admin.php` patikrino teises, aktyvavimą, laikiną pauzę, grafiką, prieinamumą, katalogą ir alergenų ryšius.
- `menu-redesign.php`, `cart.php`, `configurations.php`, `checkout.php`, `pickup.php`, `lifecycle.php`, `pages.php`, `security.php` patikrino kainas, krepšelio atkūrimą, užsakymo pateikimą, sekimą po išjungimo, mokėjimo patvirtinimą, būsenas, viešas nuorodas ir prieigos apribojimus.

Tikri alergenai nežinomi. Negalima laikyti tuščio sąrašo patvirtinimu, kad alergeno nėra. Fizinio telefono diegimas, realaus įrenginio pranešimų pristatymas ir viešos HTTPS aplinkos veikimas netikrinti. Bandymai atlikti vietinėje naršyklėje. Senų užsakymų mokėjimus galima tikslinti tik pagal faktinius atsiskaitymo duomenis.

