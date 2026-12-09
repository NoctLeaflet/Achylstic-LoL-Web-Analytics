<?php

use App\Http\Controllers\Admin\BankController as AdminBankController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\MemberController as AdminMemberController;
use App\Http\Controllers\Admin\PlayerController as AdminPlayerController;
use App\Http\Controllers\Admin\SyncController;
use App\Http\Controllers\Admin\VideoController as AdminVideoController;
use App\Http\Controllers\BetController;
use App\Http\Controllers\BingoController;
use App\Http\Controllers\BuildController;
use App\Http\Controllers\ChallengeController;
use App\Http\Controllers\ChampionController;
use App\Http\Controllers\CompareController;
use App\Http\Controllers\DraftController;
use App\Http\Controllers\DuelController;
use App\Http\Controllers\DuoController;
use App\Http\Controllers\FormationController;
use App\Http\Controllers\FunController;
use App\Http\Controllers\GachaController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\LearnController;
use App\Http\Controllers\LiveController;
use App\Http\Controllers\MatchController;
use App\Http\Controllers\MatchListController;
use App\Http\Controllers\MemberAuthController;
use App\Http\Controllers\MemberAvatarController;
use App\Http\Controllers\MemberProfileController;
use App\Http\Controllers\MissionController;
use App\Http\Controllers\MonthlyController;
use App\Http\Controllers\OgImageController;
use App\Http\Controllers\PlayerController;
use App\Http\Controllers\PlayerHeatmapController;
use App\Http\Controllers\PredictionController;
use App\Http\Controllers\RankingController;
use App\Http\Controllers\RecapController;
use App\Http\Controllers\RegionController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\ShowcaseController;
use App\Http\Controllers\SummaryController;
use App\Http\Controllers\WalletController;
use Illuminate\Support\Facades\Route;

// Public pages only read from the database; every Riot API call happens in the background commands.
Route::get('/', HomeController::class)->name('home');
Route::get('/leaderboard', LeaderboardController::class)->name('leaderboard');
Route::get('/players/{player}', PlayerController::class)->name('players.show');
Route::get('/players/{player}/recap', RecapController::class)->name('players.recap');
Route::get('/players/{player}/heatmap', PlayerHeatmapController::class)->name('players.heatmap');
// Pictures for link previews (Discord, WhatsApp, ...).
Route::get('/og/player/{player}.png', [OgImageController::class, 'player'])->name('og.player');
Route::get('/og/match/{gameMatch:match_id}.png', [OgImageController::class, 'match'])->name('og.match');
Route::get('/compare', CompareController::class)->name('compare');
Route::get('/matches', MatchListController::class)->name('matches.index');
Route::get('/duos', DuoController::class)->name('duos');
Route::get('/live', LiveController::class)->name('live');
Route::get('/rangkuman', SummaryController::class)->name('summary');
Route::get('/duel', DuelController::class)->name('duel');
Route::get('/tim-building', DraftController::class)->name('draft');
Route::get('/formasi', FormationController::class)->name('formation');
Route::get('/tantangan', ChallengeController::class)->name('challenges');
Route::get('/peringkat', RankingController::class)->name('ranking');
Route::get('/bulanan', MonthlyController::class)->name('monthly');
Route::get('/champions', ChampionController::class)->name('champions');
Route::get('/builds', [BuildController::class, 'index'])->name('builds');
Route::get('/builds/{championId}', [BuildController::class, 'show'])->whereNumber('championId')->name('builds.show');
// General knowledge: champions, items and runes come from Data Dragon (cached), not from the database.
Route::get('/belajar', [LearnController::class, 'hub'])->name('learn');
Route::get('/belajar/video', [LearnController::class, 'videos'])->name('learn.videos');
Route::get('/belajar/champion', [LearnController::class, 'champions'])->name('learn.champions');
Route::get('/belajar/champion/{championId}', [LearnController::class, 'champion'])->whereNumber('championId')->name('learn.champion');
Route::get('/belajar/item/{itemId?}', [LearnController::class, 'items'])->whereNumber('itemId')->name('learn.items');
Route::get('/belajar/rune', [LearnController::class, 'runes'])->name('learn.runes');
Route::get('/belajar/panduan', [LearnController::class, 'guide'])->name('learn.guide');
// Games for the group. No login: a friend picks their name once (cookie) and the scores are on the honor system.
Route::get('/seru', [FunController::class, 'hub'])->name('fun');
Route::get('/seru/roulette', [FunController::class, 'roulette'])->name('fun.roulette');
Route::get('/seru/roda', [FunController::class, 'wheel'])->name('fun.wheel');
Route::post('/seru/roda/putar', [FunController::class, 'spin'])->middleware('auth:member')->name('fun.wheel.spin');
Route::get('/seru/gacha', [GachaController::class, 'show'])->name('fun.gacha');
Route::post('/seru/gacha/tarik', [GachaController::class, 'pull'])->middleware('auth:member')->name('fun.gacha.pull');
Route::get('/seru/bingo', BingoController::class)->name('fun.bingo');
Route::get('/seru/kuis', [FunController::class, 'quiz'])->name('fun.quiz');
Route::post('/seru/kuis', [FunController::class, 'answer'])->name('fun.quiz.answer');
Route::get('/seru/tebak', [FunController::class, 'guessing'])->name('fun.guess');
Route::get('/seru/tebak/papan', [FunController::class, 'board'])->name('fun.board');
Route::post('/seru/tebak/pemain', [FunController::class, 'choose'])->name('fun.choose');
Route::get('/seru/tebak/{mode}/gambar', [FunController::class, 'image'])->name('fun.image');
Route::post('/seru/tebak/{mode}', [FunController::class, 'submit'])->name('fun.submit');
// Matches are addressed by their Riot match id, e.g. /matches/SG2_123456789
Route::get('/matches/{gameMatch:match_id}', MatchController::class)->name('matches.show');

