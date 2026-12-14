<?php
declare(strict_types=1);
$xml = simplexml_load_file($argv[1] ?? 'coverage/clover-cia.xml');
if (!$xml) {
	fwrite(STDERR, "no clover\n");
	exit(1);
}
$filter = $argv[2] ?? '';
foreach ($xml->xpath('//file') ?: array() as $file) {
	$path = (string) $file['name'];
	if ($filter !== '' && !str_contains($path, $filter)) {
		continue;
	}
	$unc = array();
	foreach ($file->line as $line) {
		if ((string) $line['type'] !== 'stmt') {
			continue;
		}
		if ((int) $line['count'] === 0) {
			$unc[] = (int) $line['num'];
		}
	}
	if ($unc === array()) {
		continue;
	}
	echo $path . PHP_EOL;
	echo implode(',', $unc) . PHP_EOL . PHP_EOL;
}