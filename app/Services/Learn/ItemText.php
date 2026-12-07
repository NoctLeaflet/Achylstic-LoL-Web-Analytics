<?php

namespace App\Services\Learn;

/**
 * Turns the item text of Riot (a small markup language) into plain lines.
 *
 * Data Dragon often does not carry the numbers of an effect (a value written
 * in the game itself shows up as "0 magic damage"), so such a number is
 * replaced by a note instead of being shown as zero.
 */
final class ItemText
{
    public const MISSING = '(angka ada di dalam game)';

    /**
     * @return array{stats: list<string>, effects: list<array{kind: string, name: string, text: string}>}
     */
    public function parse(string $description): array
    {
        $main = preg_match('/<mainText>(.*)<\/mainText>/s', $description, $match) ? $match[1] : $description;

        $stats = [];

        if (preg_match('/<stats>(.*?)<\/stats>/s', $main, $block)) {
            foreach (preg_split('/<br\s*\/?>/i', $block[1]) ?: [] as $line) {
                $line = $this->plain($line);

                if ($line !== '') {
                    $stats[] = $line;
                }
            }

            $main = str_replace($block[0], '', $main);
        }

        $effects = [];

        preg_match_all('/<(passive|active)>(.*?)<\/\1>(.*?)(?=<(?:passive|active)>|$)/s', $main, $found, PREG_SET_ORDER);

        foreach ($found as $effect) {
            $effects[] = [
                'kind' => $effect[1] === 'active' ? 'Aktif' : 'Pasif',
                'name' => $this->plain($effect[2]),
                'text' => $this->plain($effect[3]),
            ];
        }

        // An item with no named effect still has text worth showing.
        if ($effects === [] && ($rest = $this->plain($main)) !== '') {
            $effects[] = ['kind' => 'Efek', 'name' => '', 'text' => $rest];
        }

        return ['stats' => $stats, 'effects' => $effects];
    }

    private function plain(string $markup): string
    {
        $text = preg_replace('/<li>/i', ' • ', $markup);
        $text = strip_tags(preg_replace('/<br\s*\/?>/i', ' ', (string) $text));
        $text = preg_replace('/\b0 (magic|physical|true) damage( bonus)?/iu', self::MISSING, $text);

        return trim(preg_replace('/\s+/u', ' ', html_entity_decode((string) $text)));
    }
}
