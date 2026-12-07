<div align="center">

<img src="public/images/logo.webp" alt="Achylstic, League of Legends Analysis" width="420">

**Track the League of Legends accounts of your friend group, then see who is really carrying.**

Leaderboard, weekly highlights, LP history, head-to-head records and match breakdowns, built on the official Riot Games API.

![PHP](https://img.shields.io/badge/PHP-8.3+-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white)
![Alpine.js](https://img.shields.io/badge/Alpine.js-3-8BC0D0?logo=alpinedotjs&logoColor=white)
![Chart.js](https://img.shields.io/badge/Chart.js-4-FF6384?logo=chartdotjs&logoColor=white)

<img src="docs/screenshots/home.png" alt="Home page with headline numbers and the highlights of the week" width="860">

<sub>Screenshots use made-up demo players, not real accounts.</sub>

</div>

---

## Why

Riot only tells you your rank **right now**. Achylstic keeps the history for you and your friends: it checks everyone's rank every 15 minutes, stores every match in its own database, and turns that into charts and comparisons that no in-game screen gives you.

Inspired by the guild pages of [dorans.bot](https://dorans.bot) and the match pages of [deeplol.gg](https://www.deeplol.gg).

> The interface text is currently in Indonesian.

## Features

### Landing page

The home page opens with the logo over champion splash art and four headline numbers (tracked players, stored matches, hours played, total kills). Below it: a strip naming the friends who are in a game right now, three highlights of the week (climber, best single game, best pair), the top three of the leaderboard, picture tiles to every page and the latest matches.

### Leaderboard

<img src="docs/screenshots/leaderboard.png" alt="Leaderboard with weekly highlights and role coverage" width="860">

Everyone in the group ranked by tier, division and LP. Switch between Solo/Duo and Flex, see winrate and games played. A **period switch** (Hari, Minggu, Bulan, All Time) sets the LP gain, the trend line and the **Climber** (shown with the champions, lane and number of games they played in that period). Each row also has a **Form** of the last 10 ranked results as green/red dots with the current streak (W3, L2), a small **LP trend** line and a **Target** progress bar towards the rank goal. Below the table:

- **Best this week**: the standout games of the last 7 days (best-rated win, most assists in a win, most takedowns in a game, lowest-rated loss). A dropdown limits them to one game mode.
- **This week**: awards for players with at least 3 games (The Carry, One-Trick Pony, Jack of All Trades, Vision Enthusiast).
- **Role Coverage**: who mains and who fills each lane, and which lanes the group is missing.
- **Top champion grup**, **Duo terbaik** (best winrate together, at least 3 games) and **Winrate per role**.
- **When the Server Plays**: a weekday-by-hour heatmap (Indonesian time, WIB) coloured from bad days (red) to good days (green), and a per-hour bar chart of wins and losses.

The layout puts **Best this week** and **When the Server Plays** beside the table on wide screens, shows lane icons, adds **Rekor grup** (most kills, assists, damage, deaths, best score and longest win streak ever) and, under every player, a **joke** about their recent form in red, green or grey. A player's joke stays the same until they have a new match or rank change. On a phone every player becomes a card and the menu moves to the bottom.

### Weekly summary card

`/rangkuman` is a card of the last 7 days made to be screenshotted and shared: climber, best game, most LP lost, most deaths in a game and best duo, each with a joke.

### Duel

`/duel` puts two friends against each other, round by round: average score, KDA, damage per minute, CS per minute, vision per minute, winrate and, when they have met on opposite teams, their record against each other. The page ends with the points, a verdict (landslide, narrow or draw) and a joke. It counts the last 30 days or all time, can be limited to Solo/Duo, Flex or Normal Draft, needs at least 5 games per player and leaves ARAM and remakes out. The address keeps the choice, so a duel can be shared as a link. Reach it from Compare, the **Tantang** button on a player page or the phone menu.

### Tim Building

`/tim-building` helps three to five friends who are about to play. It deals a lane to each from their history (how often they play it, then how well), and shows the champions they use there with games and winrate. A click on a name moves or swaps the role; lanes set by hand stay in the shared link until **Reset role**. Pick champions (or any other one from the search) for the friends and optionally for players outside the group, and the page shows:

- **what the team lacks**: physical or magic damage, tank, engage, ranged damage and a protector for a marksman, with champions that would fill the gap
- **suggested bans**, only from the stored games: champions that beat the picks or beat these friends often (marked when they rest on few games)
- **proven combos**: picked champions that won more than they lost together (at least 2 games)

**Salin draft untuk Discord** copies the draft as text and **Salin link** keeps it in the address. ARAM and remakes do not count. Damage types and tags come from Data Dragon; the engage and protector champions are a hand-kept list in [config/draft.php](config/draft.php). The suggestions are estimates, not a promise of a win.

### Best five

`/formasi` shows groups of five friends who really played on one team at least 5 times, over all stored games without ARAM and remakes. The group with the best record is shown in full: one lane each (following what they played most together), average score, KDA and champions in those games. The next four groups are listed with their record. Winrates from few games are pulled towards 50% before ranking. Reach it from the Synergy page or the phone menu.

### Weekly challenges

`/tantangan` sets three missions every Monday (Indonesian time), taken in turn from a pool of eight, for example the highest vision score in one game or the longest win streak of the week. ARAM and remakes do not count; a player needs 3 games, or 5 for the missions based on averages, and on equal values whoever got there first is ahead. The page shows the top 3 of each mission, last week's winners with a joke and a badge board; a player page shows that player's badges. Winners are stored, so badges stay even if the rules change; the first run also fills in the last 4 weeks.

### Monthly recap

`/bulanan` tells one month of the group (Indonesian time) as cards made for screenshots, swiped on a phone: totals, MVP, biggest LP climber, champions, best duo, the wildest game, unlucky moments, the busiest and the latest-night player and the badge collector. The last finished month opens by default; any month with games can be picked. Games and hours count every mode, judging leaves ARAM out, and a card without enough data is left out. On the 1st of the month Discord gets a short note with the link.

### Matches

<img src="docs/screenshots/matches.png" alt="Match list with most played champions and roles" width="860">

Every stored game of the group, newest first and grouped by day, with each player's champion, summoner spells, keystone and secondary rune, final items, K/D/A, KDA, CS/min, kill participation, the line-up of both teams, the score and the **place by score** in that match (#1 to #10, also on the player page). The side panel adds a **Streak sekarang** list (win and lose streaks of 2 or more games) and colours the role split green and red by wins and losses. Filter by player and by game mode; the side panels show the **most played champions** and **role split** (with winrates) of that selection. Friends who played the same match are shown together in one framed group ("5 teman main bareng", blue when they won, red when they lost, violet when they faced each other), with a wider gap to the next match. Results are written as Win / Lose.

### Live

`/live` opens with a status banner (how many friends are playing, just finished or resting). A running game shows its queue, a running timer, both teams as champion loading-screen cards with the friends framed in gold, and the bans. Everybody else is grouped into just finished (30 minutes), played today (24 hours) and not seen for a while, newest first, each card with the last champion, result and mode. Riot has no "online" status, so that is all that can be known. The page refreshes itself every 30 seconds.

### Player page

The page opens with a hero: the most played champion as splash art, the profile icon framed in the rank colour, a winrate ring with the LP bar, and tags for the main lane, the running streak and challenge badges. Below it are the last ten results, the averages with a marker for the average of the group, and the top three champions as picture cards.

On wide screens the averages, performance trend, top champions, lanes and record with friends sit in a column on the right. The last 20 matches are drawn like the match history (spells, runes, items, line-ups, score and place), grouped by day and without the avatar. The player's jokes are at the top, and the season recap card shows one too. **Nemesis dan mangsa** lists up to three lane opponents (same position, met at least 3 times) the player mostly loses to and mostly beats, each list with a joke; it follows the game mode filter.

<img src="docs/screenshots/player.png" alt="Player page with LP chart and average stats" width="860">

- **LP over time** from stored rank snapshots (a line chart of the climb)
- Averages: KDA, CS/min, damage/min, gold/min and vision/min
- **Performance trend**: the last 10 games against the up to 40 games before them for KDA, CS/min, damage/min, vision/min and winrate, with the change in percent
- **Header menu**: buttons for the season recap, champion mastery, achievements and the coach; mastery, achievements and the coach open as pop-ups (`?panel=mastery`, `achievements` or `coach` opens one right away)
- **Saran Pelatih** (coach pop-up): the last 20 games with a lane, each against the opponent in the same position. Up to three weaknesses (kill participation, deaths, vision, CS, damage; at least 10% behind) with a joke and things to practise (without a weakness, a gentle "Bisa diasah" card for the number with the least to spare), one thing that is already good, and tips for the main lane. Needs 10 games; ARAM and remakes do not count, supports are not judged on CS and damage, and it follows the game mode filter. Jokes and tips are in `config/coach.php`
- **Lanes**: games, share, KDA and winrate per lane
- **Belajar** (`/belajar`): general League knowledge from Data Dragon (public, cached, Indonesian with an English fallback; the pages show a friendly note when Data Dragon is down). An encyclopedia of every champion (`/belajar/champion`, with skills, stats, story, tips and "Di grup kita"), an item dictionary (`/belajar/item`) with recipe, stats, effects, and for tricky items (Terminus, Sterak's, Zhonya's, Guardian Angel, Liandry's, Heartsteel) a plain "Cara kerjanya" box plus the champions that most often finish with the item in the stored matches (shown from 5 uses) and which friends bought it, the runes (`/belajar/rune`), and a glossary with role guide (`/belajar/panduan`). Item explanations, terms and roles are in `config/belajar.php`; numbers Data Dragon does not carry are marked, not guessed. In the header, Synergy and Compare moved under "Lainnya"
- **Seru** (`/seru`): games for the group. **Tebak champion** (`/seru/tebak`) has three riddles a day (Indonesian time, the same for everyone): a pixelated skill icon, a zoomed and blurred cut of the splash art (20x down to 3x), and step-by-step clues. Up to 6 tries, 100/80/60/40/20/10 points by the try that was right. The answer is picked from the date and the app key and only compared on the server; pictures are cut with GD on the server (`/seru/tebak/{mode}/gambar`), so the browser never gets the whole picture or a file name. No login: a friend picks their name once (cookie `seru_player`), so scores are on the honor system. Scoreboard at `/seru/tebak/papan` (week, all time, streak). Needs `php artisan migrate` (table `guess_plays`) and the PHP `gd` extension
- **Roulette tantangan** (`/seru/roulette`): rolls a champion, a role and 1 to 3 odd rules (levels Santai, Gila, Chaos) for the next game. Each part can be locked, the rest re-rolled, and the result is kept in the link (`?c=champion&r=role&a=rule numbers&l=level`) so a team can share one challenge; the last 5 rolls stay in the browser. No database. The rules, roles and levels are in `config/fun.php` (add new rules at the bottom, old links use their numbers)
- **Roda hukuman** (`/seru/roda`): an SVG wheel of funny punishments (10 in `config/fun.php`, add new ones at the bottom; links use their numbers). Pick a victim and spin; suggestions come from the stored games: the longest losing streak still going (3 or more), the most deaths and the least vision in the last 7 days (3 or more games), remakes ignored. The result is kept in the link (`?p=punishment&v=friend id`). No database
- **Kuis grup** (`/seru/kuis`): up to 10 questions a day (Indonesian time, the same for everyone) worked out from the stored games: who died, lost or played most in 7 days, best KDA, winrate, vision, CS/min, damage/min, most kills in a game and pentakills over 30 days, a friend's favourite champion, the group's most played champion, and the number of group games this week. Four options each; a question with a tie or too little data is left out, and under 5 questions there is no quiz. The questions of a day are made once and kept in the cache, so answers do not move when a match syncs later. The page only gets the right answer (with a fact) of questions already answered. 10 points per right answer, stored as mode `quiz` in `guess_plays` and counted in the Tebak scoreboard; one play per friend per day. Uses the same name picker (cookie) as Tebak champion
- **Akun member** (`/daftar`, `/masuk`, `/akun`): a friend asks for an account (username, profile name, password; limited to 5 requests per IP per hour). The account is `waiting` until an admin approves it at `/admin/anggota` (tabs Menunggu, Aktif, Nonaktif; actions Setujui, Tolak, Nonaktifkan, Aktifkan lagi). Only `approved` members can log in; the guard `member` is separate from `admin` and cannot open the admin area. Login is throttled like the admin login (5 tries per username and IP, 20 per IP, per minute) and answers the same for an unknown user and a wrong password. Only an admin links a member to a Player (one player, one account; linked players are not offered again). Password reset is by the admin, who gets a random password shown once. The profile page shows the linked player (rank, games, winrate, KDA) and lets the member change the profile name and password. Needs `php artisan migrate` (table `members`).
- **Dompet Poro Coin** (`/dompet`, members only): virtual coins, never real money. Rules live in `config/wallet.php`: 1,000 starting coins (given on approval, or at the first login of an older member), a daily bonus of 50 that grows by 10 per day in a row up to day 7 (110; a missed day resets the streak), a weekly bonus of 300 (from Monday), Tebak and Kuis points of the linked player turned into coins (1 point = 1 coin, once per play), and an emergency fund of 200 once a week when the balance is under 50. Days and weeks follow Indonesian time. Every change is one row in `coin_transactions` (amount, balance after, type, label, and a unique `ref` per member so a grant can never be paid twice) written together with `members.coins` by `App\Services\Wallet\Wallet` inside a locked transaction. The header shows the balance. Needs `php artisan migrate`.
- **Rank goal**: the admin can set a Solo/Duo target (for example Gold I); the page shows the progress, the LP to go and an estimate of the days left from the pace of the last 14 days
- **Achievements**: 13 badges computed from stored data (100 and 500 games, 10 wins in a row, a deathless win, 20 kills, 25 assists, 100 vision score, 50 games on one champion, 20 different champions, and reaching Gold, Platinum, Emerald and Diamond)
- **Champion mastery**: level and points of the top 10 champions, refreshed daily from Riot
- **Live status**: a "Sedang main" badge (also on the leaderboard) while the player is in a game
- **Season recap**: a shareable card (`/players/{id}/recap`) for the season, the last 90 or the last 30 days: games, winrate, hours played, KDA, MVP and ACE count, longest win streak, favourite champions and lane, Solo/Duo rank change, the best game and the achievements earned. Set `SEASON_START` in `.env` when a new season begins; take a screenshot of the card to share it as an image
- Top champions, recent matches (with a link to every match of the player), and the record with every friend, both on the same team and against each other
- Filter by game mode: All, Solo/Duo, Flex, Normal Draft and ARAM

### Champions

<img src="docs/screenshots/champions.png" alt="Champion table with most played, best winrate and best KDA" width="860">

What the group plays. Four splash-art **highlights** (most played, best winrate, best KDA and the champion that loses most, each with a joke; all but the first need at least 5 games), then one card per champion with its usual lane, games, winrate, KDA and the friends who play it most. Filter by **lane**, search by name, sort by games, winrate or KDA, filter by game mode, and click a card to open the build. Below, **each member's favourite champion**.

### Member builds

The **start page** has a banner with search and member filter, the three best **winning recipes** (at least 8 games), one row per champion that already shows its usual keystone, item path and spells (filter by lane, sort by games, winrate or last played), and the group's favourite items and keystones.

What the friends actually play on a champion, from their own games (never from strangers in the same matches). A champion page opens with splash art, the key numbers and member filter chips, then a **usual build** card (runes, spells, item path with the average minute, skill max order) that can be copied for Discord. Below it: **starting item, boots, first item and later items** from the match timelines (finished items only; ARAM only when that mode is chosen), the **lane opponents** mostly beaten and mostly lost to (at least 3 meetings), a **member comparison** (games, winrate, KDA, CS/min, damage/min, first item), the most used **rune pages** and **summoner spell pairs** with their winrate, the **ability order** as a level 1 to 18 table, and **Top Players**. A member who never played the champion gets a friendly page with links to widen the selection. The sample is small by nature, so the page says so and warns below 5 games. This is not a global tier list: Riot offers no global statistics, and collecting them would need tens of thousands of matches per patch.

### Synergy

<img src="docs/screenshots/duos.png" alt="Synergy page with a podium of pairs and a compatibility map" width="860">

How well every two friends do on the same team (at least 3 games together; remakes do not count). A **podium** shows the three best pairs with winrate ring, label, lanes, favourite champions and a joke, followed by the pair that plays together **most**, the one on a **win streak** and the one that **needs therapy**. The full list can be sorted by winrate, games or worst first, and a **compatibility map** colours every pair from red to green. Winrates from few games are pulled towards 50% before ranking. Filter by game mode.

### Compare 2 to 5 players

<img src="docs/screenshots/compare.png" alt="Compare page with LP chart, radar and bar charts" width="860">

LP chart of everyone in one graph, a radar chart (KDA, CS/min, damage/min, vision/min, gold/min, winrate), a metrics table, bar charts per metric, and a duo / head-to-head table. Each player keeps the same colour on every chart.

### Match page

<img src="docs/screenshots/match.png" alt="Match scoreboard with scores, MVP and ACE badges" width="860">

- Scoreboard of all 10 players with an own **score (normally 0 to 100, and more than 100 for an outstanding game)**, an **MVP** badge for the best player of the winning team and an **ACE** for the best of the losing team. MVP and ACE rows get a colour wash, a glow and a slow shimmer (it stops for people who prefer reduced motion), also in the match lists and on the player page
- Click a player to open their **build**: item purchases by minute, skill order and runes
- **Compare lane**: put each role against the same role of the other team in a radar chart and a metric table
- **Metrics**: a pop-up line chart of **gold, damage, exp and CS** of all ten players after every minute (the exp chart also shows champion levels); click a champion icon to show or hide a line
- **Lanes**: a pop-up with the five lane matchups of the game side by side
- **Performance**: a pop-up with a gold-difference chart and per-player performance of the game

<img src="docs/screenshots/lane-compare.png" alt="Lane compare pop-up with radar chart" width="640">

<img src="docs/screenshots/metrics.png" alt="Metrics pop-up with a gold chart of all players" width="640">

> The score is Achylstic's own formula, not an official Riot rating. It compares the player with the other nine on KDA, kill participation, damage, vision, gold and CS (up to 94 points), adds 6 for a win, and gives up to 30 bonus points for an absolutely outstanding game (high KDA, kill participation and damage share, or a deathless win), so the best possible score is 130.

### Admin area

A **Login Admin** button leads to a small admin area where the admin can add a friend by Riot ID (`Name#TAG`), change nicknames and hide or show players on the leaderboard. A **Sinkron sekarang** button fetches ranks, matches and timelines in the background without waiting for the schedule (it also starts by itself after adding a friend). Under **Lainnya** on each player the admin can also change the server, refresh the Riot ID after a rename, or delete the player for good (rank history and achievements go with them; the matches stay). Admin accounts are created only from the command line, there is no sign-up page.

The page opens with a banner of four health cards (scheduler, Riot API key, last manual sync, database backup; green is fine, amber or red needs a look) and a copy button for the scheduler command. Players are cards with their rank colour and most played champion, with a search box and a shown/hidden filter.

### Discord slash commands

Optional. `/leaderboard`, `/cek` (recent form against earlier games), `/rank`, `/last`, `/live`, `/duo` and `/climber` answer from the database, the first two with jokes from `config/quips.php`. Discord calls the site's interactions endpoint (every request is verified by its Ed25519 signature, so it needs the PHP `sodium` extension and a public HTTPS site), which means no bot process has to keep running. Setup, in Indonesian: [docs/DISCORD-COMMANDS.md](docs/DISCORD-COMMANDS.md).

### Discord notifications

Optional. A webhook posts a message when a match of the group ends, when someone is promoted or demoted, and on win streaks (3, 5, 7, 10, 15 and 20 games).

The match message has one card per tracked player, so players are clearly separated: profile icon and name, result, champion, lane and lane opponent, a joke, then K/D/A with KDA, CS/min with kill participation, damage with a bar, the score (with an MVP or ACE badge, otherwise the place among the ten) and the current rank for ranked games. The footer shows the mode, duration and patch; the card colour is green for a win and red for a loss.

The jokes live in [config/quips.php](config/quips.php) and can be edited freely. The most notable thing about a performance picks the kind of joke (pentakill, feeding, losing as the best player, a stomp, a win or loss streak of 3+, a very long or short game, low CS, otherwise a plain win or loss); friends in the same game get different lines, and promotions and demotions have their own. A line is only used when all of its placeholders are known, so lines with `{lp}` are skipped because the LP change of one game is not known. Pentakills are only recorded for matches fetched after the `penta_kills` column was added.

More messages:

- **New game**: "🎮 Sedang bermain" when friends start a game (one message per game, only for games that just started).
- **Achievements**: "🏅 Pencapaian baru!" when a player earns a badge (only recent ones, so the history of a new player stays quiet).

- **Weekly summary**, every Monday at 09:00 WIB: the top climber, the standout games and the awards of the past 7 days, last week's challenge winners and the new missions. Send it by hand with `php artisan discord:weekly`.
- **API key warning**: when Riot rejects the key, Discord hears about it once (not every 15 minutes) and the admin page shows a red banner until the key works again.

### Motion

Changing page sweeps the new page in (cross-document view transitions: Chrome, Edge and Safari; other browsers just change page), menu links and cards react to the pointer, and everything stays still for visitors who ask for reduced motion.

### Made for phones too

Dark theme and a responsive layout that works on a small screen. The site can be added to a phone's home screen and opens like an app: Android shows its own install dialog from **📲 Pasang di HP** in the "Lainnya" menu (long press the icon for shortcuts), and iPhone gets the steps for Safari. Nothing is stored for offline use except a "no connection" page, so numbers are never stale. Installing needs HTTPS (or localhost). Links to the site show a card with the logo when shared in Discord, WhatsApp and the like (when the site is reachable from the internet). After an update, run `php artisan migrate` to add the new columns.

<p align="center">
  <img src="docs/screenshots/mobile.png" alt="Leaderboard and match page on a phone" width="560">
</p>

## How it works

```mermaid
flowchart LR
    Riot[(Riot API)] --> Sync[Scheduled sync commands]
    Sync --> DB[(MySQL)]
    DB --> Pages[Landing, leaderboard, matches, player, compare and match pages]
    Sync -.-> Discord[Discord webhook]
    DDragon[Data Dragon CDN] -.-> Pages
```

- **Pages only read from the database.** Every call to Riot happens in background commands run by the scheduler. The one exception is the admin adding a friend, which resolves their Riot ID on the spot.
- **One gateway to Riot.** All requests go through `App\Services\Riot\RiotClient`, which stays inside the key's rate limits (20 per second and 100 per 2 minutes), waits on `429` using `Retry-After`, retries `5xx` responses and logs errors without the API key.
- **Matches never change**, so a match that is already stored is never fetched again.
- **Rank history is built by Achylstic.** A snapshot is stored only when something changed since the last one (LP, wins, losses, tier or division).
- Champion, item and rune images come from [Data Dragon](https://developer.riotgames.com/docs/lol#data-dragon), which needs no API key.

## Tech stack

| Layer | What |
|---|---|
| Backend | Laravel 13, PHP 8.3+ |
| Database | MySQL (tests run on in-memory SQLite) |
| Frontend | Blade, Tailwind CSS 4 (Vite), Alpine.js |
| Charts | Chart.js, with all data prepared in the backend |
| Jobs | Laravel Scheduler and plain Artisan commands |
| Tests | PHPUnit, with `Http::fake()` so Riot is never called for real |

## Getting started

You need PHP 8.3+, Composer, Node.js 20.19+, MySQL 8 and a free [Riot developer API key](https://developer.riotgames.com).

```bash
git clone https://github.com/NoctLeaflet/Achylstic-LoL-Web-Analytics.git
cd Achylstic-LoL-Web-Analytics

composer install
cp .env.example .env        # Windows: copy .env.example .env
php artisan key:generate
```

Open `.env` and fill in your database (`DB_*`) and your Riot key (`RIOT_API_KEY`). Set `APP_NAME=Achylstic` too if you want that name in the header. Create the empty database first, then:

```bash
php artisan migrate
npm install
npm run build
```

Add yourself and your friends, fetch their data and start the site:

```bash
php artisan players:add "Game Name" TAG --name=Nickname
php artisan riot:sync-ranks
php artisan riot:sync-matches
php artisan serve
```

Keep the scheduler running so ranks and matches stay up to date by themselves (a finished game shows up, and reaches Discord, within about 3 minutes):

```bash
php artisan schedule:work
```

On Windows, double-click `start-achylstic.bat`: it opens the website and the scheduler in two windows (keep them open, or put a shortcut to it in the Startup folder). The admin page warns in amber when the scheduler is not running.

To use the admin area, create an admin. The password is asked with hidden input and stored only as a hash:

```bash
php artisan admin:set-password your-username
```

### Try it with fake data

No Riot key yet? Seed a separate database with made-up players, ranks and matches. The seeder refuses to run on any database whose name does not end in `_demo`, so it cannot touch real data.

```bash
# create a database named achylstic_demo, point DB_DATABASE at it in .env, then:
php artisan migrate:fresh --seed --seeder=DemoDataSeeder
php artisan serve
```

### Run it on a server

For a site that stays online 24/7, follow [docs/DEPLOY.md](docs/DEPLOY.md) (Ubuntu VPS with Nginx, PHP 8.3-FPM and MySQL, in Indonesian). The `deploy/` folder has an Nginx config, a cron line for the scheduler and an update script, and `.env.production.example` is the starting point for the server's `.env`. For cPanel shared hosting without a terminal, follow [docs/DEPLOY-CPANEL.md](docs/DEPLOY-CPANEL.md) instead: `.\deploy\make-update.ps1` builds the zips to upload.

### Share it with friends

You can show your local site through a tunnel such as VS Code port forwarding (set the port visibility to **Public**) or ngrok.

- Run `npm run build` first and do not leave `npm run dev` running. The Vite dev server is only reachable from your own computer, so a friend's browser would load the page without any styling.
- The app trusts the `X-Forwarded-Proto`, `X-Forwarded-Host` and `X-Forwarded-Port` headers, so links and assets use the tunnel's `https` address instead of being blocked as mixed content.

## Configuration

| `.env` | Purpose |
|---|---|
| `SEASON_START` | First day of the current ranked season (`YYYY-MM-DD`) for the recap page. Empty means 1 January of this year. |
| `RIOT_API_KEY` | Your Riot key. Development keys expire every 24 hours, and an expired key shows a clear "API key kedaluwarsa/invalid" message instead of failing silently. |
| `RIOT_PLATFORM` | Default server for summoner and league data, for example `sg2`, `ph2`, `th2`, `tw2` or `vn2`. |
| `RIOT_REGION` | Routing for match data, for example `sea`. |
| `RIOT_ACCOUNT_REGION` | Routing for Riot ID lookups, for example `asia`. |
| `DISCORD_WEBHOOK_URL` | Optional Discord webhook. Leave it empty to turn notifications off. |

Which game modes are fetched is set in `config/services.php` (`riot.tracked_queues`). The default is Solo/Duo, Flex, Normal Draft and ARAM. Add `480` for Swiftplay, at the cost of one extra request per player per sync. ARAM Mayhem (`2400`) is left out because Riot returned no Mayhem games for any player when it was checked; add it to the list if Riot starts returning them.

## Commands

| Command | What it does | Scheduled |
|---|---|---|
| `players:add {gameName} {tagLine} {--name=} {--platform=}` | Adds a player by Riot ID | |
| `riot:sync-ranks` | Stores a rank snapshot for every active player when something changed | every 15 min |
| `riot:sync-matches {--count=20} {--quick}` | Fetches new matches, and details only for matches not stored yet. `--quick` first asks for the 5 newest ids (one request per player) and only does the full pass when something is new | full every 30 min, quick every 3 min |
| `riot:sync-timelines {--limit=30}` | Fetches item purchases, skill order and the per-minute gold, damage, exp and CS for stored matches (use `--limit=200` to catch up after an update) | at :15 and :45 |
| `players:relink {--dry-run}` | Looks up every player's PUUID again from their Riot ID. Needed after switching to a Riot API key from another application, because PUUIDs are tied to the key (symptom: HTTP 400 on every player) | |
| `riot:sync-live` | Checks which active players are in a game right now and announces new games in Discord | every 2 min |
| `riot:sync-mastery` | Fetches the top 10 champion masteries of every active player | daily 04:00 |
| `riot:sync-all` | Runs ranks, matches, timelines and mastery one after another (what the admin "Sinkron sekarang" button starts); a mastery failure does not fail the rest | |
| `db:backup` | Dumps the database to a compressed file in `storage/app/backups` and keeps the newest 14 | nightly 03:30 |
| `discord:test` | Sends a test message to the configured webhook | |
| `discord:register-commands` | Registers the bot's slash commands at Discord (again after they change) | |
| `discord:weekly` | Sends the weekly summary to the webhook | Mondays 09:00 WIB |
| `discord:monthly` | Tells Discord that last month's recap is ready | 1st of the month 09:00 WIB |
| `challenges:close {--weeks=4}` | Stores the winners of finished weekly challenges that are not stored yet | daily 08:30 WIB |
| `admin:set-password {username}` | Creates an admin or changes their password | |

## Discord webhook

1. In your Discord server open **Server Settings, Integrations, Webhooks** and create a webhook.
2. Put its URL in `DISCORD_WEBHOOK_URL` in `.env`.
3. Check it with `php artisan discord:test`.

A match is announced once, only if it ended within the last 3 hours, so adding a new player never floods the channel with their history. Messages cannot ping anyone.

## Security

- The Riot key lives only in `.env` and is read through `config('services.riot.key')`. It is never sent to the browser, written to logs or returned in JSON.
- The Discord webhook URL contains a secret token. Treat it like a password.
- `.env` is git-ignored, and `.env.example` ships with empty values.
- The admin login is throttled, sessions are regenerated on login, and passwords are stored as bcrypt hashes. Use a strong password and never share it in public.

## Tests

```bash
php artisan test
vendor/bin/pint --test      # code style
```

The suite has 470+ tests and runs on in-memory SQLite (the `pdo_sqlite` PHP extension must be enabled). The Riot API is always faked, so tests never use your real key.

## Project layout

```text
app/
├── Console/Commands/        players:add, riot:sync-*, discord:test, admin:set-password
├── Http/Controllers/        thin controllers (+ Admin/ for the admin area)
├── Services/
│   ├── Riot/                RiotClient, account, league, match and Data Dragon services
│   ├── Stats/               leaderboard, KDA and per-minute stats, duo / head-to-head, match score,
│   │                        weekly highlights, role coverage, match metrics, performance trend
│   ├── Achievements/        badge catalogue and the tracker that finds and announces new ones
│   ├── Sync/                background runner and status of the admin "sync now" button
│   ├── Players/             PlayerRegistrar (shared by the command and the admin page)
│   └── Discord/             webhook client and message builders
├── Events/ + Listeners/     match recorded, rank changed
└── Models/                  Player, RankSnapshot, GameMatch, MatchParticipant, Admin
resources/views/             Blade pages and components
routes/                      web routes and the sync schedule
```

## Not planned

Champion tier lists, global builds and rune stats, betting, public user accounts, and support for more than one group.

## Legal

Achylstic isn't endorsed by Riot Games and doesn't reflect the views or opinions of Riot Games or anyone officially involved in producing or managing Riot Games properties. Riot Games, and all associated properties are trademarks or registered trademarks of Riot Games, Inc.
