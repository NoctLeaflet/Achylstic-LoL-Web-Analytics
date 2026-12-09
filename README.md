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
- **Player tags** (right of the mode filter): every one of 28 tags the player earned (they wrap onto more rows), such as Vision Focused, Generalist or Puasa Objective; the season recap card lists them too; hover or tap one to see the numbers behind it. They come from the last 20 Summoner's Rift games (at least 10), and "top or bottom 25%" is measured against the same role in the stored matches. Names and colours are in `config/player-tags.php`, the rules in `App\Services\Stats\PlayerTags`
- Averages: KDA, CS/min, damage/min, gold/min and vision/min
- **Performance trend**: the last 10 games against the up to 40 games before them for KDA, CS/min, damage/min, vision/min and winrate, with the change in percent
- **Header menu**: buttons for the season recap, champion mastery, achievements and the coach; mastery, achievements and the coach open as pop-ups (`?panel=mastery`, `achievements` or `coach` opens one right away)
- **Saran Pelatih** (coach pop-up): the last 20 games with a lane, each against the opponent in the same position. Up to three weaknesses (kill participation, deaths, vision, CS, damage; at least 10% behind) with a joke and things to practise (without a weakness, a gentle "Bisa diasah" card for the number with the least to spare), one thing that is already good, and tips for the main lane. Needs 10 games; ARAM and remakes do not count, supports are not judged on CS and damage, and it follows the game mode filter. Jokes and tips are in `config/coach.php`
- **Lanes**: games, share, KDA and winrate per lane
- **Belajar** (`/belajar`): general League knowledge from Data Dragon (public, cached, Indonesian with an English fallback; the pages show a friendly note when Data Dragon is down). An encyclopedia of every champion (`/belajar/champion`, with skills, stats, story, tips and "Di grup kita"), an item dictionary (`/belajar/item`) with recipe, stats, effects, and for tricky items (Terminus, Sterak's, Zhonya's, Guardian Angel, Liandry's, Heartsteel) a plain "Cara kerjanya" box plus the champions that most often finish with the item in the stored matches (shown from 5 uses) and which friends bought it, the runes (`/belajar/rune`), and a glossary with role guide (`/belajar/panduan`). Item explanations, terms and roles are in `config/belajar.php`; numbers Data Dragon does not carry are marked, not guessed. In the header, Synergy and Compare moved under "Lainnya"
- **Seru** (`/seru`): games for the group. **Tebak champion** (`/seru/tebak`) has three riddles a day (Indonesian time, the same for everyone): a pixelated skill icon, a zoomed and blurred cut of the splash art (20x down to 3x), and step-by-step clues. Up to 6 tries, 100/80/60/40/20/10 points by the try that was right. The answer is picked from the date and the app key and only compared on the server; pictures are cut with GD on the server (`/seru/tebak/{mode}/gambar`), so the browser never gets the whole picture or a file name. No login: a friend picks their name once (cookie `seru_player`), so scores are on the honor system. Scoreboard at `/seru/tebak/papan` (week, all time, streak). Needs `php artisan migrate` (table `guess_plays`) and the PHP `gd` extension
- **Roulette tantangan** (`/seru/roulette`): rolls a champion, a role and 1 to 3 odd rules (levels Santai, Gila, Chaos) for the next game. Each part can be locked, the rest re-rolled, and the result is kept in the link (`?c=champion&r=role&a=rule numbers&l=level`) so a team can share one challenge; the last 5 rolls stay in the browser. No database. The rules, roles and levels are in `config/fun.php` (add new rules at the bottom, old links use their numbers)
- **Roda hadiah** (`/seru/roda`; prizes and weights in `config/prize_wheel.php`, logic in `App\Services\Fun\PrizeWheel`; it replaced the punishment wheel): one free spin per member per day (Indonesian time). The server draws the prize by weight (10 to 300 coins, 8 slices, average about 34, below the daily bonus) and pays it through the wallet (type `wheel`, ref `wheel:{date}`, so a member cannot win twice a day), the page only animates it (POST `/seru/roda/putar`, members only). The page lists the prizes with their chances, the latest wins of everyone, a countdown to the next spin, and opens stopped on today's prize. Guests see the wheel and a login prompt; the Seru card shows "1 putaran gratis" while a member has not spun. No new table.
- **Kuis grup** (`/seru/kuis`): up to 10 questions a day (Indonesian time, the same for everyone) worked out from the stored games: who died, lost or played most in 7 days, best KDA, winrate, vision, CS/min, damage/min, most kills in a game and pentakills over 30 days, a friend's favourite champion, the group's most played champion, and the number of group games this week. Four options each; a question with a tie or too little data is left out, and under 5 questions there is no quiz. The questions of a day are made once and kept in the cache, so answers do not move when a match syncs later. The page only gets the right answer (with a fact) of questions already answered. 10 points per right answer, stored as mode `quiz` in `guess_plays` and counted in the Tebak scoreboard; one play per friend per day. Uses the same name picker (cookie) as Tebak champion
- **Akun member** (`/daftar`, `/masuk`, `/akun`): a friend asks for an account (username, profile name, password; limited to 5 requests per IP per hour). The account is `waiting` until an admin approves it at `/admin/anggota` (tabs Menunggu, Aktif, Nonaktif; actions Setujui, Tolak, Nonaktifkan, Aktifkan lagi). Only `approved` members can log in; the guard `member` is separate from `admin` and cannot open the admin area. Login is throttled like the admin login (5 tries per username and IP, 20 per IP, per minute) and answers the same for an unknown user and a wrong password. Only an admin links a member to a Player (one player, one account; linked players are not offered again). Password reset is by the admin, who gets a random password shown once. The profile page shows the linked player (rank, games, winrate, KDA) and lets the member change the profile name and password. Needs `php artisan migrate` (table `members`).
- **Dompet Poro Coin** (`/dompet`, members only): virtual coins, never real money. Rules live in `config/wallet.php`: 1,000 starting coins (given on approval, or at the first login of an older member), a daily bonus of 50 that grows by 10 per day in a row up to day 7 (110; a missed day resets the streak), a weekly bonus of 300 (from Monday), Tebak and Kuis points of the linked player turned into coins (1 point = 1 coin, once per play), and an emergency fund of 200 once a week when the balance is under 50. Days and weeks follow Indonesian time. Every change is one row in `coin_transactions` (amount, balance after, type, label, and a unique `ref` per member so a grant can never be paid twice) written together with `members.coins` by `App\Services\Wallet\Wallet` inside a locked transaction. The header shows the balance. Needs `php artisan migrate`.
- **Taruhan teman** (button and popup on `/live`, members only; rules in `config/betting.php`): a member bets Poro Coin on whether a friend wins or loses the game running right now. Betting is open until minute 8 of the game (`live_games.started_at`), at least 50 coins, no upper limit besides the balance, one bet per member per game; the stake leaves the wallet at once. There is one market per match: friends in the same game share one card (friends against each other bet "X wins" or "Y wins"). The system is the opponent of every bet at odds made from the friends' winrate over their last 20 games (`(1 - 5%) / chance`, between 1.2x and 4x; fewer games pull the chance towards 50%), locked when the bet is placed (`bets.odds`), so other bets never change what a bet pays. A won bet pays stake x odds, a lost one loses the stake. The finished match is found by its id (`{PLATFORM}_{game_id}`, the same id the stored match gets), so `bets:settle` (every minute, also closes betting) pays the bets once the sync stored the match; a remake, or a game that never shows up within 24 hours, refunds the stake. A member linked to a player in the game cannot bet on the loss of their own team (or on the win of the other team); betting on their own win is allowed. The popup has the tabs Pasang, Taruhanku, Peringkat (net profit of the week) and Cara main (what odds are and every rule, with the numbers read from the config; it opens even without a running game); the Live page does not reload itself while the popup is open. Bets are rows of `bets`, coins move through the same ledger as the wallet (types `bet`, `bet_refund`, `bet_win`). Needs `php artisan migrate`.
- **Hadiah main:** member yang akunnya tertaut (termasuk akun tambahan) otomatis dapat Poro Coin untuk tiap game: 50 koin karena main, ditambah 250 jika menang atau 50 jika kalah. Remake tidak dihitung, hanya game 24 jam terakhir, dan tiap game dibayar sekali (`coins:match-rewards` tiap 5 menit, angka di `config/wallet.php`).
- **Wilayah Runeterra** (`/wilayah`, duels at `/wilayah/{region}/duel`; buying and attacking for members linked to a player; all numbers in `config/regions.php`): twelve regions with a banner each, bought with Poro Coin (one owner per region; the next region costs +25% per region already owned). Each region pays weekly income (claim it with "Klaim semua"; it piles up for 14 days at most), can be upgraded to level 5 (+20% income per level) and given a fortress up to level 3 (+2 defense points per level). Taking a region goes through a **Duel Performa**: the challenger pays a fee (10% of the price, gone) and a deposit (40%, held), and for 7 days the average match score (the MVP/ACE score) of both linked players is compared over Solo/Duo, Flex and Normal games (ARAM and remakes excluded, at least 5 games each). The challenger must beat the owner score plus the fortress points; a tie or too few games means the owner wins. If the challenger wins the region moves over (fortress resets, the old owner gets the accrued income plus the deposit); if the owner wins the deposit goes back, half of the fee goes to the owner and the region gets a 3-day shield. One attack per challenger per 7 days. `regions:settle` runs every 10 minutes. To use your own art, drop `public/images/regions/{key}.webp` (or .jpg/.png; keys demacia, noxus, ionia, piltover, zaun, shurima, freljord, bilgewater, targon, shadow-isles, bandle-city, ixtal); otherwise a champion splash from Data Dragon is shown. Needs `php artisan migrate`.
- **Akun terhubung** (`/akun`, `/seru/tebak`, `/seru/kuis`): a logged-in member whose account is linked to an active player plays Tebak and Kuis as that player automatically (the account wins over the name cookie); guests and unlinked members still pick a name, with a hint to log in. `/akun` is a personal dashboard: the linked player with rank and stats, Poro Coin, the daily-bonus streak, Tebak and Kuis points of the week, income of the regions, what was played today, running and recent bets with the week's net result, regions (with duel warnings), and the last five coin transactions; the name and password settings sit in a fold-out at the bottom. Data is gathered by `App\Services\Member\Dashboard`. No migration.
- **Toko** (`/toko`, members only; items and prices in `config/shop.php`): titles and avatar frames bought once with Poro Coin (rarity common to legendary; some need a condition checked at purchase: regions owned, won bets, daily-bonus streak, rank tier). One title and one frame can be equipped; the free defaults show nothing next to names. Eight **weekly titles** are not sold: winning a weekly challenge (a stored `challenge_wins` row of the linked player) unlocks the title of that mission for good. The equipped title and frame show in the header, the dashboard, region owners and the bettors list of the Live popup (components `x-member-title` and `x-member-avatar`). Purely cosmetic. Bought items are rows of `member_items`, the equipped ones are `members.title_key` and `frame_key`. Needs `php artisan migrate`.
- **Prediksi mingguan** (popup on `/leaderboard` and `/seru`; rules in `config/predictions.php`): a member guesses who becomes the climber of the week (biggest LP gain of Solo/Duo, Flex when nobody gained there; same calculation as `ClimberOfTheWeek`). Free to play. A week runs Monday to Sunday in Indonesian time and guesses stay open until Tuesday 23:59 (changeable until then, picking yourself is allowed). A right guess pays 300 coins, +150 when the winner was chosen by less than 25% of the guesses; ties make every tied player a winner; no gain means no winner. The spread of the guesses is hidden until they close. `predictions:settle` (hourly, database only) settles finished weeks once and pays through the wallet ledger (type `prediction`, ref `predict:{id}`). Tabs: Tebak, Sebaran, Hasil & papan (right guesses and current run). Tables `weekly_predictions` and `prediction_weeks`. Needs `php artisan migrate`.
- **Misi** (button Misi hari ini on /akun, popup with tabs Harian and Mingguan; rules in config/missions.php, logic in App\Services\Missions\Missions): 3 daily missions (reset 00:00 WIB) and 3 weekly missions (Monday to Sunday) taken from pools, moving on through the list each period. Progress is counted from existing data (games and wins in the configured queues without remakes, Tebak and Kuis plays, bets, regions, the weekly prediction, the daily bonus); missions that need a linked player are left out for members without one. A reward is claimed with a button (POST /misi/klaim) and is lost when the period ends; completing all three opens a chest (+50 daily, +200 weekly). Claims are idempotent through mission_claims (unique member, mission, period) and the wallet ledger (type mission, ref mission:{key}:{period}). A red badge counts rewards waiting. Table mission_claims. Needs php artisan migrate.
- **Kirim koin** (button `Kirim koin` on `/dompet`, popup with tabs Kirim and Riwayat kirim; rules in `config/transfers.php`, logic in `App\Services\Wallet\Transfers`): a member sends Poro Coin to another approved member (POST `/dompet/kirim`). Minimum 10, at most 500 per day (Indonesian time, counted from the sender's ledger under the sender's row lock), no fee, optional note of 60 characters, never to yourself, balance cannot go negative. Both sides are written to the ledger in one transaction (types `transfer_out` and `transfer_in`, refs `send:{uuid}` and `recv:{uuid}`). No new table.
- **Lencana** (section on `/akun`; list and targets in `config/badges.php`, logic in `App\Services\Member\Badges`): 8 permanent achievement badges (won bets, longest daily bonus run, games, regions owned, claimed missions, right predictions, coins sent, Tebak/Kuis plays). Progress is counted from existing data; opening the dashboard awards what was reached and saves it in `member_badges` (unique member and badge), so a badge stays even if the number drops later. A banner shows badges earned just now. No coins, only pride. The prediction board shows the badge count of each member. Table `member_badges`. Needs `php artisan migrate`.
- **Peringkat member** (`/peringkat`, in the menu under Lainnya; logic in `App\Services\Member\MemberRanking`): public ranking of approved members with tabs Kekayaan (coins now), Naik minggu ini (net coins since Monday 00:00 WIB, the start gift not counted) and Lencana (badge count, ties by coins). A podium for the top three, then a list with regions, badges and the daily bonus streak; the logged-in member is highlighted. Reads existing data only, no new table.
- **Event mingguan** (banner on `/akun` and a third tab "Event" in the Misi popup; `config/events.php`, logic in `App\Services\Missions\Missions::event()`): the week runs Monday to Sunday, Indonesian time. Every week has two personal missions (`always`): win 2 games with a champion drawn at random from all champions (kept in the cache for the week) and win 5 games in a lane that differs per member and changes each week; both count Solo/Duo, Flex and Normal Draft. On top of them one themed event runs, rotating between Tebak and Penaruh; while it runs the reward of every daily and weekly mission is multiplied (chests are not). Game missions (daily, weekly and event) count every account of the member, the extra ones too; Tebak and Kuis stay with the main account. Claimed with POST `/misi/klaim` (scope `event`, mission key `ev:{key}`, stored in `mission_claims` with the weekly period). Missions that need games are absent for members without a linked player. ARAM Mayhem cannot be used: Riot does not give its matches to the API. No new table.
- **Profil anggota** (`/anggota` and `/anggota/{username}`, `App\Services\Member\Showcase`; menu Lainnya > Anggota, and the names on `/peringkat` and `/wilayah`): approved members see each other's equipped banner, gacha collection (banners and icons, rarest first, without the free starter icons), badges, regions and finished-bet record. Only for logged-in members. Coins, coin history, missions and open bets stay private, and looking at somebody awards them no badge. No new table.
- **Champion vs level sendiri** (button on the player page, pop-up `champlevel`, `?panel=champlevel` opens it; logic in `App\Services\Stats\ChampionForm`, chart in `resources/js/charts.js` as `champLevel`): a bubble chart with one bubble per champion, drawn as its portrait. X is the number of games, Y the winrate on that champion, and a dashed line marks the winrate over all games ("level sendiri"). Colour compares the champion with the player's other champions: green is 3 or more points above, red 3 or more below. Bubbles that would overlap are pushed apart and each name tag sits beside its bubble. The pop-up has its own mode choice (Semua game, Ranked + Normal, ARAM with Mayhem; only modes with games appear) and a minimum of 3, 5 or 10 games (champions under 3 games are never sent), lists the three best and worst gaps and a one-line summary. Remakes are left out. Idea from a leaguerecords.com chart. No new table.
- **Profil member dan ikon profil** (`/akun`; logic in `App\Services\Member\Avatars`, picker in `member/_avatar-picker`, pop-ups `member/_settings` and `member/_avatar-picker`): the profile has a hero card (avatar with the equipped frame, name, title, shortcuts to Toko, Dompet, Peringkat and the region map) and a gear that opens the account settings pop-up (tabs Profil and Password, ikon, Keluar). The pencil on the avatar opens the picture picker: a Data Dragon profile icon (newest first, search by number, 48 per page) or a champion with a skin tile. The choice is checked against Data Dragon's own lists and stored as `members.avatar_type` and `avatar_ref`; `x-member-avatar` shows the picture everywhere (navbar, shop, ranking, regions), with the letter as fallback. The shop has a "Kembali ke profil" button. Columns on `members`. Needs `php artisan migrate`.
- **Navbar dan Belajar dirapikan** (`resources/views/layouts/app.blade.php`, `partials/mobile-nav`, `learn/*`): the header keeps Leaderboard, Live, Matches, Belajar, Seru and a "Lainnya" menu in two groups (Alat: Tim Building, Build, Compare, Synergy; Komunitas: Wilayah, Peringkat); a member sees the coin pill and an account menu (Profil, Dompet, Toko, Peringkat, Keluar), a guest sees Masuk and Daftar, and "Login Admin" is a link in the footer (a logged-in admin sees "Admin" in the header). The phone bar is Rank, Live, Belajar, Seru, Lainnya with the sheet grouped in two columns. The "Champion" menu entry is gone: `/champions` ("Champion grup", the group statistics and each member's favourites) stays at the same address as the second part of Belajar > Champion, with a switch Ensiklopedia / Champion grup. The encyclopedia has a champion-of-the-day banner, role chips with counts and square tiles with a difficulty bar. Belajar > Panduan has a card per role that opens a pop-up (tugas utama, awal/tengah/akhir, champion untuk pemula, kesalahan, tips; text in `config/belajar.php` under `roles`) and a search box for the terms. Belajar > Item opens no item until one is chosen. No migration.
- **Bank Poro** (stage 31; `/dompet` for members, `/admin/bank` for the admin; rules in `config/bank.php`, logic in `App\Services\Wallet\Loans`): a member asks for a loan of 100 to 2,500 coins with a term of 1 to 7 days, flat 5% interest (borrow 1,000, repay 1,050), and the admin approves or rejects it; the deadline counts from the approval. One request or active loan per member. At the deadline `php artisan loans:settle` (every minute) takes the full amount from the balance, no installments. When the balance cannot cover it the balance goes negative (the columns `members.coins` and `coin_transactions.balance_after` are now signed; only the bank may do this, through `Wallet::add(..., allowNegative: true)`), waiting region income is paid first, and regions are seized only as needed: the cheapest single region whose base price covers the shortfall, otherwise the dearest first until covered; the value goes to the balance, the region returns to neutral, and a region under an active duel is left alone. While the balance is negative every spend is refused (shop, bets, regions, transfers) but earning (daily and weekly bonus, wheel, missions, points) still works; sending coins is locked while a loan is active; a new loan needs a balance of zero or more. The member with the biggest debt (active loan plus negative balance) carries the title **Penghoetang** (component `x-debtor-tag` on wallet, profile, shop and ranking). Ledger types: `loan`, `loan_repay`, `loan_seize` and `admin_grant` (coins given by the admin with a note). The admin area now has three sections, Player, Member and Bank (summary of coins in circulation and debt, loan requests, running loans, negative balances, manual coin grant). Needs `php artisan migrate --force` (table `loans` and signed balance columns) and `view:clear`; the cron every minute already runs the new command.
- **Kabar Bank Poro di Discord** (stage 32; `php artisan discord:bank`, scheduled Mondays 09:05 Indonesian time, after the weekly summary; formatting in `App\Services\Discord\BankReport`): one embed with the three richest members, the Penghoetang (name, debt, deadline, other running loans and the group's total debt), and the negative balances (first 5, the rest counted), each part with a joke from `config/quips.php` (categories `bank_rich`, `bank_debtor`, `bank_negative`, `bank_quiet`, dealt like a shuffled deck so none repeats soon). A week without debt gets a short version. It also goes out in a week without games, only needs `DISCORD_WEBHOOK_URL`, escapes names for Discord markdown and never pings anyone. No migration.
- **Tampilan seragam** (stage 33): one pattern for the member-facing pages. `x-page-hero` (coloured label, title, short line, optional `x-hero-stat` boxes over a champion splash from Data Dragon; the accent colour differs per section: gold Peringkat, pink Seru, violet Belajar and Rune, amber or rose Dompet), the underline tab bars of Seru and Belajar (`fun/_tabs`, `learn/_tabs`) and of Peringkat, cards with a coloured edge on the Seru hub, and `x-auth-split` for Masuk and Daftar (art and greeting beside the form, a band above it on a phone). Only views changed: no migration, no new route. The hero is also on the Seru subpages (Tebak, Kuis, Roulette, Roda, Papan skor) and the Belajar subpages (Champion, Item, Panduan); the tabs sit under it. The hero takes a sentence with Blade echoes through the slot ``<x-slot:lead>``. The champion detail page keeps its own banner; profile and shop are unchanged.
- **Panduan lebih menarik (tahap 34).** Di Belajar > Panduan, istilah dikelompokkan (Farming, Bertarung, Peta, Tim) dengan contoh kalimat dan pencarian. Ada 8 kartu "Kesalahan yang sering dilakukan" (Salah, Benar, alasan) dengan celetukan yang menyebut pemain grup dari data 30 hari terakhir (minimal 5 game, kalau datanya kurang dipakai kalimat umum). Kartu role menampilkan jagoan role itu, dan popup role menutup dengan blok "Di grup kalian". Isi tulisan ada di `config/belajar.php`.
- **Profil member lebih rapi (tahap 35).** Kotak Wilayahku di `/akun` kini berupa kartu bergambar (champion wilayah dari Data Dragon, atau gambar sendiri di `public/images/regions/`) dengan level, benteng, pemasukan, dan jumlah siap klaim. Taruhan dan Riwayat koin ditumpuk di satu kolom sehingga jeda kosong di antaranya hilang.
- **Gacha Poro dan banner profil (tahap 36).** Menu Seru > Gacha (`/seru/gacha`, logika di `App\Services\Gacha\Gacha`, pengaturan di `config/gacha.php`): 1 tarikan 300 Poro Coin, 10 tarikan 2.700 dengan minimal 1 Langka, peluang Biasa 70 / Langka 22 / Epik 7 / Legendaris 1, pity 60 tarikan, duplikat mengembalikan 30/100/350/1000 koin. Isinya ikon profil dan banner skin champion dari Data Dragon; tarikan dihitung di server dalam satu transaksi (koin tidak hilang bila Data Dragon mati). Profil menampilkan banner di bagian atas, ikon persegi hanya ikon yang dimiliki (ikon starter 1-6 gratis; ikon lama anggota tetap dimiliki, avatar champion dikembalikan ke huruf). Harga wilayah naik 2,5x (kenaikan per wilayah 0,40, pemasukan tetap) dan harga toko 3x. Hasil tarikan dibuka dengan animasi: kotak bergetar dengan cahaya warna hasil terbaik, lalu kartu terbuka satu per satu (Epik dan Legendaris bersinar; ada tombol Lewati dan menghormati pengaturan kurangi gerakan). Sorotan banner dengan peluang Legendaris naik belum dibuat. Di hosting: `php artisan migrate --force`, `php artisan view:clear`, unggah `public/build`.
- **Match lebih lengkap (tahap 37).** Panel pemain di halaman match kini punya Laning phase (selisih CS, gold, XP, level lawan lane di menit 15), Wards, statistik per menit, Spell casted dan Pings (`App\Services\Stats\ParticipantDetails`). Tab **Timeline** menampilkan peta posisi champion per menit, kill dan objektif berlogo biru/merah, selisih gold dengan slider, dan bisa fokus ke satu pemain (`App\Services\Stats\MatchTimeline`, data di `matches.timeline_events`). Angka baru disimpan saat match diambil; match lama dilengkapi `php artisan riot:backfill-details --limit=30` (juga dijadwalkan tiap jam, 15 match per jalan). "Who will win %" dan AI-Score milik situs lain tidak tersedia dari Riot. Tombol Compare per baris di scoreboard dihapus (Compare lane tetap di atas). Grafik Per jam dan heatmap di leaderboard punya tooltip menang/kalah/winrate. Satu member bisa punya akun tambahan (smurf): admin menambah lewat Admin > Anggota (`players.owner_member_id`); akun utama tetap yang dipakai taruhan dan wilayah, akun tambahan tampil di profil dan bisa disembunyikan dari leaderboard lewat pengaturan pemain.
- **Video skill di halaman champion.** Di Belajar > Champion, klik ikon pasif atau skill untuk memutar cuplikannya di bawah deskripsi. Video baru diunduh setelah diklik. Data Dragon tidak punya video: sumbernya CDN halaman champion situs resmi LoL (`DataDragonService::abilityVideo`), bukan API resmi, jadi alamatnya bisa berubah sewaktu-waktu; kalau file tidak ada, muncul tulisan "belum tersedia". Tanpa migrasi.
- **Nama champion resmi.** Data match Riot memakai nama internal (`MonkeyKing`, `Khazix`); yang disimpan sekarang nama yang dikenal pemain (Wukong, Kha'Zix). Match lama dirapikan oleh `php artisan champions:fix-names` (dijadwalkan tiap jam di menit 35, hanya mengubah baris yang berbeda). Tanpa migrasi.
- **Menu Skin di halaman champion.** Di Belajar > Champion ada pilihan Info / Skin: carousel melengkung (silinder) dari splash art: yang dipilih di depan, tetangganya miring di kiri-kanan (tombol, geser di HP, panah keyboard, atau klik gambar di samping). `#skin` di alamat langsung membuka menunya. Chroma tidak ditampilkan karena tidak punya gambar sendiri (juga tidak lagi keluar dari Gacha). Tanpa migrasi.
- **Video guide dari YouTube** (Belajar > Video, `/belajar/video`; `php artisan videos:sync`, tiap jam menit ke-50). Short dari kanal diambil lewat feed RSS publik (tanpa API key; channel id di `config/videos.php` atau `YOUTUBE_CHANNEL_ID`), disimpan di tabel `videos` dengan hashtag dibuang dari judul. Video terjadwal ikut masuk begitu tayang. Halaman menampilkan kartu tegak dengan filter topik, label BARU (7 hari), dan pemutar youtube-nocookie yang baru dimuat saat diklik. Admin > Video: pilih topik per video (Laning, Wave, Vision, Macro, Jungle, Item, Tips), sembunyikan video, atau tekan Ambil video baru sekarang; video tanpa topik tetap tampil di Semua. Feed hanya memuat 15 video terbaru, jadi sync harus jalan sebelum video ke-16 muncul. Butuh migrasi (`videos`).
- **Peta panas dan jejak rute.** Di halaman pemain ada bagian Peta panas (`/players/{id}/heatmap` mengirim titiknya sebagai JSON, di-cache 10 menit, dimuat saat bagian itu terlihat): posisi pemain di menit 1-5, tempat kematian, dan tempat kill dari maksimal 100 game Summoner's Rift terbaru, dengan filter role dan champion; gambarnya canvas di atas minimap Data Dragon, tanpa library. Di tab Timeline halaman match, memilih satu pemain menggambar jejak posisinya per menit sampai menit yang dipilih. Semua dari `timeline_events` yang sudah disimpan (`riot:backfill-details` melengkapi match lama), jadi tanpa migrasi. Posisi hanya tercatat sekali per menit, dan event ward dari Riot tidak punya koordinat, jadi tidak ada peta ward.
- **Kalender main per tanggal.** Di Leaderboard, bagian When the Server Plays punya pilihan Per jam / Per tanggal. Per tanggal adalah kalender satu bulan (panah ganti bulan, mulai dari bulan game pertama sampai bulan ini, tanpa bulan bolong): tiap tanggal berwarna Bad day sampai Good day menurut menang-kalahnya, makin pekat makin banyak main, hari ini diberi lingkaran kuning, plus grafik batang per tanggal dan total bulan itu. Tanggal dihitung dalam WIB, remake tidak dihitung. Data dari `ServerActivity::build()['months']`; tanpa migrasi.
- **Bingo Rebutan (Seru > Bingo, `/seru/bingo`).** Satu papan 4x4 per minggu (Senin-Minggu WIB) untuk semua member. Tiap kotak berisi tantangan satu game yang cocok untuk semua role (daftar di `config/bingo.php`: 6 mudah, 6 sedang, 4 sulit, diacak per minggu). Game yang lebih dulu selesai dan memenuhi tantangan merebut kotaknya, otomatis lewat `php artisan bingo:settle` (tiap 5 menit di scheduler); kotak yang sudah direbut tidak bisa diambil lagi. Hanya member yang akunnya sudah tertaut ke pemain yang ikut, hanya game ranked/normal (bukan remake), maksimal 2 kotak per orang per hari. Hadiah Poro Coin: 40 per kotak, 100 per garis penuh (4 kotak sewarna), 50 untuk kotak ke-16, lalu juara 1/2/3 mendapat 400/150/75 saat minggu ditutup (3 jam setelah Minggu berakhir). Juara 1 mendapat gelar "Raja Bingo" yang dipegang sampai ada juara baru. Tiap kotak yang direbut dan hasil mingguan dikirim ke Discord. Seri: kotak terbanyak, lalu garis terbanyak, lalu yang kotak terakhirnya lebih dulu. Tantangan first blood butuh timeline match yang sudah tersimpan.
- **Pengumuman video dan tebakan topik.** Video guide baru diumumkan ke Discord sekali saja (thumbnail + tautan ke Belajar > Video; hanya video yang terbit kurang dari 3 hari). Topik video ditebak dari judul (kata kunci di `config/videos.php`); admin tinggal membenarkan lewat tombol "Tebakan, benar?".
- **Peta panas lebih lengkap.** Ada kalimat insight di bawah peta, dan `/compare` menampilkan peta panas tiap pemain berdampingan.
- **Video terkait di Panduan.** Istilah (Wave, Freeze, Gank, Ward, dan lain-lain) menautkan ke video yang judulnya cocok; klik langsung membuka video di pemutar.
- **Gambar pratinjau saat dibagikan.** Tautan pemain dan match punya gambar sendiri (1200x630, digambar dengan GD dan font Instrument Sans, disimpan 1 jam di `storage/app/og`). Butuh ekstensi PHP GD dengan FreeType; kalau tidak ada, dipakai gambar default situs.
- **Cache dan antrean.** "Kapan Server Main" di leaderboard di-cache 10 menit; antrean ARAM Mayhem (2400) tidak lagi dilacak.
- **Toko hanya untuk membeli (tahap 38).** Gelar dan bingkai dipasang di profil: ikon roda gigi > tab Gelar dan bingkai (daftar yang dimiliki, termasuk gelar mingguan). Di Toko, item yang dimiliki hanya diberi tanda Dimiliki atau Terpasang dan ada tautan Pasang di profil. Rute POST /toko/pasang tetap ada tetapi kembali ke profil.
- **Mastery baru dan Cari Champion (tahap 39).** Di profil pemain, tombol Tantang dihapus. Menu Mastery kini berupa kartu: champion teratas besar ("Champion utama"), ikon dengan lencana level berwarna, bar poin dibanding champion teratas, dan total poin di judul. Tombol baru **Cari Champion** membuka rekomendasi champion (`App\Services\Stats\ChampionFinder`, tampilan `partials/champion-finder`) yang dibaca dari game tersimpan: gaya main (damage, farming, vision, porsi assist), lane utama dan sebaran lane, serta tag champion dari Data Dragon. Hasil dibagi dua: lane utama, dan lane lain yang cocok dengan gaya. Kartu menampilkan ikon (lencana mastery bila punya), chip lane dan tag, serta alasan (mirip champion andalan, cocok dengan gaya, belum pernah dicoba). Champion dengan 8 game atau lebih dianggap sudah dikuasai dan tidak ditawarkan; butuh minimal 5 game dengan lane. Win rate, pick rate dan ban rate sengaja tidak ditampilkan (datanya milik pemain lain, tidak ada di situs ini). Tombol Pinjam di Dompet disembunyikan sampai member menekan "Pinjam koin". Tanpa migrasi; di hosting cukup `php artisan view:clear` dan unggah `public/build`.
- **Admin: banner di semua halaman.** Banner Ruang kendali (kartu kesehatan penjadwal, API key, sinkron, backup) kini tampil di Player, Member dan Bank (
esources/views/admin/_banner.blade.php; datanya diisi view composer di AppServiceProvider bila halaman tidak membawanya). Halaman Member langsung terbuka di tab Aktif; urutan tab: Aktif, Menunggu, Nonaktif.
- **Rank goal**: the admin can set a Solo/Duo target (for example Gold I); the page shows the progress, the LP to go and an estimate of the days left from the pace of the last 14 days
- **Achievements**: 13 badges computed from stored data (100 and 500 games, 10 wins in a row, a deathless win, 20 kills, 25 assists, 100 vision score, 50 games on one champion, 20 different champions, and reaching Gold, Platinum, Emerald and Diamond)
- **Champion mastery**: level and points of the top 10 champions, refreshed daily from Riot
- **Live status**: a "Sedang main" badge (also on the leaderboard) while the player is in a game
- **Season recap**: a shareable card (`/players/{id}/recap`) for the season, the last 90 or the last 30 days: games, winrate, hours played, KDA, MVP and ACE count, longest win streak, favourite champions and lane, Solo/Duo rank change, the best game and the achievements earned. Set `SEASON_START` in `.env` when a new season begins; the card can be saved as PNG, JPG or a 4-second WebM clip with the buttons under it (drawn in the browser with the small package `html-to-image`, nothing is sent to the server; the same buttons are on the monthly recap `/bulanan` (each card has its own save button plus "Semua kartu jadi 1 file": all cards in one sheet, 3 columns, with a title; the WebM sheet is scaled down to 1600 px wide) and on `/rangkuman`, and the monthly recap now has a Kembali link; WebM needs a browser with MediaRecorder, so the button is hidden in Safari; code in `resources/js/recap-export.js`)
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
- Both teams side by side at the top (objectives taken, K/D/A, gold, damage) with one bar per champion for **damage vs gold**, damage taken, vision or CS
- Click a player (or the **+** at the end of the row) to open their **build**: item purchases by minute, skill order and runes. The profile link is inside it
- **Timeline** tab: the map with every champion at the chosen minute, a feed of kills and objectives with blue/red logos, the gold lead with a minute slider and play button, and a click on a name to follow only that player
- The **Analisis** menu holds the four pop-ups below
- **Compare lane**: put each role against the same role of the other team in a radar chart and a metric table (arrow keys change the lane)
- **Metrics**: a pop-up line chart of **gold, damage, exp and CS** of all ten players after every minute (the exp chart also shows champion levels); click a champion icon to show or hide a line, hover it to highlight the line, or show just one team or one lane
- **Lanes**: a pop-up with the five lane matchups of the game side by side; click a lane to unfold its six numbers
- **Performance**: a pop-up with a gold-difference chart (with the player's kills, deaths, assists and objectives marked on it) and per-player performance of the game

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

- **New game**: a message when friends start a game (one per game, only for games that just started). The title and the joke are dealt from `config/quips.php` (`live_title_*` and `live_start_*` per party size, `solo` to `full`, plus `versus` when friends are on opposite teams; `live_bet`), the colour follows the mode and the champion icon is shown. While the game takes bets it adds the link to `/live` (from `APP_URL`) and a countdown. ARAM Mayhem (`betting.closed_queues`) is not announced and takes no bets; other modes whose matches are not stored (Swiftplay, Arena...) are announced but take no bets.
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

Which game modes are fetched is set in `config/services.php` (`riot.tracked_queues`). The default is Solo/Duo, Flex, Normal Draft and ARAM. Add `480` for Swiftplay, at the cost of one extra request per player per sync. ARAM Mayhem (`2400`) is left out because Riot's match-v5 does not return Mayhem games (it was listed from 2026-12-07 and only wasted one request per player per sync); the code still supports it if Riot ever does, just add `2400` back.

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
