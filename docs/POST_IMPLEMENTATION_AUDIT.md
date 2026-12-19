# Post-implementation auditas – 2026-10-19

## Išvada

Sistema yra funkcionuojantis procedūrinio PHP karkasas su DB, kliento užsakymu ir darbuotojų valdymu. Ji **dar nėra paruošta realiam paleidimui**. Patikrintas tikras HTTP kelias nuo komplektuoto kliento užsakymo iki COMPLETED, tačiau reikalaujamas mokėjimo atsiimant patvirtinimas neegzistuoja: COMPLETED lieka UNPAID. Tai atvirai pažymėtas nesėkmingas pilno apmokėto ciklo testas, o ne PASS.

Auditas remiasi dabartiniais failais ir veikiančios DB metaduomenimis. Naujos verslo funkcijos ir DB migracijos nepridėtos. Pagrindinės DB duomenys nepakeisti. UI pataisymai yra lokalūs; dizainas neperprojektuotas.

## Checkpoint ir aplinka

- Privatus checkpoint: `storage/checkpoints/20261019-204157/source.zip`, `database.sql`, `SHA256.json`.
- SHA-256 source ZIP: `6BDA5AAF89D2647CA25A63C7CFE52FB22F7A0E452F7F7FD0043A3EB8BF3F7A20`.
- SHA-256 DB SQL: `2A2247C4A6555800662756E23448CADFC6469585DC33EB2816277C522A2C2310`.
- ZIP apima pradinį kodą / konfigūraciją; `storage`, `var`, `.git` neįtraukti. SQL apima pagrindinės DB schemą ir duomenis. Sesijos / prisijungimų ribotuvo laikini failai nearchyvuoti.
- Kopija atkurta į atsitiktinio pavadinimo laikiną `balsiu_audit_*` DB; patikrintos 21 lentelė, laukų sąrašai, įrašų skaičiai ir visų lentelių CHECKSUM sutapimas su pagrindine DB. Laikina DB pašalinta.
- Apache realiai grąžina 403 privatiems aplankams ir checkpoint ZIP. Kopijos turi konfidencialią konfigūraciją ir hash; jų neviešinti.
- Windows / XAMPP, PHP 8.2.12, MariaDB 10.4.32. DB paleista auditui, nes sesijos pradžioje neveikė. Izoliuotas PHP HTTP serveris: `127.0.0.1:8091`, DB `balsiu_kebabai_test`.
- Pradinio `tests/pages.php` bazinis URL buvo pagrindinis vietinis Apache puslapis. Tai buvo tik skaitymo patikra; audito metu testas pataisytas, kad naudotų testinį bootstrap / serverį. Atskiros `deployment.php` Apache patikros yra tik skaitymo.

## Testų rezultatai

Visi 9 iki audito buvę automatiniai rinkiniai praėjo prieš pataisas ir galutinėje regresijoje. DB keičiantys testai veikia tik izoliuotoje arba laikinoje testavimo DB.

| Rinkinys | Rezultatas | Tikrinama |
|---|---|---|
| admin.php | PASS | Prisijungimas, CSRF, CRUD, escaping, būsenos, 404 |
| cart.php | PASS | Kiekiai, veiksmai, sumos, serverio kainos, CSRF, aktyvumas |
| checkout.php | PASS | Netinkami duomenys, tikras išsaugojimas, kainos, savininko patikra, pakartotinis pateikimas |
| configurations.php | PASS | Skirtingi dydžiai / priedai, sujungimas, netinkami ir išparduoti pasirinkimai |
| install.php | PASS | Senas bazinis SQL: 5 lentelės, 6 produktai, 3 FK. Šis testas vienas neįrodo dabartinio pilno diegimo |
| pages.php | PASS | Vieši puslapiai / asset URL, main/h1, alt, formų label; dabar izoliuotame serveryje |
| pickup.php | PASS | Talpa, online OFF, uždarytas darbo laikas |
| roles.php | PASS | STAFF 403 apsauga, sesijos versija, 30 min. / 12 val. galiojimas |
| security.php | PASS | Privatūs failai ir ribotuvo atsparumas naujiems slapukams |
| checkpoint.php (naujas) | PASS | Tikras SQL atkūrimas ir pagrindinės DB kontrolinės sumos |
| migrations.php (naujas) | PASS | Tikra migracijų vykdyklė švarioje DB: 9 migracijos, 21 lentelė, 16 FK, pakartotinis paleidimas be pakeitimų, saugūs OFF / TODO pradiniai nustatymai |
| deployment.php (naujas) | PASS | Tikro Apache privačių failų apsauga, PWA asset HTTP 200, dynamic/admin/API no-store |
| lifecycle.php (naujas) | **FAIL, exit 1** | Visi užsakymo būsenų / sekimo / snapshot žingsniai PASS; apmokėto užbaigimo nėra |
| PHP / JS sintaksė | PASS | Visi projekto PHP failai ir abu runtime JS failai |
| browser-audit.mjs (naujas) | PASS su žemiau nurodytomis rankinės patikros ribomis | Responsive, axe, DOM semantika, PWA, offline |

