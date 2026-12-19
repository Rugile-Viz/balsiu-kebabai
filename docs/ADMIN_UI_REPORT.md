# Darbuotojo ir administratoriaus sąsajos atnaujinimas

Data: 2026-11-02. Taikyta tik darbuotojo ir ADMIN pusės užduoties dalis. Esama procedūrinė PHP/PDO architektūra išsaugota.

## Pakeisti failai

- `admin/products.php`: produktų sąrašas su nuotraukomis, LT/EN pavadinimais, bazine kaina, atskirais matomumo ir prieinamumo ženklais, teksto paieška ir kategorijos filtru. Telefone įrašai pateikiami kortelėmis, kompiuteryje – lentele. Paieška nieko neįrašo į duomenų bazę.
- `includes/admin-product-form.php`: keturios aiškios skiltys – informacija ir vertimai, bazinė kaina bei eiliškumas, nuotrauka, matomumas bei prieinamumas. Išsaugoti variantų / ryšių valdymo ir esami LT/EN kliento peržiūros saitai. Nuotraukoms naudojami esami projekto failai.
- `admin/catalog.php`: skaitiniai kainų, eiliškumo ir pasirinkimų skaičiaus laukai, paaiškinimas apie bendrų grupių poveikį susietiems produktams, aiškus naujo / redaguojamo įrašo pavadinimas, esamų įrašų paieška ir kainos / prieinamumo rodymas. Naujos grupės didžiausio pasirinkimų skaičiaus pradinė reikšmė – 1; esamų grupių reikšmės nekeistos.
- `admin/availability.php`: darbuotojo paieška ir susijusio produkto pavadinimas prie dydžio, grupės pavadinimas prie priedo. Esamas prieinamumo išsaugojimas išlaikytas.
- `includes/header.php`: nauji stiliai ir JS įkeliami tik tada, kai nustatyta administravimo sritis (`$adminArea`). Vieši puslapiai šių išteklių neįkelia.

## Nauji failai

- `css/admin.css`: darbuotojo / ADMIN vaizdas, adaptyvūs produktų įrašai, formos, paieškos juostos ir būsenų žymos. Visi selektoriai apriboti `.admin-page`.
- `js/admin.js`: sąrašų paieška, kategorijos filtras, matomų rezultatų skaičius ir aktyvios navigacijos žymėjimas. JS neatlieka kainų ar teisių patvirtinimo.
- `tests/admin-layout.mjs`: administravimo sąsajos naršyklės patikros.
- Ši ataskaita.

## Duomenys, vertimai ir apimtis

Naujų migracijų ar schemos pakeitimų nėra. Esamų produktų, kainų, kategorijų, nuotraukų, darbo laiko, paskyrų ar teisių automatiškai nekeista. Testiniai įrašai kuriami ir pašalinami tik izoliuotoje testų duomenų bazėje.

Naudojami esami LT laukai ir neprivalomi `name_en` / `description_en`; EN laukams tebėra taikomas esamas LT atsarginis tekstas. Produktai vertimams nedubliuojami. Administravimo sąsaja lieka lietuviška.

Kliento pagrindinis puslapis, meniu, konfigūravimo langas, krepšelis, atsiskaitymas, sekimas ir Service Worker šiame etape nekeičiami. Pateikto teksto kliento meniu dizaino bei duomenų pertvarkymo dalys netaikytos pagal papildomą savininko nurodymą dirbti tik darbuotojo ir ADMIN pusėje.

## Patikros

- `tests/menu-admin.php`: realus LT/EN produktų, aprašymų, kategorijų, variantų, grupių, priedų ir alergenų išsaugojimas, nuotraukos failo vardas su `+`, ryšių priskyrimas / atšaukimas, LT/EN peržiūra, išparduotų variantų ir priedų atmetimas bei serverio kainos.
- `tests/admin.php`: prisijungimas / atsijungimas, CSRF, produktų ir kategorijų keitimas, matomumas, užsakymai ir jų būsenos, validacija, HTML kodavimas ir 404.
- `tests/roles.php`: STAFF leidimai, ADMIN puslapių draudimas, sesijos atšaukimas ir galiojimo ribos.
- `tests/staff-accounts.php`: ADMIN sukurta STAFF paskyra, prisijungimas ir prieigos atšaukimas išjungus paskyrą.
- `tests/admin-layout.mjs`: viešas meniu neįkelia naujų ADMIN išteklių, paieška bei kategorijos filtras, keturios redagavimo skiltys, skaitiniai laukai, LT/EN laukų ir peržiūrų išlaikymas, prieinamumo paieška ir susijusių produktų / grupių pavadinimai. Patikrinti 375 ir 1440 px pločiai bei JavaScript klaidos.
- Pakeistų PHP failų ir naujo JS sintaksės patikra.

Šios patikros praėjo. CSRF, rolės, autentifikacija, serverio kainų / konfigūracijų tikrinimas, užsakymų tranzakcijos ir būsenų versijų kontrolė išsaugoti.

Papildomas senasis `storage/check-menu-preservation.php` palyginimas su ankstesnio meniu pertvarkymo SQL kopija sustojo ties `staff_users` neatitikimu. Tai nėra šio etapo pradinės būsenos kopija, todėl šis patikrinimas nenaudojamas paskyrų nepakitimo įrodymui. Istorinės paskyrų reikšmės neatkuriamos ir esama prieiga neperrašoma. Šio etapo paskyrų testai naudoja tik izoliuotą testų bazę.

## Likę duomenų patvirtinimai

ADMIN sąraše tebėra ir istoriniai paslėpti produktai: jie sąmoningai netrinami. Šis pakeitimas neprideda patiekalų, kainų, alergenų ar naujų nuotraukų. Faktinę maisto sudėtį ir alergenų priskyrimus turi patvirtinti restorano atsakingas asmuo; sąsaja šių faktų nenustato.
