<?php
declare(strict_types=1);

$clover = $argv[1] ?? __DIR__ . '/../coverage/clover.xml';
$xml    = simplexml_load_file($clover);
if ($xml === false) {
	fwrite(STDERR, "Cannot load $clover\n");
	exit(1);
}
$files = array();
foreach ($xml->project->file as $f) {
	$name = str_replace('\\', '/', (string) $f['name']);
	$m    = $f->metrics;
	$total = (int) $m['statements'];
	if ($total === 0) {
		continue;
	}
	$covered = (int) $m['coveredstatements'];
	$pct     = $covered / $total * 100;
	if ($pct < 100.0) {
		$files[] = array(
			'path'  => $name,
			'pct'   => $pct,
			'miss'  => $total - $covered,
			'total' => $total,
			'hit'   => $covered,
		);
	}
}
usort(
	$files,
	static function (array $a, array $b): int {
		return $b['miss'] <=> $a['miss'];
	}
);
foreach ($files as $row) {
	printf(
		"%.1f%% (%d/%d) miss=%d %s\n",
		$row['pct'],
		$row['hit'],
		$row['total'],
		$row['miss'],
		$row['path']
	);
}
echo 'Files under 100%: ' . count($files) . "\n";