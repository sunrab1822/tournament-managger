# Verseny Kezelő

Magyar nyelvű csapatmérkőzés-kezelő rendszer körmérkőzéses és egyenes kieséses versenyekhez.
Laravel 12 + Livewire 4 + Tailwind CSS 4, MariaDB adatbázis.

## Funkciók

### Három felhasználótípus

| Szerepkör | Hozzáférés |
|---|---|
| **Admin** | Bírók létrehozása/jelszó-visszaállítása, versenyek és csapatok kezelése, automatikus körmérkőzés-sorsolás, eredménykorrekció |
| **Bíró** | Mérkőzés indítása/szüneteltetése/befejezése, pontozás (+1/+2/+3/−1, egyéni pont), esemény visszavonása, eseménynapló |
| **Néző** (belépés nélkül) | Élő eredmények, versenyállás/tabella, automatikusan frissülő oldalak, kivetítő mód |

### Fő jellemzők

- **Visszaszámláló óra** szerver-oldali időbélyeggel — pontos lejárat még oldalfrissítés nélkül is; lejáratkor a meccs automatikusan lezárul
- **Esemény-alapú pontozás**: minden pont rögzül az eseménynaplóban (ki, mikor, mennyit), az eredmény innen számolódik újra — visszavonható, auditálható
- **Körmérkőzés-sorsolás** körkörös algoritmussal: páratlan csapatszámnál pihenő, opcionális oda-visszavágó
- **Beállítható pontozás** versenyenként (alapértelmezett: győzelem 3, döntetlen 1, vereség 0), döntetlen engedélyezett
- **Kivetítő mód** (`/kijelzo/{verseny}`): sötét, nagybetűs élő eredményjelző kompakt tabellával — projektorra tervezve
- Teljes magyar felület, automatikus frissítés (Livewire polling)

## Telepítés és indítás (XAMPP)

Előfeltétel: XAMPP (PHP 8.2+, MariaDB), Composer, Node.js.

```bash
cd C:\xampp\htdocs\tournament-managger
composer install
npm install
copy .env.example .env   # vagy használd a meglévő .env-t
php artisan key:generate
```

Adatbázis létrehozása (XAMPP MariaDB):

```bash
C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS tournament_manager CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
php artisan migrate --seed     # demo adatokkal együtt
npm run build
php artisan serve
```

Fejlesztés közben: `npm run dev` — így az új CSS-osztályok azonnal bekerülnek a buildbe.

## Belépési adatok (demo seeder)

| Szerepkör | E-mail | Jelszó |
|---|---|---|
| Admin | `admin@example.com` | `password` |
| Bíró | `biro@example.com` | `password` |

A nézői felület nem igényel belépést: `http://localhost:8000/`

## Oldaltérkép

| Útvonal | Leírás |
|---|---|
| `/` | Versenylista (nyilvános) |
| `/verseny/{id}` | Versenyoldal: tabella + fordulók (nyilvános) |
| `/merkozes/{id}` | Élő eredményjelző egy meccshez (nyilvános) |
| `/kijelzo/{id}` | Kivetítő mód (nyilvános) |
| `/biro` | Bírói mérkőzéslista |
| `/biro/merkozes/{id}` | Bíró vezérlőpanel |
| `/admin` | Admin áttekintés, bírók/versenyek/csapatok/meccsek kezelése |

## Használat — tipikus folyamat

1. **Admin** belép → Versenyek → új verseny (név, meccsidő percben, pontozás)
2. Csapatok felvétele a versenyhez (név, rövidítés, szín)
3. Mérkőzések → **Sorsolás generálása** — körmérkőzésnél opcionális oda-visszavágó, kiesésnél a teljes versenyfa egy gombnyomásra épül fel
4. **Bíró** belép → kiválasztja a meccset → **Mérkőzés indítása** → pontozás a nagy gombokkal → szünet/befejezés
5. **Nézők** a nyilvános oldalakon követik; a `/kijelzo/` oldal mehet a projektorra
6. Hibás eredményt az **admin** a Mérkőzések oldalon a *Korrekció* gombbal javítja (naplózva marad) — kiesésnél a továbbjutás automatikusan újraszámolódik, ha a célmeccs még nem kezdődött el

### Kieséses verseny sajátosságai

- A versenyfa legfeljebb a mérkőzések megkezdése előtt generálható újra
- Döntetlennel kieséses meccs **nem zárható le**: az óra lejártakor a meccs 0:00-nál élőben marad (hosszabbítás/aranygól), a bíró a győztes gól után fejezi be kézzel
- A még csapattal nem rendelkező meccshelyeken „továbbjutó” felirat látható; ilyen meccs nem indítható

## Tesztek

```bash
php artisan test
```

88 feature/unit teszt: szolgáltatások (óra, pontozás, sorsolás, tabella), jogosultságok, teljes bírói/admin Livewire-folyamatok.

## Technikai megjegyzések

- A `Game` modell a `matches` táblát kezeli (a `match` foglalt szó PHP-ben)
- A pontozás cachelt mezőkben tárolódik (`home_score`/`away_score`), de mindig az eseményekből számolódik újra — a korrekciók is eseményként naplózódnak
- Az óra Alpine.js-sel simítva fut a böngészőben, a szerver marad az igazság forrása
- A régi `tournament_manager` adatbázis mentése: `backup-old-tournament-manager.sql`
