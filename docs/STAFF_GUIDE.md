# Darbuotojo paskyra ir prisijungimas

## Kaip atidaryti

Vietiniame XAMPP kompiuteryje: **http://localhost/balsiu-kebabai/admin/login.php**. Svetainės apačioje taip pat yra nuoroda **Darbuotojams**.

Viešai įdiegus projektą domeno šaknyje: **https://balsiukebabai.lt/admin/login.php**. `localhost` telefone reiškia patį telefoną, todėl kompiuterio svetainės šiuo adresu telefone neatidarysite. Viešas domenas turi būti nukreiptas į serverį su įdiegtu projektu ir galiojančiu HTTPS sertifikatu.

## Kaip sukurti darbuotojo paskyrą

1. Esamas administratorius prisijungia savo paskyra.
2. Atidaro **Darbo vieta → Darbuotojų paskyros** arba viršutinę nuorodą **Darbuotojai**.
3. Įrašo unikalų vartotojo vardą ir naują 12–72 baitų slaptažodį. Lietuviškas simbolis gali užimti kelis baitus.
4. Parenka **Darbuotojas (STAFF)**, **Aktyvus: Taip** ir paspaudžia **Išsaugoti paskyrą**. ADMIN teises rinktis tik administratoriui.
5. Vartotojo vardą ir pradinį slaptažodį darbuotojui perduoda asmeniškai. Darbuotojas prisijungia tame pačiame prisijungimo puslapyje.

Viešos darbuotojų saviregistracijos nėra. Paskyrų kūrimas, teisių keitimas, išjungimas ir slaptažodžio nustatymas prieinami tik ADMIN. Pakeitus paskyrą jos ankstesnės sesijos atšaukiamos. Savo aktyvios ADMIN paskyros išjungti ar pažeminti negalima.

## Kur saugomi duomenys

Paskyros saugomos serverio MariaDB duomenų bazės `staff_users` lentelėje: vartotojo vardas, slaptažodžio maiša, rolė, aktyvumas ir sesijų versija. Atviras slaptažodis duomenų bazėje nesaugomas. Prisijungimo metu PHP patikrina slaptažodį ir sukuria serverio sesiją; naršyklė gauna HttpOnly sesijos slapuką. Paskyros ir slaptažodžiai nesaugomi programėlės `localStorage` ar Service Worker talpykloje.

Asmeniniame įrenginyje prisijungus galima priimti naršyklės / slaptažodžių tvarkyklės pasiūlymą išsaugoti prisijungimą. Tai naršyklės funkcija, ne nuolatinis prisijungimas prie sistemos. Bendrame darbo įrenginyje slaptažodžio išsaugoti nerekomenduojama. Pamiršus slaptažodį ADMIN paskyrų puslapyje nustato naują.

Sesija baigiasi po 30 minučių neveiklos arba praėjus 12 valandų nuo prisijungimo. Užsakymų puslapio veikimas nuolat tikrina sesiją, todėl darbo metu ją palaiko aktyvią iki absoliutaus limito. Baigus pamainą atsijungti per mygtuką viršuje.

## Jei nėra administratoriaus prieigos

Esamų paskyrų slaptažodžių dokumentuose ar kode ieškoti nereikia. Serverio savininkas gali naudoti jau esamą CLI įrankį `database/create-admin.php`; jis veikia tik terminale. Naują administratorių kurti be `--reset`; esamą slaptažodį keisti tik sąmoningai naudojant `--reset`. Instrukcija: `admin/README.md`. Šis UI pakeitimas esamų paskyrų ir slaptažodžių nekeičia.
