<?php
declare(strict_types=1);
require __DIR__ . '/../src/SourceConversion.php';

use OneGTMLab\SourceConversion\SourceConversion;

$fail = 0;
function check(string $name, bool $ok): void { global $fail; echo ($ok ? 'ok   ' : 'FAIL ') . $name . "\n"; if (!$ok) { $fail++; } }
function throws(callable $f): bool { try { $f(); return false; } catch (InvalidArgumentException $e) { return true; } }

$csv = "source,stage\nlinkedin,lead\nlinkedin,mql\nlinkedin,sql\nlinkedin,won\nreferral,won\nreferral,sql\nwebinar,lead\nwebinar,lead\nwebinar,mql\n";
$by = SourceConversion::fromCsv($csv);
check('three sources sorted', array_keys($by) === ['linkedin', 'referral', 'webinar']);
check('won counts in every earlier stage', $by['referral'] === ['lead' => 2, 'mql' => 2, 'sql' => 2, 'won' => 1]);
check('linkedin funnel', $by['linkedin'] === ['lead' => 4, 'mql' => 3, 'sql' => 2, 'won' => 1]);
check('webinar never reached sql', $by['webinar']['sql'] === 0);
check('pct', SourceConversion::pct(1, 4) === '25.0%');
check('pct of zero is n/a', SourceConversion::pct(0, 0) === 'n/a');
$r = SourceConversion::report($by);
check('report has an ALL row', str_contains($r, 'ALL'));
check('ALL leads is 9', (bool) preg_match('/^ALL\s+9\s/m', $r));
check('blank source is named', array_keys(SourceConversion::fromCsv("source,stage\n,lead\n")) === ['(blank)']);
check('unknown stage rejected', throws(fn () => SourceConversion::fromCsv("source,stage\nx,maybe\n")));
check('missing column rejected', throws(fn () => SourceConversion::fromCsv("source\nx\n")));
check('empty rejected', throws(fn () => SourceConversion::fromCsv("source,stage\n")));
echo $r;
exit($fail);
