<?php

use App\Services\Stats\ServerActivity;
use App\Services\Sync\SchedulerHeartbeat;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Riot sync schedule
|--------------------------------------------------------------------------
|
| Locally on Laragon run the scheduler with: php artisan schedule:work
|
| withoutOverlapping() keeps two runs of the same sync from colliding. The
| expiry (in minutes) frees the lock if a run is killed halfway.
|
*/

Schedule::command('riot:sync-ranks')
    ->everyFifteenMinutes()
    ->withoutOverlapping(30)
    ->appendOutputTo(storage_path('logs/riot-sync.log'));

// Full pass: every tracked mode of every player. Catches anything the quick pass missed.
Schedule::command('riot:sync-matches')
    ->everyThirtyMinutes()
    ->withoutOverlapping(60)
    ->appendOutputTo(storage_path('logs/riot-sync.log'));

// Quick pass every 3 minutes, so a finished game shows up (and reaches Discord) within minutes: one
// request per player, and only when it finds an unseen game the per-mode requests follow.
Schedule::command('riot:sync-matches --quick')
    ->everyThreeMinutes()
    ->withoutOverlapping(10)
    ->appendOutputTo(storage_path('logs/riot-sync.log'));

// Proof that the scheduler runs at all: the admin page warns when this is more than a few minutes old.
Schedule::call(fn () => Cache::put(SchedulerHeartbeat::KEY, now()->toIso8601String(), now()->addDay()))
    ->name('scheduler-heartbeat')
    ->everyMinute();

// Catches up matches whose timeline (item and skill order) could not be fetched
// right when they were stored. Offset from the match sync so they do not collide.
Schedule::command('riot:sync-timelines')
    ->cron('15,45 * * * *')
    ->withoutOverlapping(60)
    ->appendOutputTo(storage_path('logs/riot-sync.log'));

// Completes older matches with the wards, casts, pings and timeline events that are kept since the match
// pop-ups got richer. A small batch every hour; does nothing once every match is complete.
Schedule::command('riot:backfill-details --limit=15')
    ->cron('25 * * * *')
    ->withoutOverlapping(60)
    ->appendOutputTo(storage_path('logs/riot-sync.log'));

// Stored champion names that are still Riot's internal ones (older matches, or Data Dragon was down when
// the match came in) get the name players know. Only touches rows that differ.
Schedule::command('champions:fix-names')
    ->hourlyAt(35)
    ->withoutOverlapping(10)
    ->appendOutputTo(storage_path('logs/riot-sync.log'));

// New guide videos of the YouTube channel (public feed, no key). Hourly is plenty: a video is only news once published.
Schedule::command('videos:sync')
    ->hourlyAt(50)
    ->withoutOverlapping(10)
    ->appendOutputTo(storage_path('logs/riot-sync.log'));

// Winners of the weekly challenges. Daily, so a missed Monday is caught up; only finished weeks
// without stored winners are filled in.
Schedule::command('challenges:close')
    ->dailyAt('08:30')
    ->timezone(ServerActivity::TIMEZONE)
    ->withoutOverlapping(30)
    ->appendOutputTo(storage_path('logs/riot-sync.log'));

// Every Monday morning (Indonesian time): the summary of the past week in Discord.
// It only sends when DISCORD_WEBHOOK_URL is set and somebody played.
Schedule::command('discord:weekly')
    ->weeklyOn(1, '09:00')
    ->timezone(ServerActivity::TIMEZONE)
    ->withoutOverlapping(10)
    ->appendOutputTo(storage_path('logs/riot-sync.log'));

// Monday morning too, a few minutes after the summary: who is richest and who is the Penghoetang.
// Unlike the summary it also goes out in a week without games. Only reads the database.
Schedule::command('discord:bank')
    ->weeklyOn(1, '09:05')
    ->timezone(ServerActivity::TIMEZONE)
    ->withoutOverlapping(10)
    ->appendOutputTo(storage_path('logs/riot-sync.log'));

// On the 1st of the month (Indonesian time): a short note in Discord that the monthly recap is ready.
Schedule::command('discord:monthly')
    ->monthlyOn(1, '09:00')
    ->timezone(ServerActivity::TIMEZONE)
    ->withoutOverlapping(10)
    ->appendOutputTo(storage_path('logs/riot-sync.log'));

// A nightly dump of the database (the LP history cannot be fetched from Riot again).
// The newest BACKUP_KEEP dumps are kept in storage/app/backups.
Schedule::command('db:backup')
    ->dailyAt('03:30')
    ->withoutOverlapping(30)
    ->appendOutputTo(storage_path('logs/riot-sync.log'));

// Who is in a game right now (spectator-v5). 9 players = 9 requests per run, far below the key's budget.
Schedule::command('riot:sync-live')
    ->everyTwoMinutes()
    ->withoutOverlapping(5)
    ->appendOutputTo(storage_path('logs/riot-sync.log'));

// Close betting that ran out of time and pay the bets of games whose match is stored by now.
// Only reads the database, so it can run every minute.
Schedule::command('bets:settle')
    ->everyMinute()
    ->withoutOverlapping(5)
    ->appendOutputTo(storage_path('logs/riot-sync.log'));

// Members earn Poro Coin for the games of their linked accounts; only reads the database.
Schedule::command('coins:match-rewards')
    ->everyFiveMinutes()
    ->withoutOverlapping(5)
    ->appendOutputTo(storage_path('logs/riot-sync.log'));

// Bank loans are collected at their deadline (a minute late at most); only reads the database.
Schedule::command('loans:settle')
    ->everyMinute()
    ->withoutOverlapping(5)
    ->appendOutputTo(storage_path('logs/riot-sync.log'));

// Region duels end after a week; only reads the database.
Schedule::command('regions:settle')
    ->everyTenMinutes()
    ->withoutOverlapping(5)
    ->appendOutputTo(storage_path('logs/riot-sync.log'));

// Pays the right guesses of the weekly prediction once the week is over. Only reads the database.
Schedule::command('predictions:settle')
    ->hourly()
    ->withoutOverlapping(10)
    ->appendOutputTo(storage_path('logs/riot-sync.log'));

// Bingo Rebutan: gives the squares to the first games, pays them and tells Discord; settles finished weeks.
// Only reads the database (and sends to Discord), so it can run often.
Schedule::command('bingo:settle')
    ->everyFiveMinutes()
    ->withoutOverlapping(10)
    ->appendOutputTo(storage_path('logs/riot-sync.log'));

// Champion mastery changes slowly: once a day is plenty.
Schedule::command('riot:sync-mastery')
    ->dailyAt('04:00')
    ->withoutOverlapping(30)
    ->appendOutputTo(storage_path('logs/riot-sync.log'));
