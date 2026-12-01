# TenderBoard – plan projekta

Mini poslovni portal za tendere: firme se registruju, objavljuju tendere, a svi mogu da pretražuju i filtriraju listu.
Pravi se za prijavu na **eKapija Software Engineering Intern (PHP/LAMP)**, rok **27.12.2026**.

Cilj nije velika aplikacija, nego čist, siguran i dokumentovan PHP kod koji ti razumeš do poslednje linije, jer će te na razgovoru pitati o njemu.

---

## 1. Stack

- **PHP 8.2+**, bez frameworka
- **MySQL 8** (InnoDB, utf8mb4)
- **Apache** sa `.htaccess` (front controller), lokalno XAMPP/Laragon ili Docker
- **Composer** samo za PSR-4 autoload i PHPUnit
- Frontend: običan HTML + malo CSS-a (može Bootstrap preko CDN-a), bez JS frameworka

## 2. Funkcionalnosti

**Obavezno**
1. Registracija i prijava firme (email + lozinka), odjava
2. Javna lista tendera: pretraga po tekstu, filteri (kategorija, grad, samo otvoreni), sortiranje (najnoviji, rok ističe), paginacija
3. Stranica tendera sa detaljima i podacima o firmi
4. Javni profil firme sa njenim tenderima
5. Dashboard firme: „Moji tenderi“, dodavanje, izmena, brisanje, zatvaranje tendera
6. Validacija formi sa porukama o greškama na srpskom

**Ako stigneš**
7. Firme šalju ponude (bids) na tuđe tendere, vlasnik tendera vidi listu ponuda
8. Jednostavan JSON endpoint `GET /api/tenders?q=...` (pokazuje da znaš i API)

## 3. Struktura foldera

```
tenderboard/
├── public/                 # jedini folder dostupan sa weba (DocumentRoot)
│   ├── index.php           # front controller: sve rute idu ovde
│   ├── .htaccess
│   └── assets/css/app.css
├── src/
│   ├── Core/
│   │   ├── Router.php      # mapiranje METHOD + putanja → kontroler
│   │   ├── Database.php    # PDO konekcija (singleton)
│   │   ├── View.php        # renderovanje šablona + escape helper
│   │   ├── Session.php     # sesije, flash poruke
│   │   ├── Csrf.php        # CSRF tokeni za forme
│   │   └── Validator.php   # pravila: required, email, min, max, date...
│   ├── Controllers/
│   │   ├── AuthController.php
│   │   ├── TenderController.php
│   │   ├── CompanyController.php
│   │   └── DashboardController.php
│   └── Repositories/       # sav SQL je ovde, nigde drugde
│       ├── CompanyRepository.php
│       ├── TenderRepository.php
│       └── CategoryRepository.php
├── views/
│   ├── layout.php
│   ├── auth/  tenders/  companies/  dashboard/
├── config/config.php       # čita .env
├── database/
│   ├── schema.sql
│   └── seed.php            # puni bazu test podacima (npr. 20 firmi, 200 tendera)
├── tests/                  # PHPUnit
├── docs/architecture.md    # dijagram arhitekture (Mermaid)
├── .env.example
├── composer.json
└── README.md
```

## 4. Baza

Šema je u `database/schema.sql`. Tabele: `companies`, `categories`, `tenders`, a `bids` je dodatak.

Indeksi su namerno dodati za upite sa liste: `(status, deadline)`, `category_id`, `city` i FULLTEXT na `title` + `description` za pretragu. Na razgovoru umeš da objasniš zašto je svaki tu, što je direktno vezano za „basic performance tuning“ iz oglasa.

## 5. Rute

| Metod | Putanja | Šta radi | Prijava |
|---|---|---|---|
| GET | `/` | lista tendera, pretraga, filteri, paginacija | ne |
| GET | `/tenders/{id}` | detalji tendera | ne |
| GET | `/companies/{id}` | profil firme | ne |
| GET/POST | `/register` | registracija | ne |
| GET/POST | `/login` | prijava | ne |
| POST | `/logout` | odjava | da |
| GET | `/dashboard` | moji tenderi | da |
| GET/POST | `/tenders/create` | novi tender | da |
| GET/POST | `/tenders/{id}/edit` | izmena (samo vlasnik) | da |
| POST | `/tenders/{id}/delete` | brisanje (samo vlasnik) | da |
| POST | `/tenders/{id}/close` | zatvaranje (samo vlasnik) | da |

