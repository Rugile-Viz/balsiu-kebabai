# „Balsių kebabai“ greitaveikos optimizavimas

## „Lighthouse“ palyginimas

Po pakeitimų kiekvienas puslapio ir įrenginio derinys matuotas 3 kartus. Toliau pateikiamos po matavimų medianos. „Prieš“ reikšmės paimtos iš ankstesnės analizės; jos nebuvo visos išsaugotos kaip atskiros ataskaitos. Šio darbo metu pavyko išsaugoti vieną galiojančią pradinę ataskaitą – pagrindinio puslapio mobilųjį matavimą. Ankstesnė analizė naudojo „Chrome“ 144, o nauji matavimai – „Chrome“ 159. Todėl kitų derinių procentiniai skirtumai yra orientaciniai, o ne pilnas vienodomis sąlygomis atliktas 3×3 palyginimas.

Matavimai atlikti su „Lighthouse“ 13.9.0 ir „Chrome“ 159.0.0.0, vietinėje XAMPP svetainėje. Mobilusis režimas: 412 × 823 px, įrenginio mastelis 1,75, simuliuojamas tinklo ribojimas. Kompiuterio režimui naudotas „Lighthouse“ `desktop` išankstinis nustatymas.

| Puslapis / režimas | „Prieš“ Performance → „po“ mediana | Accessibility / Best Practices / SEO po | LCP prieš → po, s | LCP pokytis* |
|---|---:|---:|---:|---:|
| Pagrindinis / mobilusis | 75 → 96 (n=1 archyvuota) | 100 / 100 / 100 | 30,607 → 2,794 | −90,9 % |
| Pagrindinis / kompiuteris | 79 → 100 (istorinis n=1) | 100 / 100 / 100 | 4,15 → 0,503 | −87,9 % |
| Meniu / mobilusis | 74 → 92 (istorinis n=1; LCP pakartotas 1 kartą) | 100 / 100 / 100 | 50,50 → 3,259 | −93,5 % |
| Meniu / kompiuteris | 75 → 98 (istorinis n=1) | 100 / 100 / 100 | 8,22 → 1,142 | −86,1 % |

| Puslapis / režimas | FCP prieš → po, s | CLS prieš → po | TBT prieš → po, ms | Speed Index prieš → po, s |
|---|---:|---:|---:|---:|
| Pagrindinis / mobilusis | 1,357 → 1,221 | 0 → 0 | 27 → 0 | 1,357 → 1,221 |
| Pagrindinis / kompiuteris | 0,35 → 0,343 | 0 → 0 | 0 → 0 | 0,59 → 0,388 |
| Meniu / mobilusis | 1,67 → 1,827 | 0 → 0 | 0 → 0 | 1,67 → 1,988 |
| Meniu / kompiuteris | 0,42 → 0,460 | 0 → 0 | 0 → 0 | 0,66 → 0,740 |

`*` Procentas apskaičiuotas nuo ankstesnės analizės LCP reikšmės. Pagrindinio puslapio mobiliojo režimo prieš–po palyginimas naudoja tą patį „Chrome“ ir „Lighthouse“ leidimą, tačiau tik vieną pradinį matavimą. Kitų puslapių istoriniai pradiniai matavimai atlikti ankstesnėje analizėje, todėl skirtumai nėra griežtai kontroliuojami. Meniu FCP ir Speed Index medianos šiek tiek padidėjo; dėl skirtingų pradinių matavimo sąlygų to negalima laikyti patvirtintu sulėtėjimu.

### Perduodamų duomenų kiekis

Po pakeitimų nurodyta mediana iš 3 ataskaitų. Pradiniai dydžiai – ankstesnės analizės „Lighthouse“ reikšmės; kompiuterio pagrindinio puslapio pradinis duomenų dydis nebuvo užfiksuotas.

| Puslapis / režimas | Prieš: visas / vaizdai, MB | Po: visas / vaizdai, MB | Vaizdų užklausos po |
|---|---:|---:|---:|
| Pagrindinis / mobilusis | 9,11 / 9,01 | 0,467 / 0,354 | 6 |
| Pagrindinis / kompiuteris | Nėra | 0,328 / 0,215 | 5 |
| Meniu / mobilusis | 39,56 / 39,36 | 1,280 / 1,052 | 20 |
| Meniu / kompiuteris | 47,39 / 47,20 | 1,531 / 1,304 | 26 |

