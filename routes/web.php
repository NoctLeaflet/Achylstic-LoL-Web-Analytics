<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\PlayerController as AdminPlayerController;
use App\Http\Controllers\Admin\SyncController;
use App\Http\Controllers\BuildController;
use App\Http\Controllers\ChallengeController;
use App\Http\Controllers\ChampionController;
use App\Http\Controllers\CompareController;
use App\Http\Controllers\DraftController;
use App\Http\Controllers\DuelController;
use App\Http\Controllers\DuoController;
use App\Http\Controllers\FormationController;
use App\Http\Controllers\FunController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\LearnController;
use App\Http\Controllers\LiveController;
use App\Http\Controllers\MatchController;
use App\Http\Controllers\MatchListController;
use App\Http\Controllers\MonthlyController;
use App\Http\Controllers\PlayerController;
use App\Http\Controllers\RecapController;
use App\Http\Controllers\SummaryController;
use Illuminate\Support\Facades\Route;

// Public pages only read from the database; every Riot API call happens in the background commands.
Route::get('/', HomeController::class)->name('home');
Route::get('/leaderboard', LeaderboardController::class)->name('leaderboard');
Route::get('/players/{player}', PlayerController::class)->name('players.show');
Route::get('/players/{player}/recap', RecapController::class)->name('players.recap');
Route::get('/compare', CompareController::class)->name('compare');
Route::get('/matches', MatchListController::class)->name('matches.index');
Route::get('/duos', DuoController::class)->name('duos');
Route::get('/live', LiveController::class)->name('live');
Route::get('/rangkuman', SummaryController::class)->name('summary');
Route::get('/duel', DuelController::class)->name('duel');
Route::get('/tim-building', DraftController::class)->name('draft');
Route::get('/formasi', FormationController::class)->name('formation');
Route::get('/tantangan', ChallengeController::class)->name('challenges');
Route::get('/bulanan', MonthlyController::class)->name('monthly');
Route::get('/champions', ChampionController::class)->name('champions');
Route::get('/builds', [BuildController::class, 'index'])->name('builds');
Route::get('/builds/{championId}', [BuildController::class, 'show'])->whereNumber('championId')->name('builds.show');
// General knowledge: champions, items and runes come from Data Dragon (cached), not from the database.
Route::get('/belajar', [LearnController::class, 'hub'])->name('learn');
Route::get('/belajar/champion', [LearnController::class, 'champions'])->name('learn.champions');
Route::get('/belajar/champion/{championId}', [LearnController::class, 'champion'])->whereNumber('championId')->name('learn.champion');
Route::get('/belajar/item/{itemId?}', [LearnController::class, 'items'])->whereNumber('itemId')->name('learn.items');
Route::get('/belajar/rune', [LearnController::class, 'runes'])->name('learn.runes');
Route::get('/belajar/panduan', [LearnController::class, 'guide'])->name('learn.guide');
// Games for the group. No login: a friend picks their name once (cookie) and the scores are on the honor system.
Route::get('/seru', [FunController::class, 'hub'])->name('fun');
Route::get('/seru/roulette', [FunController::class, 'roulette'])->name('fun.roulette');
Route::get('/seru/roda', [FunController::class, 'wheel'])->name('fun.wheel');
Route::get('/seru/kuis', [FunController::class, 'quiz'])->name('fun.quiz');
Route::post('/seru/kuis', [FunController::class, 'answer'])->name('fun.quiz.answer');
Route::get('/seru/tebak', [FunController::class, 'guessing'])->name('fun.guess');
Route::get('/seru/tebak/papan', [FunController::class, 'board'])->name('fun.board');
Route::post('/seru/tebak/pemain', [FunController::class, 'choose'])->name('fun.choose');
Route::get('/seru/tebak/{mode}/gambar', [FunController::class, 'image'])->name('fun.image');
Route::post('/seru/tebak/{mode}', [FunController::class, 'submit'])->name('fun.submit');
// Matches are addressed by their Riot match id, e.g. /matches/SG2_123456789
Route::get('/matches/{gameMatch:match_id}', MatchController::class)->name('matches.show');

// Admin area. The one place where a web request calls the Riot API (adding a friend resolves their Riot ID).
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest:admin')->group(function () {
        Route::get('login', [LoginController::class, 'create'])->name('login');
        Route::post('login', [LoginController::class, 'store'])->name('login.store');
    });

    Route::middleware('auth:admin')->group(function () {
        Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

        Route::get('/', DashboardController::class)->name('dashboard');
        Route::post('sync', [SyncController::class, 'store'])->name('sync');
        Route::post('players', [AdminPlayerController::class, 'store'])->name('players.store');
        Route::patch('players/{player}', [AdminPlayerController::class, 'update'])->name('players.update');
        Route::patch('players/{player}/platform', [AdminPlayerController::class, 'updatePlatform'])->name('players.platform');
        Route::post('players/{player}/refresh', [AdminPlayerController::class, 'refreshRiotId'])->name('players.refresh');
        Route::delete('players/{player}', [AdminPlayerController::class, 'destroy'])->name('players.destroy');
        Route::patch('players/{player}/goal', [AdminPlayerController::class, 'updateGoal'])->name('players.goal');
        Route::patch('players/{player}/active', [AdminPlayerController::class, 'toggleActive'])->name('players.toggle');
    });
});
