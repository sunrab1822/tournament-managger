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
- Óra: közös Blade komponens Alpine.js simítással, `wire:key` kell a szerver-szinkronhoz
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
- A továbbjutás a `GameTimerService::finish()` tölcsérén automatikus (`BracketService::syncAdvancement`) — minden lezárás-útvonal (bíró, admin korrekció, auto-expiry) ezen megy át
- Döntetlennel kieséses meccs nem zárható le (`BracketService::canFinish`); lejáratkor 0:00-nál élőben marad (aranygól-logika)
- Versenyfa SVG: `BracketLayoutBuilder` (tiszta geometria, tesztelhető) + `x-bracket-tree` komponens
