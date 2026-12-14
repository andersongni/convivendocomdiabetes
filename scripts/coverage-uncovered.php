<?php
declare(strict_types=1);
$xml = simplexml_load_file($argv[1] ?? 'coverage/clover-cia.xml');
if (!$xml) {
	fwrite(STDERR, "no clover\n");
	exit(1);
}
$files = $xml->xpath('//file') ?: array();
foreach ($files as $file) {
	$path = (string) $file['name'];
	$stmts = 0;
	$cov = 0;
	$unc = array();
	foreach ($file->line as $line) {
		if ((string) $line['type'] !== 'stmt') {
			continue;
		}
		$stmts++;
		if ((int) $line['count'] > 0) {
			$cov++;
		} else {
			$unc[] = (int) $line['num'];
		}
	}
	if ($stmts === 0 || $cov === $stmts) {
		continue;
	}
	echo basename($path) . " {$cov}/{$stmts} unc:" . implode(',', array_slice($unc, 0, 50));
	if (count($unc) > 50) {
		echo '...+' . (count($unc) - 50);
	}
	echo PHP_EOL;
}
