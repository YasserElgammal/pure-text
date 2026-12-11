<?php

namespace YasserElgammal\PureText\Services;

class MatchAnalyzer
{
    /** @param array<int, string> $patterns
     * @return array<int, string>|null
     */
    public function matches(string $text, array $patterns): ?array
    {
        $found = [];
        foreach ($patterns as $pattern) {
            $result = preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE);
            if ($result === false) {
                return null;
            }
            foreach ($matches[0] ?? [] as [$match, $offset]) {
                $found[] = ['match' => $match, 'offset' => $offset, 'length' => strlen($match)];
            }
        }
        usort($found, static fn (array $a, array $b): int => ($a['offset'] <=> $b['offset']) ?: ($b['length'] <=> $a['length']));
        $result = [];
        $end = -1;
        foreach ($found as $item) {
            if ($item['offset'] < $end) {
                continue;
            }
            $result[] = $item['match'];
            $end = $item['offset'] + $item['length'];
        }

        return $result;
    }
}
