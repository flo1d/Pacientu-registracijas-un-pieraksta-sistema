# Pacientu reģistrācijas un pieraksta sistēma – prototips (PRS.LD.1.0)

Mācību prototips, kas atbilst dokumentiem PRS.PPS, PRS.PPA un PRS.SDK. Tehnoloģijas: PHP 8 (bez ietvara), PDO, MySQL/MariaDB.

## Kas darbojas, un kas ir tikai vizuāli

| Sadaļa | PPS | Statuss |
|---|---|---|
| Ārsta grafika izveide (administrators) | P2.4 | **Darbojas** – dati tiek saglabāti DB, no grafika tiek izveidoti brīvie laiki |
| Pieraksta izveide (pacients): pakalpojums → ārsts → datums → laiks → apstiprinājums | P3.1–P3.3 | **Darbojas** – brīvie laiki tiek nolasīti no DB, pieraksts saglabāts, konfliktu kontrole |
| Pieraksta atcelšana un „Mani pieraksti” / „Visi pieraksti” | P3.5, P3.6 | **Darbojas** – statuss mainās DB, laiks atkal kļūst brīvs |
| Pieteikšanās, ārsta dienas skats, noslodzes pārskats | P1.2, P3.6, P5.1 | Tikai vizuāli, **iekodēti dati** (atzīmēti „DEMONSTRĀCIJA”) |
| Paziņojumi | P4 | SMS/e-pasts aizstāts ar ierakstu datnē `logs/pazinojumi.log` |
| Pieraksta maiņa, reģistrācija, ārstu/pakalpojumu pārvaldība | P3.4, P1.1, P2.1–P2.3 | Nav realizēts (dati ievadīti ar `sql/02_seed.sql`) |

## Prasības
- PHP 8.1 vai jaunāks ar paplašinājumu `pdo_mysql` (XAMPP to nodrošina)
- MySQL vai MariaDB (XAMPP: palaidiet MySQL no vadības paneļa)

## Uzstādīšana un palaišana
1. Pārbaudiet `config/config.php` (pēc noklusējuma: serveris `127.0.0.1`, lietotājs `root`, tukša parole, DB `prs`). Ja datnes nav, nokopējiet `config/config.example.php`.
2. Izveidojiet datu bāzi un testa datus: `php bin/setup.php` (XAMPP: `C:\xampp\php\php.exe bin/setup.php`).
   Komandu var palaist atkārtoti – tā atjauno sākuma stāvokli (arī dinamiskos testa datus).
3. Palaidiet serveri: `start.bat` (Windows) vai `./start.sh`, pēc tam atveriet http://localhost:8000

## Lietošana
- **Autorizācijas nav.** Lapas augšējā rindā izvēlieties demonstrācijas lietotāju: Pacients 1, Pacients 2, Administrators vai Ārsts (demonstrācija). Lietotājs tiek nodots adreses parametrā `?as=…`, tāpēc divās pārlūka cilnēs var darboties dažādi lietotāji.
- **Ieteicamais demonstrācijas scenārijs:**
  1. Administrators → *Grafiki* → izveidojiet grafiku (piem., P. Ozols, kab. 101, rītdiena, 09:00–11:00, intervāls 20).
  2. Pacients 1 → *Jauns pieraksts* → „Ģimenes ārsta konsultācija” → P. Ozols → datums → laiks → *Apstiprināt*.
  3. Pacients 2 mēģina rezervēt to pašu laiku → paziņojums „laiks jau aizņemts”.
  4. Pacients 1 → *Mani pieraksti* → *Atcelt* → laiks atkal ir brīvs.
  5. Administrators → *Visi pieraksti* → atcelšana ar iemeslu.
- Seed dati satur arī pierakstu, kas sākas pēc 5 stundām (atcelšana tiek noraidīta – termiņš 24 h), un brīvu laiku pēc 1 stundas (netiek rādīts – minimālais termiņš 2 h).

## Struktūra
```
config/    DB savienojuma parametri
sql/       01_schema.sql (tabulas, ierobežojumi), 02_seed.sql (testa dati)
src/       Database, Config, Validator, ConflictException; Repository/, Service/, Adapter/
public/    index.php (maršrutēšana), css/
views/     lapu veidnes (layout, booking, appointments, schedule_form, login, doctor_day, report, …)
bin/       setup.php (datu bāzes sagatavošana)
logs/      pazinojumi.log (paziņojumu imitācija)
```
Trīs slāņi atbilst PPA: lapas (public, views) → servisi (src/Service) → repozitoriji (src/Repository) → MySQL.

## Atšķirības no PPS/PPA (izstrādes laikā pieņemtie lēmumi)
- Autorizācija aizstāta ar demonstrācijas lietotāja izvēli; tiesības tiek pārbaudītas pēc šīs lomas (pacients redz un atceļ tikai savus pierakstus).
- Tabulu lauku nosaukumi atbilst PPA SQL piemēriem (piem., `arsts_id`, `laiks_id`, `vizites_sakums`), nevis PPA 3.1. nodaļas sarakstiem, kuros nosaukumi atšķiras.
- Ārstu sarakstā tiek rādīti visi aktīvie ārsti, kas sniedz pakalpojumu, arī tad, ja tiem pašlaik nav brīvu laiku (PPA vaicājums rādīja tikai ārstus ar brīviem laikiem).
- Paziņojumu tabula `Pazinojumi` netiek izmantota – paziņojumi tiek ierakstīti žurnāla datnē.
- Grafikam, ja nav atzīmēta neviena nedēļas diena, laiki tiek veidoti visām dienām izvēlētajā diapazonā.
- Netiek ierobežots aktīvo pierakstu skaits uz pacientu (sk. SDK 3.4. nodaļu); saglabāts noteikums par pārklājošiem pierakstiem.
- Formām ir CSRF aizsardzība; visi SQL vaicājumi ir sagatavoti (PDO), izvade tiek ekranēta.

## Testēšana
Testpiemēri, žurnāls un problēmziņojumu veidlapas – dokumentā PRS.TST.
