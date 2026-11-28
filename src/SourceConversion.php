<?php
declare(strict_types=1);

namespace OneGTMLab\SourceConversion;

/**
 * Funnel conversion by lead source. Each lead is recorded with the furthest stage it reached
 * (lead, mql, sql or won); a lead that reached a later stage counts in every earlier one.
 */
final class SourceConversion
{
    public const STAGES = ['lead' => 0, 'mql' => 1, 'sql' => 2, 'won' => 3];

    /** @return array<string, array{lead:int,mql:int,sql:int,won:int}> */
    public static function fromCsv(string $csv): array
    {
        $lines = preg_split('/\r\n|\n|\r/', trim($csv)) ?: [];
        if (count($lines) < 2) {
            throw new \InvalidArgumentException('need a header row and at least one lead');
        }
        $head = array_map(fn ($h) => strtolower(trim($h)), str_getcsv(array_shift($lines), ',', '"', ''));
        $si = array_search('source', $head, true);
        $fi = array_search('stage', $head, true);
        if ($si === false || $fi === false) {
            throw new \InvalidArgumentException('the CSV needs source and stage columns');
        }
        $out = [];
        foreach ($lines as $n => $line) {
            if (trim($line) === '') {
                continue;
            }
            $f = str_getcsv($line, ',', '"', '');
            $stage = strtolower(trim($f[$fi] ?? ''));
            if (!isset(self::STAGES[$stage])) {
                throw new \InvalidArgumentException('line ' . ($n + 2) . ": unknown stage '" . ($f[$fi] ?? '') . "' (use lead, mql, sql, won)");
            }
            $src = trim($f[$si] ?? '');
            $src = $src === '' ? '(blank)' : $src;
            $out[$src] ??= ['lead' => 0, 'mql' => 0, 'sql' => 0, 'won' => 0];
            foreach (self::STAGES as $name => $rank) {
                if ($rank <= self::STAGES[$stage]) {
                    $out[$src][$name]++;
                }
            }
        }
        ksort($out, SORT_NATURAL | SORT_FLAG_CASE);
        return $out;
    }

    public static function pct(int $part, int $whole): string
    {
        return $whole === 0 ? 'n/a' : sprintf('%.1f%%', 100 * $part / $whole);
    }

    /** @param array<string, array{lead:int,mql:int,sql:int,won:int}> $by */
    public static function report(array $by): string
    {
        $tot = ['lead' => 0, 'mql' => 0, 'sql' => 0, 'won' => 0];
        foreach ($by as $c) {
            foreach ($c as $k => $v) {
                $tot[$k] += $v;
            }
        }
        $rows = $by;
        if (count($by) > 1) {
            $rows['ALL'] = $tot;
        }
        $o = sprintf("%-14s %6s %5s %5s %5s  %8s %8s %8s %9s\n", 'source', 'leads', 'mql', 'sql', 'won', 'lead>mql', 'mql>sql', 'sql>won', 'lead>won');
        foreach ($rows as $name => $c) {
            $o .= sprintf("%-14s %6d %5d %5d %5d  %8s %8s %8s %9s\n", $name, $c['lead'], $c['mql'], $c['sql'], $c['won'],
                self::pct($c['mql'], $c['lead']), self::pct($c['sql'], $c['mql']), self::pct($c['won'], $c['sql']), self::pct($c['won'], $c['lead']));
        }
        return $o;
    }
}