## 6. Bezbednost (ovo obavezno pomeni u README-u)

- Svi upiti preko **PDO prepared statement-a** → zaštita od SQL injection
- `password_hash()` / `password_verify()` za lozinke
- `session_regenerate_id(true)` posle prijave
- **CSRF token** na svakoj POST formi
- Sav izlaz kroz `htmlspecialchars()` (helper `e()`) → zaštita od XSS
- Provera vlasništva: firma može da menja i briše samo svoje tendere (inače 403)
- `public/` je jedini web folder, `.env` i `src/` nisu dostupni spolja

## 7. Testovi (PHPUnit)

- `Validator`: svako pravilo, ispravni i neispravni unosi, granični slučajevi
- `Router`: poklapanje putanja sa parametrima, 404 za nepostojeće
- `TenderRepository` (na test bazi): filteri, pretraga, paginacija, da zatvoreni tenderi ne ulaze u „samo otvoreni“
- Provera vlasništva: tuđi tender → zabranjeno

## 8. Dokumentacija

- **README.md**: šta je projekat, kako se pokreće (koraci), screenshot, bezbednosne mere, kratak odeljak „Kako sam koristio AI“
- **docs/architecture.md**: Mermaid dijagram toka zahteva:
  `Browser → public/index.php → Router → Controller → Repository → MySQL`, i nazad `Controller → View → HTML`

## 9. Plan po nedeljama

**Nedelja 1 (do ~8.12.)**: osnove
- Prođi osnove PHP-a (sintaksa, nizovi, klase, PDO). Sa Javom i C# ide brzo.
- Postavi projekat, Composer, `.env`, bazu iz `schema.sql`
- Router, Database, View, Session
- Registracija, prijava, odjava

**Nedelja 2 (do ~15.12.)**: srce aplikacije
- CRUD za tendere + provera vlasništva
- Lista sa pretragom, filterima, sortiranjem, paginacijom
- Profil firme, dashboard
- `seed.php` sa test podacima

**Nedelja 3 (do ~22.12.)**: kvalitet i predaja
- CSRF, validacija, poruke o greškama
- PHPUnit testovi
- README, dijagram, screenshot
- Deploy (besplatan PHP hosting, npr. InfinityFree ili sličan) da imaš live demo
- Dodaj projekat u CV i pošalji prijavu **pre 27.12.**

## 10. Prompt za Claude Code

Kopiraj u Claude Code u praznom folderu `tenderboard` (zajedno sa ovim `PLAN.md` i `database/schema.sql`):

```
Pročitaj PLAN.md i database/schema.sql. Pravimo TenderBoard, mini portal za tendere u čistom PHP 8.2 + MySQL, bez frameworka, po strukturi iz plana.

Pravila:
- Radi korak po korak, po nedeljama iz plana. Posle svakog koraka stani, objasni mi šta si napravio i zašto, i sačekaj da potvrdim pre sledećeg.
- Ja učim PHP kroz ovaj projekat (znam Javu, C# i TypeScript). Kad uvodiš nešto što je specifično za PHP, ukratko uporedi sa Javom ili C#.
- Sav SQL ide samo u Repositories, uvek preko PDO prepared statement-a.
- Sav izlaz u view-ovima kroz e() helper (htmlspecialchars).
- CSRF token na svakoj POST formi, provera vlasništva za izmenu i brisanje tendera.
- Za svaku novu klasu u Core i Repositories predloži i PHPUnit testove.
- Kod i komentari na engleskom, poruke korisniku u aplikaciji na srpskom (latinica).

Kreni od koraka 1: composer.json sa PSR-4 autoload-om i PHPUnit-om, .env.example, config/config.php, src/Core/Database.php i public/index.php sa .htaccess-om. Objasni mi kako front controller radi.
```

**Važno:** Claude Code neka piše kod, ali ti prođi kroz svaki fajl dok ga ne razumeš. Na tehničkom razgovoru eKapija će te pitati da objasniš svoj kod, na primer zašto prepared statements, kako radi tvoj router, šta radi CSRF token i zašto baš ti indeksi. Ako umeš to da objasniš, projekat ti vredi više od bilo koje rečenice u CV-ju.