Ankstesnės analizės duomenimis, vaizdų perdavimo kiekis sumažėjo apie 96–97 % trijuose palyginamuose deriniuose. Dėl skirtingų pradinių matavimo sąlygų šį procentą reikėtų pateikti kaip orientacinį.

## Įgyvendinti pakeitimai

- 29 PNG nuotraukoms sugeneruoti 139 skirtingų pločių WebP variantai. Originalai palikti nepakeisti. Visų variantų bendra apimtis – apie 8,23 MB, o apdorotų originalių PNG – apie 53,87 MB.
- Pagrindinio puslapio pagrindinei nuotraukai suteiktas aukštas įkėlimo prioritetas. Produktų kortelės, informaciniai langai ir krepšelio miniatiūros naudoja reaguojančius WebP šaltinius; neoptimizuotiems ar naujai įkeltiems failams paliktas originalaus formato atsarginis šaltinis.
- Viešojo meniu produktų konfigūracijos ir alergenų duomenys kraunami grupinėmis užklausomis, o ne atskirai kiekvienam produktui. Pagrindinis puslapis konfigūruoja tik keturis jame rodomus produktus. Tai sumažina N+1 tipo užklausas; ankstesnis maždaug 249 užklausų įvertis buvo kodo analizė, ne DB profiliavimo matavimas.
- Bendrasis JavaScript įkeliamas su `defer`; meniu sąveikų scenarijus siunčiamas tik puslapiams su produktų langais. Bendras formų tikrinimas, kalbos saugojimas ir antraštės dydžio stebėjimas palikti veikti.
- Pridėti LT ir EN meta aprašymai.
- Viešiems statiniams CSS, JS ir paveikslėliams nustatyta 30 dienų naršyklės talpykla. PHP atsakymai lieka `no-store`; patikrinta, kad užsakymų ir kitų dinaminių puslapių atsakymai netalpinami į talpyklą. Atnaujinta PWA statinių failų talpyklos versija.

### Paveikslėlio pavyzdys

Pagrindinio puslapio 640 px WebP variantas užima 69 992 B, o originalus PNG – 2 426 287 B. 960 px variantas užima 138 312 B. Naršyklėje patikrinta, kad mobilusis įrenginys pasirenka tinkamą WebP dydį; originalus vaizdas lieka atsarginiu šaltiniu.

## Patikros ir likę darbai

- Praėjo `tests/roles.php`, `tests/checkout.php`, `tests/ordering-modes.php`, `tests/lifecycle.php`, `tests/configurations.php` ir `tests/pickup.php`, naudodami izoliuotą `balsiu_kebabai_test` DB.
- Papildoma naršyklės patikra apėmė 320, 390 ir 768 px pločius, meniu-only režimą, PWA neprisijungus veikimą, produkto WebP vaizdo pakeitimą ir į krepšelį įdėjimo valdiklį.
- Duomenų bazės schema nekeičiama, pagrindinė DB nebuvo atkurta ar ištrinta.
- Vietiniame XAMPP „Apache“ `mod_deflate` nėra įjungtas: statinių failų talpykla veikė, tačiau CSS atsakyme nebuvo `Content-Encoding: gzip`. XAMPP konfigūracija nekeista. Pasirinkus prieglobą, įjunkite `mod_deflate` arba lygiavertį „Brotli“ suspaudimą; `.htaccess` suspaudimo taisyklė veiks tik esant įkeltam moduliui.
- Pilnas pradinis 3 matavimų rinkinys neišsaugotas, todėl rezultatų pristatyme būtina pažymėti aukščiau nurodytą pradinių matavimų imties apribojimą. „Po“ ataskaitos išsaugotos po tris kiekvienam deriniui:
  - [Prieš – HTML ir JSON](./lighthouse/before/)
  - [Po – HTML ir JSON](./lighthouse/after/)