// Member accounts: sign-up needs the approval of an admin. Separate guard, no access to the admin area.
Route::middleware('guest:member')->group(function () {
    Route::get('/daftar', [MemberAuthController::class, 'register'])->name('member.register');
    Route::post('/daftar', [MemberAuthController::class, 'storeRegistration'])->name('member.register.store');
    Route::get('/masuk', [MemberAuthController::class, 'login'])->name('member.login');
    Route::post('/masuk', [MemberAuthController::class, 'storeLogin'])->name('member.login.store');
});
Route::get('/daftar/terkirim', [MemberAuthController::class, 'waiting'])->name('member.waiting');
// Regions: the map and every duel can be seen by anyone; buying and attacking needs a member login.
Route::get('/wilayah', [RegionController::class, 'index'])->name('regions');
Route::get('/wilayah/{region}/duel', [RegionController::class, 'duel'])->name('regions.duel');
Route::middleware('auth:member')->group(function () {
    Route::post('/wilayah/klaim', [RegionController::class, 'claim'])->name('regions.claim');
    Route::post('/wilayah/{region}/beli', [RegionController::class, 'buy'])->name('regions.buy');
    Route::post('/wilayah/{region}/upgrade', [RegionController::class, 'upgrade'])->name('regions.upgrade');
    Route::post('/wilayah/{region}/benteng', [RegionController::class, 'fortress'])->name('regions.fortress');
    Route::post('/wilayah/{region}/serang', [RegionController::class, 'attack'])->name('regions.attack');
});
Route::middleware('auth:member')->group(function () {
    Route::post('/keluar', [MemberAuthController::class, 'logout'])->name('member.logout');
    Route::get('/akun', [MemberProfileController::class, 'show'])->name('member.profile');
    // Members looking at each other; "/admin/anggota" is the admin's list.
    Route::get('/anggota', [ShowcaseController::class, 'index'])->name('members.index');
    Route::get('/anggota/{member:username}', [ShowcaseController::class, 'show'])->name('members.show');
    Route::patch('/akun/profil', [MemberProfileController::class, 'updateProfile'])->name('member.profile.update');
    Route::patch('/akun/ikon', [MemberAvatarController::class, 'update'])->name('member.avatar.update');
    Route::patch('/akun/banner', [MemberAvatarController::class, 'banner'])->name('member.banner.update');
    Route::get('/dompet', [WalletController::class, 'show'])->name('member.wallet');
    Route::post('/taruhan', [BetController::class, 'store'])->name('bets.store');
    Route::post('/misi/klaim', [MissionController::class, 'claim'])->name('missions.claim');
    Route::post('/prediksi', [PredictionController::class, 'store'])->name('predictions.store');
    Route::get('/toko', [ShopController::class, 'index'])->name('member.shop');
    Route::post('/toko/beli', [ShopController::class, 'buy'])->name('member.shop.buy');
    Route::post('/toko/pasang', [ShopController::class, 'equip'])->name('member.shop.equip');
    Route::post('/dompet/harian', [WalletController::class, 'daily'])->name('member.wallet.daily');
    Route::post('/dompet/mingguan', [WalletController::class, 'weekly'])->name('member.wallet.weekly');
    Route::post('/dompet/poin', [WalletController::class, 'points'])->name('member.wallet.points');
    Route::post('/dompet/kirim', [WalletController::class, 'send'])->name('member.wallet.send');
    Route::post('/dompet/darurat', [WalletController::class, 'emergency'])->name('member.wallet.emergency');
    Route::post('/dompet/pinjam', [WalletController::class, 'borrow'])->name('member.wallet.borrow');
    Route::delete('/dompet/pinjam', [WalletController::class, 'cancelLoan'])->name('member.wallet.borrow.cancel');
    Route::patch('/akun/password', [MemberProfileController::class, 'updatePassword'])->name('member.password.update');
});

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
        Route::get('anggota', [AdminMemberController::class, 'index'])->name('members');
        Route::post('anggota/{member}/setujui', [AdminMemberController::class, 'approve'])->name('members.approve');
        Route::post('anggota/{member}/tolak', [AdminMemberController::class, 'reject'])->name('members.reject');
        Route::post('anggota/{member}/nonaktifkan', [AdminMemberController::class, 'deactivate'])->name('members.deactivate');
        Route::post('anggota/{member}/aktifkan', [AdminMemberController::class, 'reactivate'])->name('members.reactivate');
        Route::delete('anggota/{member}', [AdminMemberController::class, 'destroy'])->name('members.destroy');
        Route::patch('anggota/{member}/tautan', [AdminMemberController::class, 'link'])->name('members.link');
        Route::post('anggota/{member}/akun-tambahan', [AdminMemberController::class, 'addPlayer'])->name('members.alts.add');
        Route::delete('anggota/{member}/akun-tambahan/{player}', [AdminMemberController::class, 'removePlayer'])->name('members.alts.remove');
        Route::post('anggota/{member}/reset-password', [AdminMemberController::class, 'resetPassword'])->name('members.reset');
        Route::get('video', [AdminVideoController::class, 'index'])->name('videos');
        Route::patch('video/{video}', [AdminVideoController::class, 'update'])->name('videos.update');
        Route::post('video/ambil', [AdminVideoController::class, 'sync'])->name('videos.sync');
        Route::get('bank', [AdminBankController::class, 'index'])->name('bank');
        Route::post('bank/beri-koin', [AdminBankController::class, 'grant'])->name('bank.grant');
        Route::post('bank/{loan}/setujui', [AdminBankController::class, 'approve'])->name('bank.approve');
        Route::post('bank/{loan}/tolak', [AdminBankController::class, 'reject'])->name('bank.reject');
        Route::post('players', [AdminPlayerController::class, 'store'])->name('players.store');
        Route::patch('players/{player}', [AdminPlayerController::class, 'update'])->name('players.update');
        Route::patch('players/{player}/platform', [AdminPlayerController::class, 'updatePlatform'])->name('players.platform');
        Route::post('players/{player}/refresh', [AdminPlayerController::class, 'refreshRiotId'])->name('players.refresh');
        Route::delete('players/{player}', [AdminPlayerController::class, 'destroy'])->name('players.destroy');
        Route::patch('players/{player}/goal', [AdminPlayerController::class, 'updateGoal'])->name('players.goal');
        Route::patch('players/{player}/active', [AdminPlayerController::class, 'toggleActive'])->name('players.toggle');
    });
});
