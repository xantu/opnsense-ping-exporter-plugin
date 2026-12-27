<?php

$dir = sys_get_temp_dir() . '/ping-exporter-logs-test-' . bin2hex(random_bytes(8));
mkdir($dir);
$path = "$dir/exporter.log";
file_put_contents("$dir/logs.php", str_replace(
    '/var/log/ping_exporter.log',
    $path,
    file_get_contents(__DIR__ . '/../src/usr/local/opnsense/scripts/OPNsense/PingExporter/logs.php')
));

function readLogs($dir)
{
    $output = [];
    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg("$dir/logs.php"), $output, $status);
    if ($status !== 0) {
        throw new RuntimeException('Log helper failed');
    }
    return json_decode(implode("\n", $output), true, 512, JSON_THROW_ON_ERROR);
}

try {
    $result = readLogs($dir);
    if (!$result['missing'] || $result['content'] !== '') {
        throw new RuntimeException('Missing log file was not reported');
    }
    file_put_contents($path, '');
    $result = readLogs($dir);
    if ($result['missing'] || $result['content'] !== '') {
        throw new RuntimeException('Empty log file was not distinguished from a missing file');
    }
    $lines = array_map(fn($n) => "line $n", range(1, 205));
    $lines[204] = '<script>not markup</script>';
    file_put_contents($path, implode("\n", $lines) . "\n");
    $result = readLogs($dir);
    if ($result['content'] !== implode("\n", array_slice($lines, -200))) {
        throw new RuntimeException('Log helper did not return the latest 200 lines verbatim');
    }
    echo "Log helper tests passed\n";
} finally {
    foreach (glob("$dir/*") as $file) {
        unlink($file);
    }
    rmdir($dir);
}