Galutinis PHP rinkinys: **12 PASS / 1 FAIL**. Žali išrašai: `storage/audit-baseline-tests.json`, `storage/audit-final-tests.json`, naršyklės `storage/audit-browser/report.json`. Testų aplinkoje paleisti CLI skriptai saugomi `tests`; jie nėra vieši puslapiai.

## End-to-end scenarijus

1. Klientas per HTTP pasirenka tikro pateikto meniu produkto dydį ir priedus; krepšelio ir checkout CSRF tikrinami.
2. Checkout sukuria PENDING / UNPAID. DB sumos, variant_name, base_unit_price, unit_price, line_total ir order_item_options atitinka serverio konfigūraciją.
3. STAFF prisijungia per tikrą formą. Priėmimas be gaminimo laiko atmetamas.
4. ACCEPTED su 20 min. prognoze įrašo accepted_at, estimated_prep_minutes ir estimated_ready_at. Kliento API rodo tą pačią būseną.
5. Pasenęs version pakeitimas atmetamas, būsena nepakinta.
6. PREPARING → READY → COMPLETED veikia; ready_at / completed_at nustatomi. Sekimo API sutampa kiekviename žingsnyje.
7. Užregistruojami 4 istorijos įvykiai; terminalinės būsenos pakeitimas atmetamas.
8. **Mokėjimo atsiimant veiksmo nėra**. UNPAID nepakeičiamas į PAID. Visas užsakymo + apmokėjimo scenarijus FAIL. Nepridėta fiktyvaus mokėjimo ar automatinio „PAID“.

## Responsive, accessibility, HTML ir formos

- Tikrintos 25 puslapių / būsenų reprezentacijos prie 320, 375, 390, 430, 768, 1024 ir 1440 px: **175 patikros**. Pradinė problema: `admin/relations.php` 320 px pločiu turėjo 338 px dokumento plotį dėl ilgų pavadinimų. Po pataisos nė vienas tikrintas dokumentas neplatesnis už viewport.
- Krepšelio / administravimo lentelės mažuose ekranuose slenka savo konteineryje. Tai numatytas lentelių elgesys, o ne puslapio išsiliejimas.
- axe-core WCAG 2 A/AA ir WCAG 2.1 A/AA automatinėje 25 būsenų patikroje: **0 aptiktų pažeidimų**. Ši automatika vykdyta 390 px bazėje; geometrinis auditas ir PNG – visais 7 pločiais.
- Tikrinti main/h1 skaičiai, `lang=lt`, formų label taikiniai, pasikartojantys ID, įdėtos formos, skip-link taikinys, paveikslų alt ir klaviatūros pirmas Tab → skip-link → #main-content.
- axe pažymėjo rankinei peržiūrai color-contrast atvejus pradžios / krepšelio puslapiuose ir label-content-name-mismatch krepšelio kiekio mygtukuose. Automatinis „0 violations“ nėra pilnas WCAG sertifikavimas. Tikri screen reader, mobilios OS klaviatūros, 200–400 % zoom ir iOS/Android PWA dar lieka rankinei patikrai.
- Patikrinta tuščio / pilno krepšelio ir checkout būsena, privalomi laukai, sustabdyto priėmimo disabled mygtukas, variantų / priedų santrauka, išparduotos prekės mygtukas, serverio validavimo klaidos ir jų escaping, prisijungimas / klaidingas prisijungimas / CSRF / teisių 403 / įrašo 404.
- Tai DOM / accessibility / naršyklės auditas, ne išorinio W3C validatoriaus patvirtinimas ir ne visų įmanomų duomenų kombinacijų testas.

## API, cache ir offline

