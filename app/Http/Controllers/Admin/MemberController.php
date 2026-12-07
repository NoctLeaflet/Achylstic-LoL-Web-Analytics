<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Player;
use App\Services\Wallet\Wallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Admin page "Anggota": approve sign-ups, link accounts to players, reset passwords. */
class MemberController extends Controller
{
    private const TABS = [
        'aktif' => [Member::APPROVED],
        'menunggu' => [Member::WAITING],
        'nonaktif' => [Member::REJECTED, Member::INACTIVE],
    ];

    public function index(Request $request): View
    {
        $tab = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'aktif';

        $counts = [];
        foreach (self::TABS as $name => $statuses) {
            $counts[$name] = Member::whereIn('status', $statuses)->count();
        }

        $members = Member::with(['player', 'extraPlayers'])
            ->whereIn('status', self::TABS[$tab])
            ->orderBy('created_at')
            ->get();

        // A player can belong to one account only, so already linked players are not offered.
        $freePlayers = Player::whereDoesntHave('member')->whereNull('owner_member_id')->orderBy('display_name')->orderBy('game_name')->get();

        return view('admin.members', [
            'tab' => $tab,
            'counts' => $counts,
            'members' => $members,
            'freePlayers' => $freePlayers,
        ]);
    }

    public function approve(Member $member): RedirectResponse
    {
        $member->forceFill(['status' => Member::APPROVED, 'approved_at' => $member->approved_at ?? now()])->save();
        app(Wallet::class)->ensureStart($member);

        return $this->back($member->display_name.' disetujui dan sekarang bisa masuk.', 'aktif');
    }

    public function reject(Member $member): RedirectResponse
    {
        $member->forceFill(['status' => Member::REJECTED, 'player_id' => null])->save();

        return $this->back('Permintaan '.$member->display_name.' ditolak.', 'menunggu');
    }

    public function deactivate(Member $member): RedirectResponse
    {
        $member->forceFill(['status' => Member::INACTIVE])->save();

        return $this->back($member->display_name.' dinonaktifkan.', 'aktif');
    }

    public function reactivate(Member $member): RedirectResponse
    {
        $member->forceFill(['status' => Member::APPROVED, 'approved_at' => $member->approved_at ?? now()])->save();

        return $this->back($member->display_name.' diaktifkan lagi.', 'nonaktif');
    }

    /** Removes a rejected sign-up for good. Only rejected accounts qualify; active or inactive ones are never deleted. */
    public function destroy(Member $member): RedirectResponse
    {
        if ($member->status !== Member::REJECTED) {
            return $this->back('Hanya akun yang ditolak yang bisa dihapus.', 'nonaktif');
        }

        $name = $member->display_name;
        $member->delete();

        return $this->back('Akun '.$name.' dihapus.', 'nonaktif');
    }

    public function link(Request $request, Member $member): RedirectResponse
    {
        $data = $request->validate([
            'player_id' => ['nullable', 'integer', 'exists:players,id', 'unique:members,player_id,'.$member->id, Rule::notIn(Player::whereNotNull('owner_member_id')->pluck('id')->all())],
        ], [
            'player_id.unique' => 'Pemain itu sudah ditautkan ke akun lain.',
            'player_id.not_in' => 'Pemain itu sudah menjadi akun tambahan milik akun lain.',
        ]);

        $member->forceFill(['player_id' => $data['player_id'] ?? null])->save();

        return $this->back($data['player_id'] ?? null
            ? 'Tautan '.$member->display_name.' disimpan.'
            : 'Tautan '.$member->display_name.' dilepas.', 'aktif');
    }

    /** Adds a second account (e.g. a smurf) to a member, so the friend needs only one login. */
    public function addPlayer(Request $request, Member $member): RedirectResponse
    {
        $data = $request->validate([
            'player_id' => ['required', 'integer', 'exists:players,id', 'unique:members,player_id', Rule::unique('players', 'id')->where(fn ($query) => $query->whereNotNull('owner_member_id'))],
        ], [
            'player_id.required' => 'Pilih pemain yang mau ditambahkan.',
            'player_id.unique' => 'Pemain itu sudah ditautkan ke akun lain.',
        ]);

        Player::whereKey($data['player_id'])->update(['owner_member_id' => $member->id]);

        return $this->back('Akun tambahan untuk '.$member->display_name.' disimpan.', 'aktif');
    }

    public function removePlayer(Member $member, Player $player): RedirectResponse
    {
        if ($player->owner_member_id === $member->id) {
            $player->update(['owner_member_id' => null]);
        }

        return $this->back('Akun tambahan '.$member->display_name.' dilepas.', 'aktif');
    }

    /** Sets a new random password. It is shown once on this page and never stored in plain text. */
    public function resetPassword(Member $member): RedirectResponse
    {
        $password = Str::password(12, symbols: false);

        $member->update(['password' => $password]);

        return redirect()->route('admin.members', ['tab' => 'aktif'])
            ->with('status', 'Password '.$member->display_name.' diganti. Berikan password baru ini langsung kepadanya:')
            ->with('new_password', $password);
    }

    private function back(string $message, string $tab): RedirectResponse
    {
        return redirect()->route('admin.members', ['tab' => $tab])->with('status', $message);
    }
}
