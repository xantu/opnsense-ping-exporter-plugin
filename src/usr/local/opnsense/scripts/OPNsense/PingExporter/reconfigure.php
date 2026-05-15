#!/usr/local/bin/php
<?php

require_once('config.inc');
require_once('util.inc');

use OPNsense\PingExporter\PingExporter;

$model = new PingExporter();
$configYaml = (string)$model->general->config;

$dir = '/usr/local/etc/ping_exporter';
if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}
file_put_contents($dir . '/config.yml', $configYaml);

$cmd = '/bin/pkill -TERM ping_exporter 2>/dev/null; sleep 1; /usr/local/bin/ping_exporter --config.path=' . escapeshellarg($dir . '/config.yml') . ' &';
exec($cmd);

echo "done\n";
