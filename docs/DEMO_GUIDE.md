# Universiteto DEMO

Visi DEMO įrašai yra tik `balsiu_kebabai_test`. Skriptai šią DB pasirenka patys ir atsisako naudoti kitą. Pagrindinė DB nepakeista. Sintetiniai telefonai nėra realūs kontaktai. Alergenai nepriskiriami; juridinis pavadinimas, kodas, VMVT, adresas / kontaktai ir galutinis darbo laikas lieka TODO.

## Paleidimas PowerShell

Iš projekto aplanko, kai XAMPP MariaDB paleista:

```powershell
C:\xampp\php\php.exe tests/setup.php
C:\xampp\php\php.exe database/demo-seed.php
$env:APP_ENV='test'
$env:DB_NAME='balsiu_kebabai_test'
C:\xampp\php\php.exe -S 127.0.0.1:8091 -t . tests/router.php
```

Jei audito serveris jau veikia 8091 prievade, antro serverio nepaleiskite. Naršyklės testus paleiskite po vieną. `tests/demo-access.mjs` per privatų procesų kanalą gauna naujus prisijungimus ir sekimo nuorodas tik testavimo bazei. Kitas paleidimas panaikina ankstesnę prieigą. Slaptažodžiai į failą neįrašomi.

`demo-seed.php` pakartojimas nekeičia jau sukurtų paskyrų / slaptažodžių ir nedubliuoja duomenų. Mokomoji kategorija „DEMO – universitetui“ turi produktą su dviem dydžiais, vienu galimu ir vienu išparduotu priedu bei atskirą išparduotą produktą. Yra ADMIN ir STAFF paskyros, 8 aiškiai pažymėti užsakymai: PENDING, ACCEPTED, PREPARING, READY, COMPLETED, REJECTED, CANCELLED, NO_SHOW. Užsakymuose yra kainų / pasirinkimų momentinės kopijos ir istorija ten, kur perėjimas realizuotas.

## Gyvas kliento užsakymas

Seed savaime **neįjungia užsakymų priėmimo** ir nepatvirtina tikro darbo laiko. Demonstracijai atskirame PowerShell lange:

```powershell
C:\xampp\php\php.exe database/demo-ordering.php on
```

Tai TIK testinėje DB laikinai nustato sintetinį mokomąjį langą 00:00–23:59, 15 min. intervalus pagal esamus nustatymus ir didesnę talpą; tai nėra galutinis restorano darbo laikas. Tikras darbo laikas lieka TODO. Pasirinkite **rytoj 12:00 Lietuvos laiku**. Esamos konkrečių datų išimtys turi pirmenybę; jei tokia išimtis uždaryta, rinkitės kitą mokomąją dieną artimiausių 7 dienų ribose. Nekeičiami meniu / alergenų patvirtinimo flag ir nepriskiriami išgalvoti alergenai.

1. Kliento naršyklėje atidarykite meniu, pasirinkite DEMO dydį ir priedą, parodykite krepšelį ir checkout.
2. Įrašykite „DEMO klientas“, sintetinį `000000999`, rytojaus 12:00 ir pateikite užsakymą. Rodoma PENDING; tai dar nėra restorano patvirtinimas.
3. Kitoje naršyklės sesijoje prisijunkite kaip STAFF, atidarykite užsakymą, priimkite su 20 min. prognoze.
4. Rodykite kliento sekimą, tada PREPARING, READY ir COMPLETED bei būsenų istoriją.
5. Aiškiai pasakykite: fizinis apmokėjimas tik numatytas atsiimant; mokėjimo patvirtinimo veiksmo sistemoje nėra, todėl COMPLETED lieka UNPAID. Ši audito rasta spraga neslepiama DEMO įrašuose.
6. Parodykite išparduotą prekę, pauzę, STAFF 403 apsaugą ir ADMIN katalogo / darbo laiko / personalo formas.
7. Atsijungę nuo tinklo parodykite offline puslapį: užsakymo patvirtinimas neimituojamas, naujas užsakymas be serverio nepateikiamas.

Po demonstracijos grąžinkite pradinius testinės DB nustatymus:

```powershell
C:\xampp\php\php.exe database/demo-ordering.php off
```

Šis veiksmas atkuria prieš `on` buvusius nustatymus ir savaitės laiką; neatšaukia demonstracijos metu sukurtų mokomųjų užsakymų. Nenaudokite tikrų klientų duomenų. `storage/demo-ordering-restore.json` saugomas privatus, kol nepaleistas `off`.

## Automatinė demonstracijos patikra

`C:\xampp\php\php.exe tests/lifecycle.php` pats laikinai paruošia testinį priėmimo langą, per HTTP sukuria užsakymą, patikrina STAFF veiksmus ir sekimą, o pabaigoje atkuria nustatymus ir pašalina savo unikalius įrašus. Grąžina exit **1**, kol apmokėjimo patvirtinimas neįgyvendintas; visi kiti kelio žingsniai tikrinami ir pateikiami atskirai.

Pilno pradinės DB / kodo checkpoint atkūrimo procedūra aprašyta `database/BACKUP.md`. Audito checkpoint yra `storage/checkpoints/20261019-204157`; jo neimportuokite virš pagrindinės DB vien demonstracijai.
