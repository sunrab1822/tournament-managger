# Verseny Kezelő — projekt-tudás

## Környezet
- XAMPP Windows: PHP 8.2.4 (`C:\xampp\php`), MariaDB 10.4, Node 24
- Laravel 12 (a 13 PHP 8.3-at kérne), Livewire 4.4 + Volt, Flux 2.22 free, Tailwind 4
- DB: `tournament_manager`, user `root`, jelszó nélkül. Régi mentés: `backup-old-tournament-manager.sql`

## Parancsok
- Tesztek: `php artisan test` (sqlite in-memory, ~30 mp; első kérés lassú a bcrypt miatt)
- Build: `npm run build` — FONTOS: Tailwind 4 build-time scan, új CSS-osztály blade-be írása után újra kell buildelni, különben hiányzik a stílus! Fejlesztéshez `npm run dev`.
- Szerver: `php artisan serve`
- Demo seed: `php artisan migrate:fresh --seed`

## Architektúra
- `Game` modell → `matches` tábla (a `match` foglalt szó). MatchEvent.game-nek a FK oszlop neve `match_id`!
- Szolgáltatások `app/Services/`: GameTimerService (ceil() kerekítés kell!), ScoringService (esemény-alapú, undone_at), RoundRobinGenerator (körkörös), StandingsCalculator
- Livewire 4 full-page komponensek: `#[Layout('components.layouts.app')]` attribútum KÖTELEZŐ osztály- és Volt-komponenseken is, `use Livewire\Attributes\Layout;` importtal
- Óra: közös Blade komponens Alpine.js simítással, `wire:key` kell a szerver-szinkronhoz; lejárat után negatívba számol, a mérkőzés NEM zárul automatikusan
- Regisztráció szándékosan TILTVA (route nincs, komponens törölve) — a regisztrációs starter-tesztek is törölve

## Csapdák
- Bash heredoc NÉHA csonkol/csonkolhat Blade fájlokat — view-kat a write tool-lal írj, vagy ellenőrizd a fájlvéget
- Volt login teszt: `Volt::test('auth.login')`, nem POST
- Első kérés oldalanként lassú (Blade-fordítás 5-20 mp), utána gyors — ez normális

## Windows / Defender rename-hiba
- Tünet: `rename(...views\*.tmp, ...views/*.php): A hozzáférés megtagadva (code: 5)` — a Windows Defender zárolja a frissen írt .tmp fájlt, amikor a Blade atomi átnevezést végez.
- Megoldás a projektben: `php artisan view:cache` AKTÍV — minden view előre le van fordítva, így runtime nincs rename-versenyhelyzet.
- FONTOS: blade-fájl módosítása után újra kell futtatni: `php artisan view:cache` (különben a régi fordítás marad érvényben!)
- Végleges megoldás (admin PowerShell, a felhasználó futtathatja): `Add-MpPreference -ExclusionPath 'C:\xampp\htdocs\tournament-managger'`
- Ha vissza akarod állítani a dev-viselkedést: `php artisan view:clear`

## Mobilos vizuális ellenőrzés (puppeteer)
- A bírói felület mobil-first: csak +1/−1 gombok, `h-[42dvh]` panelek, wake lock, `touch-action: manipulation`
- Ellenőrzés böngésző nélkül is: `/tmp/pptr` puppeteer-core + rendszer-Chrome (`C:\Program Files\Google\Chrome\Application\chrome.exe`), `userDataDir` kell külön, különben nem indul
- Auth-hoz ideiglenes dev-login route (teszt után töröld!), adatbázis: `DB_CONNECTION=sqlite DB_DATABASE=<abszolút út> php artisan serve` külön sqlite fájllal — így a MySQL adatok érintetlenek
- Telefonos nézet: `page.setViewport({width: 390, height: 844, isMobile: true, hasTouch: true})` — `isMobile` nélkül a viewport-meta nem érvényesül!

## Kieséses versenyek (knockout) — fontos szabályok

