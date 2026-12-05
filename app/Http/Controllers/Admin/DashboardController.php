<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Player;
use App\Models\RankSnapshot;
use App\Services\Admin\AdminOverview;
use App\Services\Backup\DatabaseBackup;
use App\Services\Riot\KeyHealth;
use App\Services\Stats\RankGoal;
use App\Services\Sync\SchedulerHeartbeat;
use App\Services\Sync\SyncStatus;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(AdminOverview $overview, SchedulerHeartbeat $heartbeat): View
    {
        // Shown players first, hidden ones at the end; oldest first within each group.
        $players = Player::withCount('participations')->orderByDesc('is_active')->orderBy('id')->get();
        $sync = app(SyncStatus::class)->get();
        $keyRejection = app(KeyHealth::class)->rejection();
        $scheduler = ['alive' => $heartbeat->alive(), 'last' => $heartbeat->lastBeat()];
        $backup = app(DatabaseBackup::class)->latest();

        return view('admin.dashboard', [
            'players' => $players,
            'profiles' => $overview->profiles($players),
            'health' => $overview->health($scheduler, $keyRejection, $sync, $backup),
            'platforms' => config('services.riot.platforms'),
            'defaultPlatform' => config('services.riot.platform'),
            'sync' => $sync,
            'keyRejection' => $keyRejection,
            'goalOptions' => RankGoal::options(),
            'scheduler' => $scheduler,
            'backup' => $backup,
            'lastRankSnapshot' => RankSnapshot::query()->max('captured_at'),
        ]);
    }
}
