<?php
declare(strict_types=1);

$clover = $argv[1] ?? (__DIR__ . '/../coverage/clover.xml');
$xml    = simplexml_load_file($clover);
if ($xml === false) {
	fwrite(STDERR, "Cannot read clover: {$clover}\n");
	exit(1);
}

$files = array();
foreach ($xml->project->file as $f) {
	$m       = $f->metrics;
	$stmts   = (int) $m['statements'];
	$covered = (int) $m['coveredstatements'];
	if ($stmts === 0) {
		continue;
	}
	$pct = $covered / $stmts * 100;
	if ($pct < 100) {
		$files[] = array(
			'name'    => (string) $f['name'],
			'miss'    => $stmts - $covered,
			'pct'     => round($pct, 1),
			'covered' => $covered,
			'stmts'   => $stmts,
		);
	}
}
usort(
	$files,
	static function (array $a, array $b): int {
		return $b['miss'] <=> $a['miss'];
	}
);

foreach (array_slice($files, 0, 50) as $row) {
	echo sprintf(
		"%4d miss | %5.1f%% | %4d/%4d | %s\n",
		$row['miss'],
		$row['pct'],
		$row['covered'],
		$row['stmts'],
		$row['name']
	);
}

$total_covered = 0;
$total_stmts   = 0;
foreach ($xml->project->file as $f) {
	$m = $f->metrics;
	$total_stmts   += (int) $m['statements'];
	$total_covered += (int) $m['coveredstatements'];
}
echo sprintf(
	"TOTAL %d/%d = %.2f%%\n",
	$total_covered,
	$total_stmts,
	$total_stmts > 0 ? ( $total_covered / $total_stmts * 100 ) : 0
);