- A kieséses meccseken `home_team_id`/`away_team_id` **nullable** — a nézetekben SOHA ne használd a `$game->homeTeam->...` direkt hivatkozást, helyette `$game->sideLabel('home'|'away')` (a csapat nevét vagy „továbbjutó"-t ad)
- A továbbjutás a `GameTimerService::finish()` tölcsérén automatikus (`BracketService::syncAdvancement`) — a lezárás csak kézi (bírói) jóváhagyással történik
- Döntetlennel kieséses meccs nem zárható le (`BracketService::canFinish`); lejárat után minden meccs élőben marad és negatívba számol (aranygól-logika)
- Versenyfa SVG: `BracketLayoutBuilder` (tiszta geometria, tesztelhető) + `x-bracket-tree` komponens

## Docker

- `Dockerfile` multi-stage: vendor (php:8.4-cli + composer bináris) → assets (node:22-bookworm-slim) → runtime (php:8.4-apache). A vendor stage azért ugyanolyan PHP-verziójú, mint a runtime, hogy a platform-check pontos legyen
- **A vendor/ KÖTELEZŐ a vite-buildhez**: a Tailwind 4 scan a `vendor/livewire/flux` blade-jeit is olvassa (`@source` az app.css-ben) — a composer-install ezért az assets stage-ben is kell
- `.dockerignore` kritikus része: `bootstrap/cache/*.php` + `storage/framework/*` + `storage/logs/*` — a Windowsos host dev-cache-e (pail-es packages.php, lefordított view-k) corruptálja az image-et, ha becsúszik ("Class Laravel\Pail\PailServiceProvider not found")
- Entrypoint (`docker/entrypoint.sh`): sqlite default ha nincs DB_CONNECTION; APP_KEY ephemeral ha hiányzik; mysql tcp-várakozás; `runuser -u www-data` futtatja az artisan parancsokat (ne root — különben a www-data nem tudja írni a laravel.log-ot!); config/route/view cache + migrate --force + opcionális SEED_DEMO=true db:seed
- MariaDB compose-ban: 10.11 (10.4 EOL, de kompatibilis); healthcheck.sh-val
- **PORT-CSAPDA Windows-on**: a 8080-on már fut egy `php artisan serve` (IPv6 ::1-en!), a `localhost` feloldás miatt a host-curl a DEV-szervert éri el, nem a konténert → ezért a compose `APP_PORT` alapból **8090**. Tünet: `X-Powered-By: PHP/8.2.4` fejléc docker helyett (a konténer 8.4.28)
- Ellenőrzés hostról: `curl http://127.0.0.1:8090/` — 200 + `X-Powered-By: PHP/8.4.28` kell
- Image ~800 MB (php-apache bookworm base); dev-csomagok nincsenek benne (--no-dev)
- Docker Desktop nem mindig fut — ha `npipe` hiba jön: `Start-Process 'C:\Program Files\Docker\Docker\Docker Desktop.exe'`, aztán várni 30-90 mp-et az engine-re

## Docker production (APP_URL / proxy)

- A compose **nem `${APP_URL}`-t használ**, hanem `${PUBLIC_URL}`-t: a compose a projekt `.env`-jéből is feloldja a változókat, abban pedig a XAMPP-dev `APP_URL=http://localhost` van — kollízió volt (docker compose config-gal ellenőrizhető)
- Trusted proxies: `bootstrap/app.php`-ban `TRUSTED_PROXIES` env-re vezérelve (`*` vagy CIDR-lista) — reverse proxy/HTTPS-termináció esetén KÖTELEZŐ, különben http-s URL-ek generálódnak (mixed content, Livewire is elszáll). Headers: FOR|HOST|PORT|PROTO explicit megadva
- Tesztelése curl-lel: `curl -H "X-Forwarded-Proto: https" -H "X-Forwarded-Host: valami.hu" http://127.0.0.1:8090/` — a generált asset-URL-eknek a forwardolt címet kell tükrözniük
- A bootstrap/app.php az image-be van égetve → ilyen jellegű változás újrabuildet igényel (`docker compose up -d --build`); a puszta env-varos config (APP_URL stb.) NEM, mert a config induláskor cache-lődik