- PHP bootstrap dabar aiškiai siunčia `Cache-Control: no-store` visiems dinaminiams atsakymams. Patikrinta per testinį serverį ir tikrą Apache.
- Tracking reikalauja 64 hex token, DB saugo SHA-256. Blogas, neegzistuojantis ir masyvo tipo token grąžina 404; svetimo order_id nepakanka informacijai gauti. Tracking / order-success turi no-referrer.
- `api/orders.php` neprisijungus grąžina 303 į login, po sekimo – HTML 200. Informacija neatskleidžiama ir dashboard JS tikrina content-type / rodo ryšio ar sesijos klaidą, tačiau JSON API 401 kontraktas nerealizuotas. Globalus exception handler ir DB nepasiekiamumas taip pat negarantuoja JSON klaidos kūno. Registruotas kaip techninis TODO, nepakeistas API protokolas.
- Manifest parsintas; ikonos realiai 192×192 ir 512×512; scope, start_url ir santykiniai asset keliai tinkami vietiniam projektui. Apache PWA failai pasiekiami 200.
- Service worker `balsiu-static-v2` allowlist talpina tik offline.html, style.css, main.js, logo.jpg, icon-192.png, icon-512.png. Naršyklės Cache Storage tikrai rasti tik šie 6 failai. PHP / admin / order API / POST talpykloje nėra.
- Offline klientui priverstinai pateikus checkout POST: `net::ERR_INTERNET_DISCONNECTED`, nėra order-success, DB neatsiranda mokomasis offline užsakymas. POST neperimamas ir nėra Background Sync ar užsakymų eilės.
- Offline GET navigacija pateikia informacinį puslapį be užsakymo formos. Tekstas nebepraneša nepagrįsto „užsakymas nepateiktas“, nes praradus ryšį po ankstesnio serverio commit tai nebūtinai būtų tiesa; jis aiškiai sako, kad būsenos patikrinti nepavyksta.
- Tikras push pristatymas ir mobilių įrenginių diegimas nepatvirtinti. Vien SW push handler nereiškia įgyvendinto serverinio Web Push.

## Rastos ir saugiai pataisytos problemos

| Problema | Pataisa |
|---|---|
| Viešai rodomi nepatvirtinti 11:00–22:00, telefono ir adreso pavyzdžiai | Kontaktai iš DB arba TODO; savaitės darbo laikas rodomas tik esant hours_confirmed, kitu atveju aiškus TODO |
| 320 px ryšių puslapio išsiliejimas | Teksto laužymas main; fieldset / legend gali susitraukti |
| Trūko nuorodos klaviatūra praleisti navigaciją | Skip-link ir stabilus main-content taikinys, įskaitant bendrą produkto formą |
| Išparduotas produktas vis dar turėjo aktyvų „Į krepšelį“ | Meniu užklausoje grąžinama esama availability; mygtukas disabled ir „Išparduota“. Serverio patikra išlaikyta |
| Checkout santraukoje nesimatė dydžio / priedų, order detail nesimatė dydžio | Rodomi jau saugomi / apskaičiuoti pasirinkimai; kainodara nepakeista |
| STAFF pradžios puslapis siūlė ADMIN nuorodas, kurios grąžindavo 403 | Šios nuorodos rodomos tik ADMIN; serverio role apsauga nepakeista |
| Dinaminio turinio cache politika buvo nevienodai išreikšta | Bendras no-store bootstrap lygiu, patikrintas ir klaidų / redirect atvejais |
| Offline tekstas klaidingai žinojo, kad užsakymas nepateiktas | Neutralus nepatvirtintos būsenos paaiškinimas; SW cache versija v2 |
| Puslapių testas naudojo pagrindinį serverį; admin README aprašė seną elgesį | Testas perkeltas į izoliuotą serverį; README atnaujintas pagal kodą |

## Likę techniniai TODO

- Apmokėjimo patvirtinimo spraga aprašyta blokatoriuose; šiame audite neįgyvendinta nauja funkcija.
- `changeOrderStatus` prognozę skaičiuoja nuo dabartinio laiko, nepriklausomai nuo būsimo requested_pickup_at. Reikia patvirtinti numatomą suplanuoto užsakymo interpretaciją. Tos pačios ACCEPTED / PREPARING būsenos prognozę funkcija keisti leidžia, bet forma tokio pasirinkimo nerodo.
- Pickup rezervacijos skaitiklis nesumažinamas po CANCELLED / REJECTED / NO_SHOW; orders neturi pickup_slots FK. Tai matoma kode, nepadarytas talpos grąžinimo perprojektavimas. Reikia apibrėžti ir patikrinti talpos politiką prieš riboto pajėgumo realų naudojimą.
- `menu_confirmed` ir `allergens_confirmed` yra administruojami laukai, bet `orderingEnabled` tikrina tik online_enabled, hours_confirmed ir paused_until. ADMIN dabar aktyvuoja `online_enabled` tik po kelių žingsnių, serverio patvirtintos pasirengimo kontrolinės lentelės ir tikslaus „ĮJUNGTI“ įvedimo; kontrolinis sąrašas yra administratoriaus patvirtinimas, o ne meniu duomenų automatinė validacija.
- 37 aktyvūs pagrindinės DB produktai: 6 ankstesni + 31 pateikto meniu; reikia savininko sprendimo dėl seno katalogo produktų, galutinių kainų ir padažų taikymo. Niekas automatiškai neištrinta.
- Alergenų lentelė pagrindinėje DB tuščia. Meniu rodo tik produktui tiesiogiai priskirtus alergenus; funkcija gali surinkti varianto / priedų alergenus, bet pilna dinaminės pasirinktos komplektacijos informacija UI dar neįgyvendinta.
- `retention_days` ir `anonymized_at` yra, tačiau nėra automatinio anonimavimo / šalinimo proceso. Tracking filtruoja jau anonimizuotus įrašus, bet tai savaime nėra duomenų saugojimo tvarka.
- Darbuotojų užsakymų sąrašas / API apsiriboja naujausiais 100; nėra puslapiavimo / paieškos, todėl didelės apimties realų naudojimą reikia įvertinti.
- JSON klaidų kontraktas, šiuolaikinė pilna HTML validacija, rankinė screen reader / zoom / touch patikra, garsas tikrame darbuotojo įrenginyje ir PWA įdiegimas fiziniuose įrenginiuose lieka TODO.
- Web Push serverinio siuntimo nėra; jo nelaikyti užbaigta funkcija. Polling veikia 7 s. darbuotojams / 9 s. klientui.
- Neatliktas apkrovos testas ar išsamus saugumo pentestas. Patikrinti konkretūs esami saugumo testai, versijų konfliktas ir prieigos ribos.

