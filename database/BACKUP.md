# Atsarginė kopija ir migracijos

Prieš migracijas sustabdykite užsakymų priėmimą ir padarykite kopiją. Windows PowerShell naudokite `--result-file`, kad nekistų SQL koduotė:

```powershell
C:\xampp\mysql\bin\mysqldump.exe --host=127.0.0.1 --user=backup_user -p --single-transaction --routines --triggers --result-file=C:\Backups\before-migration.sql balsiu_kebabai
C:\xampp\php\php.exe database/migrate.php
```

Produkcijoje naudokite atskirą DB vartotoją ir `-p` (slaptažodis įvedamas interaktyviai, ne komandų istorijoje). Kopiją laikykite ir už serverio ribų, su ribotomis prieigos teisėmis.

Atkūrimą pirmiausia patikrinkite **atskiroje DB**, phpMyAdmin pasirinkę ją ir Import. Kopija neturi turėti `CREATE DATABASE` / `USE` pagrindinės DB komandų. Tik sėkmingai išbandę atkurkite tikslinėje DB, sustabdę svetainę. Atkuriant esamas lenteles kopija gali jas pakeisti – nemaišykite su migracijų paleidimu.

Migracijos niekada nedropina pagrindinės DB. Jau pritaikytų migracijų nekeiskite: pridėkite naują failą. MariaDB DDL nėra transakcinis; nesėkmės atveju pirmiausia ištaisykite priežastį, tada paleiskite vykdyklę dar kartą.

Testams: `php tests/setup.php`. Atskirame PowerShell lange:

```powershell
$env:APP_ENV='test'
$env:DB_NAME='balsiu_kebabai_test'
C:\xampp\php\php.exe -S 127.0.0.1:8091 -t . tests/router.php
```

Testai atsisako veikti, jei nepavyksta patvirtinti testinio serverio aplinkos. Nenaudokite šio serverio viešam hostingui.
