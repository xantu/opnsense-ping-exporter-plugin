#!/usr/local/bin/php
<?php

require_once('config.inc');
require_once('util.inc');

use OPNsense\PingExporter\PingExporter;

$service = '/usr/local/etc/rc.d/ping_exporter';
$mode = $argv[1] ?? 'reconfigure';
if (!in_array($mode, ['start', 'stop', 'reconfigure'], true)) {
    fwrite(STDERR, "Unknown service action\n");
    exit(1);
}
$model = $mode === 'stop' ? null : new PingExporter();
if ($mode === 'start' && (string)$model->general->enabled !== '1') {
    fwrite(STDERR, "Enable Ping Exporter before starting it\n");
    exit(1);
}
if (
    $model !== null &&
    (string)$model->general->enabled === '1' &&
    trim((string)$model->general->config) === ''
) {
    fwrite(STDERR, "Please enter a non-empty YAML configuration before starting Ping Exporter\n");
    exit(1);
}
if ($model !== null && (string)$model->general->enabled === '1') {
    $address = (string)$model->general->listenaddress;
    if (filter_var($address, FILTER_VALIDATE_IP) === false) {
        fwrite(STDERR, "Please enter a valid IPv4 or IPv6 listen address\n");
        exit(1);
    }
    $port = (string)$model->general->port;
    if (!preg_match('/^[0-9]{1,5}$/D', $port) || (int)$port < 1 || (int)$port > 65535) {
        fwrite(STDERR, "Please enter a listen port between 1 and 65535\n");
        exit(1);
    }
}

$output = [];
exec("$service onestatus >/dev/null 2>&1", $output, $status);
if ($status === 0) {
    exec("$service onestop 2>&1", $output, $status);
    if ($status !== 0) {
        fwrite(STDERR, "Unable to stop Ping Exporter: " . implode("\n", $output) . "\n");
        exit(1);
    }
}

if ($mode !== 'stop') {
    if ((string)$model->general->enabled === '1') {
        $dir = '/usr/local/etc/ping_exporter';
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            fwrite(STDERR, "Unable to create $dir\n");
            exit(1);
        }
        if (file_put_contents($dir . '/config.yml', (string)$model->general->config, LOCK_EX) === false) {
            fwrite(STDERR, "Unable to write Ping Exporter configuration\n");
            exit(1);
        }
        $output = [];
        exec("$service onestart " . escapeshellarg($port) . " " . escapeshellarg($address) . " 2>&1", $output, $status);
        if ($status !== 0) {
            fwrite(STDERR, "Unable to start Ping Exporter: " . implode("\n", $output) . "\n");
            exit(1);
        }
        sleep(1);
        exec("$service onestatus >/dev/null 2>&1", $output, $status);
        if ($status !== 0) {
            fwrite(STDERR, "Ping Exporter exited during startup; see /var/log/ping_exporter.log\n");
            exit(1);
        }
    }
}

echo "done\n";