## BLOCKERS BEFORE REAL LAUNCH

1. **Apmokėjimo atsiimant patvirtinimas:** nuspręsti ir realizuoti patikrinamą veiksmą / užbaigimo taisyklę; negalima laikyti COMPLETED patvirtintu apmokėtu užsakymu. Pilno ciklo testas turi tapti PASS.
2. **Patvirtinti verslo duomenys:** juridinis / veiklos pavadinimas, kodas, tikri kontaktai / adresas, VMVT ir internetinės prekybos informacija. Dabartiniai tušti laukai yra TODO; ši ataskaita netvirtina teisinės atitikties.
3. **Patvirtintas meniu ir alergenai:** tikros kainos, 6 senų produktų likimas, padažų / priedų taisyklės, faktiniai alergenų ryšiai ir klientui matoma pasirinktos komplektacijos informacija. Neišgalvoti duomenys neįrašyti.
4. **Patvirtintas darbo laikas ir pajėgumas:** savaitė, išimtys, pasiruošimo / cutoff taisyklės, suplanuotų užsakymų prognozių reikšmė ir rezervacijų atlaisvinimo politika. DEMO laikas nėra realus restorano grafikas.
5. **Realios priėmimo sąlygos:** aktyvavimas reikalauja patvirtinto darbo laiko ir ADMIN kelių žingsnių pasirengimo patvirtinimo; meniu, prieinamumo ir darbuotojų pasirengimo punktai nėra automatiškai tikrinami DB. Prieš realų paleidimą patikrinti juos veikloje; menu/allergens flag savaime priėmimo neblokuoja. Pagrindinėje DB online_enabled=0 ir hours_confirmed=0 palikti nepakeisti.
6. **Produkcinis diegimas:** palaikomos / atnaujintos serverio komponentų versijos, HTTPS, atskiras DB vartotojas su tinkamomis teisėmis, production konfigūracija, slapukų / privačių failų / no-store patikra tikrame hostinge ir išorinė atsarginių kopijų / atkūrimo procedūra. Vietinio XAMPP testas nepatvirtina viešo hostingo.
7. **Asmens duomenų tvarka:** patvirtinti saugojimą, prieigą, privatumo informaciją ir veikiančią ištrynimo / anonimavimo procedūrą; vien retention_days reikšmės neužtenka.
8. **Operacinis priėmimas:** visas realaus darbuotojo ciklas tikrame telefone / planšetėje, garsas, ryšio dingimas, PWA ir rankinė prieinamumo patikra. Jeigu tikimasi push, aiškiai patvirtinti, kad dabartinė realizacija jo nesiunčia.

## DB ir diagramų dokumentai

- `DB_SCHEMA_ACTUAL.json`: gyvos DB metaduomenys su visais laukais, tipais, NULL / default, PK / unique indeksais, FK ir DELETE / UPDATE taisyklėmis.
- `DB_SCHEMA_ACTUAL.md`: 21 lentelės aprašai ir tikslus 16 FK / 4 N:M sąrašas.
- `ER_ACTUAL.mmd`: Mermaid ER šaltinis.
- `DIAGRAMS_ACTUAL.md`: realizuoti Use Case, modulių Class, Deployment ir būsenų diagramų šaltiniai. Domeno PHP klasių nėra; modulių diagrama taip ir pažymėta.
- `DEMO_GUIDE.md`: testinės DB seed, prieigos vieta, laikinas DEMO režimas ir demonstracijos eiga.
- `SCREENSHOT_PAGES.md`: puslapių / būsenų sąrašas ekranvaizdžiams.
