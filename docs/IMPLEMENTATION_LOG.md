# Įgyvendinimo žurnalas

## 1 etapas – testavimo ir migracijų pagrindas

2026-10-18: sukurta atskira `balsiu_kebabai_test`, migracijų vykdyklė su DB užraktu ir kontrolinėmis sumomis, vietinė konfigūracija ir `.gitignore`. Esamos lentelės ir ID nekeičiami. Testų HTTP serveris veikia tik `127.0.0.1:8091`; testai tikrina jo aplinką. Sesijos atskirtos į `storage/test-sessions`.

Patikros: visų PHP failų sintaksė; cart, admin, checkout, security, install – PASS. Patikrinta ankstesnė krepšelio, užsakymo ir administravimo regresija izoliuotoje DB. Produkcinės DB prisijungimui nebeleidžiamas root / tuščias slaptažodis.

## 2 etapas – darbuotojų autentifikacija
Sukurta staff_users ir išsaugoti esamų administratorių ID bei slaptažodžių hash. STAFF serverio pusėje neleidžiama valdyti katalogo. Sesijų galiojimas: 30 min. neveiklumo / 12 val. absoliutus, versijos atšaukimas. PASS: PHP sintaksė, roles, admin, cart, checkout, security.

## 3 etapas – užsakymo modelis
Pridėti order/payment atskyrimas, viešas numeris, prognozės, tracking hash, idempotency ir version laukai. Senos būsenos migruotos, duomenys išsaugoti. PASS: PHP sintaksė, admin, cart, checkout.

## 4 etapas – būsenų istorija
Pridėta order_status_history, leidžiamų perėjimų grafas, version ir transakcinis užraktas. Terminalinės būsenos nekeičiamos. PASS: sintaksė, admin, checkout, roles.

## 5 etapas – priėmimas ir prognozė
Priėmimas su privaloma 1–240 min. prognoze įrašomas kartu su istorija. READY ir COMPLETED turi laiko žymas. PASS: sintaksė, admin, checkout.

## 6 etapas – darbo laiko ir pickup pagrindas
Lentelės ir transakcinis rezervavimo servisas. Tikras darbo laikas laukia patvirtinimo. PASS: pickup (talpa, online OFF, uždaryta), sintaksė, cart, admin. Checkout integracija numatyta 11 etape.

## 7 etapas – katalogo DB
Variantai, pasirinkimų grupės, parinktys ir ryšiai. Įkelti 31 pateikto meniu produktai, 22 dydžių variantai, 7 padažai ir 8 papildomi ingredientai. Ankstesni produktai ir ID išsaugoti. Padažų taikymo taisyklės laukia savininko patvirtinimo. PASS: sintaksė, cart, admin, checkout.

## 8 etapas – alergenų DB
Paruoštos allergens ir produktų, variantų, parinkčių ryšių lentelės. Faktiniai alergenai neįrašyti: reikalinga savininko informacija. PASS: migracija, cart, admin.

## 9 etapas – komplektacijų krepšelis
Krepšelio raktas apima variantą ir surikiuotas parinktis; kainos tik iš DB. Meniu pasirinkimai gaunami iš DB. PASS: configurations, cart, checkout, admin, PHP sintaksė.

## 10 etapas – užsakymo momentinė kopija
order_items saugo variantą, bazinę/vieneto kainą ir eilutės sumą; order_item_options – istorinius pasirinkimus. PASS: checkout, configurations, sintaksė.

## 11 etapas – checkout
Vienoje transakcijoje tikrinamos komplektacijos/kainos, rezervuojama talpa, išsaugomi snapshot ir idempotency. Tik apmokėjimas atsiimant, pastaba ir dažnio ribojimas. PASS: checkout, cart, sintaksė.

## 12 etapas – tracking
Atsitiktinis 256 bitų token, DB tik SHA-256 hash; no-store API, 9 s. polling, tikroji PENDING būsena ir prognozė. PASS: checkout / IDOR regresija ir sintaksė.

## 13 etapas – darbuotojo kortelės
Keturios būsenų grupės, komplektacijos, kontaktai, sumos; 7 s. polling, ryšio būsena ir pasirenkamas garsas. PASS: admin, roles, sintaksė. Garso veikimas realiame įrenginyje dar tikrintinas.

## 14 etapas – prieinamumas
STAFF/ADMIN valdo produkto, dydžio ir priedo AVAILABLE/SOLD_OUT atskirai nuo is_active. Serveris komplektacijas tikrina iš naujo. PASS: configurations, roles, sintaksė.

## 15 etapas – pauzė
15/30/60 min., rankinė pauzė ir atnaujinimas. Checkout serveris tikrina nustatymą transakcijoje. PASS: pickup, checkout, sintaksė.

## 16 etapas – administravimo formos
Variantai, grupės, parinktys, alergenų ryšiai, darbo laikas/išimtys, verslo ir pickup nustatymai, darbuotojai/rolės. Prieiga ADMIN tikrinama serveryje. PASS: admin puslapių ir ankstesnio CRUD regresija, roles, checkout, sintaksė.

## 17 etapas – PWA ir logotipas
Originalus pateiktas logotipas, PNG ikonos 192/512, manifest, statinių failų service worker ir sąžiningas offline puslapis. Dinaminis HTML/API nekaupiamas. PASS: cart, checkout, PHP sintaksė. Diegimas realiame įrenginyje dar tikrintinas.

## 2026-10-19 – faktinės realizacijos auditas

Sukurtas kodo ir DB checkpoint, patikrintas SQL atkūrimas bei pagrindinės DB kontrolinių sumų sutapimas. Visi 9 ankstesni testų rinkiniai PASS; nauji checkpoint / deployment / migracijų testai PASS. HTTP lifecycle būsenos / snapshot / sekimas PASS, bet pilnas apmokėtas ciklas FAIL: nėra apmokėjimo atsiimant patvirtinimo, COMPLETED lieka UNPAID. Ši spraga neužmaskuota.

25 puslapiai / būsenos × 7 pločiai = 175 responsive patikros, automatinėje axe A/AA patikroje 0 aptiktų pažeidimų; rankinės patikros ribos dokumentuotos. Pataisyti TODO kontaktai / darbo laikas, 320 px išsiliejimas, skip-link, sold-out mygtukas, komplektacijų santraukos, STAFF nuorodos, no-store ir offline tekstas. Verslo funkcijos / DB schema neplėstos.

Paruošti faktinės 21 lentelės / 16 FK / 4 N:M schemos dokumentai, ER / Use Case / modulių Class / Deployment diagramos ir izoliuotas DEMO seed. Visa ataskaita: `docs/POST_IMPLEMENTATION_AUDIT.md`; likę blokatoriai išvardyti atskirai. Ankstesnių etapų PASS nereiškia, kad ši sistema jau paruošta realiam paleidimui.
