#!/usr/local/bin/php
<?php

$path = '/var/log/ping_exporter.log';
if (!file_exists($path)) {
    echo json_encode(['result' => 'ok', 'content' => '', 'missing' => true]) . "\n";
    exit(0);
}

$output = [];
exec('/usr/bin/tail -n 200 ' . escapeshellarg($path) . ' 2>&1', $output, $status);
if ($status !== 0) {
    fwrite(STDERR, "Unable to read Ping Exporter logs: " . implode("\n", $output) . "\n");
    exit(1);
}

echo json_encode(
    ['result' => 'ok', 'content' => implode("\n", $output), 'missing' => false],
    JSON_INVALID_UTF8_SUBSTITUTE
) . "\n";
