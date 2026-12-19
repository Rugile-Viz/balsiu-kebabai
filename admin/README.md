# Administravimas

Atidarykite http://localhost/balsiu-kebabai/admin/login.php.

Paskyrą sukurkite PowerShell komanda iš projekto aplanko:

```powershell
$adminSecret = Read-Host 'Naujas administratoriaus slaptažodis' -AsSecureString
$credential = New-Object System.Net.NetworkCredential('', $adminSecret)
$credential.Password | C:\xampp\php\php.exe database/create-admin.php admin --reset
Remove-Variable adminSecret, credential
```

Slaptažodis turi būti 12–72 baitų. `--reset` sąmoningai pakeičia esamos
`admin` paskyros slaptažodį; kuriant kitą naują vartotoją šio argumento nereikia.
Slaptažodis saugomas tik kaip `password_hash()` rezultatas. Ankstesnio SQL failo
komentare nurodytas `admin123` neatitinka senojo hash, todėl reikia nustatyti savo
slaptažodį. Viešo paskyrų registravimo ar slaptažodžio keitimo URL nėra.

Produktai slepiami su `is_active`, fiziškai netrinami. Nuotraukai nurodykite
esamo failo vardą iš `images` aplanko arba palikite tuščią lauką.
Užsakymų būsenos: PENDING, ACCEPTED, PREPARING, READY, COMPLETED, REJECTED,
CANCELLED, NO_SHOW. Leidžiami tik nustatyto grafo perėjimai; terminalinės būsenos
nekeičiamos. Priimant būtina 1–240 min. paruošimo prognozė. COMPLETED šiuo metu
nepatvirtina apmokėjimo: payment_status lieka UNPAID (audito rasta spraga).

Prisijungimo bandymų ribojimas veikia sesijoje ir privačiuose var failuose pagal
vartotojo vardą + IP (5 bandymai / 5 min.); slapukų išvalymas jo neapeina.
Viešo HTTPS diegimo patikra dar neatlikta. Žr. docs/POST_IMPLEMENTATION_AUDIT.md
ir docs/DEMO_GUIDE.md. Dabartinis prisijungimas naudoja staff_users, ne admins.
