<?php

namespace App\Services\Discord;

use App\Models\Loan;
use App\Models\Member;
use App\Services\Fun\DailyGuess;
use App\Services\Wallet\Loans;
use Illuminate\Support\Collection;

/**
 * The Monday note about Bank Poro: the richest members, the "Penghoetang" and the negative balances,
 * each with a joke. Pure formatting: nothing is sent from here. Member names are escaped for Discord markdown.
 */
final class BankReport
{
    private const AMBER = 0xF59E0B;

    private const MEDALS = ['🥇', '🥈', '🥉'];

    /** How many of the richest members are listed. */
    private const TOP = 3;

    /** Negative balances listed before the rest is only counted. */
    private const NEGATIVE_LIMIT = 5;

    public function __construct(private readonly Loans $loans, private readonly QuipPicker $quips) {}

    /**
     * The embed, or null when nobody has coins yet (there is nothing to say).
     *
     * @return array<string, mixed>|null
     */
    public function embed(): ?array
    {
        $rich = Member::where('status', Member::APPROVED)->where('coins', '>', 0)->orderByDesc('coins')->orderBy('id')->limit(self::TOP)->get();

        if ($rich->isEmpty()) {
            return null;
        }

        $debtors = $this->loans->debtors();
        $fields = [['name' => '👑 Member terkaya', 'value' => $this->richLines($rich)."\n*".$this->quip('bank_rich').'*']];

        if ($debtors->isEmpty()) {
            $description = 'Minggu ini tidak ada yang berutang. Aman semua. 🎉'."\n*".$this->quip('bank_quiet').'*';
        } else {
            $description = 'Laporan keuangan resmi dari bank yang sama sekali tidak punya hati.';
            $fields[] = ['name' => '💸 Penghoetang', 'value' => $this->debtorText($debtors)."\n*".$this->quip('bank_debtor').'*'];

            $negative = $this->negativeText();

            if ($negative !== null) {
                $fields[] = ['name' => '⚠️ Saldo minus', 'value' => $negative."\n*".$this->quip('bank_negative').'*'];
            }
        }

        return array_filter([
            'title' => '🏦 Kabar Bank Poro minggu ini',
            'description' => $description,
            'url' => DiscordText::siteUrl('ranking'),
            'color' => self::AMBER,
            'fields' => $fields,
            'footer' => ['text' => config('app.name').' · Poro Coin'],
            'timestamp' => now()->toIso8601String(),
        ], fn ($value) => $value !== null);
    }

    /** @param  Collection<int, Member>  $rich */
    private function richLines($rich): string
    {
        return $rich->values()->map(fn (Member $m, int $i) => self::MEDALS[$i].' '.($i === 0 ? '**'.$this->name($m).'**' : $this->name($m)).': '.$this->number($m->coins).' koin')->implode("\n");
    }

    /** @param  Collection<int, int>  $debtors  debt per member id, biggest first */
    private function debtorText($debtors): string
    {
        $holder = Member::find($debtors->keys()->first());
        $loan = Loan::where('member_id', $holder->id)->where('status', Loan::ACTIVE)->first();
        $text = '**'.$this->name($holder).'** berutang paling banyak: '.$this->number($debtors->first()).' koin';

        if ($loan !== null) {
            $text .= ' (pinjaman aktif, jatuh tempo '.$loan->due_at->copy()->setTimezone(DailyGuess::TIMEZONE)->translatedFormat('l j M').')';
        } else {
            $text .= ' (saldo minus)';
        }

        $text .= '.';
        $others = Loan::where('status', Loan::ACTIVE)->where('member_id', '!=', $holder->id)->count();

        if ($others > 0) {
            $text .= "\n".$this->count($others).' pinjaman lain masih berjalan, total utang grup '.$this->number((int) $debtors->sum()).' koin.';
        }

        return $text;
    }

    private function negativeText(): ?string
    {
        $rows = Member::where('status', Member::APPROVED)->where('coins', '<', 0)->orderBy('coins')->orderBy('id')->get();

        if ($rows->isEmpty()) {
            return null;
        }

        $lines = $rows->take(self::NEGATIVE_LIMIT)->map(fn (Member $m) => $this->name($m).' (−'.$this->number(abs($m->coins)).')')->implode(', ');
        $more = $rows->count() - self::NEGATIVE_LIMIT;

        return $lines.($more > 0 ? ' dan '.$more.' lainnya' : '').' harus klaim bonus harian untuk pulih.';
    }

    private function quip(string $category): string
    {
        return (string) $this->quips->pick([$category], []);
    }

    private function name(Member $member): string
    {
        return DiscordText::escape($member->display_name);
    }

    private function number(int $n): string
    {
        return number_format($n, 0, ',', '.');
    }

    private function count(int $n): string
    {
        return $n === 1 ? 'Satu' : (string) $n;
    }
}
