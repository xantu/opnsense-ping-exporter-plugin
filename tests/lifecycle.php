<?php

$source = __DIR__ . '/../src/usr/local/opnsense/scripts/OPNsense/PingExporter/reconfigure.php';
$dir = sys_get_temp_dir() . '/ping-exporter-test-' . bin2hex(random_bytes(8));
mkdir($dir);
mkdir("$dir/config");

file_put_contents("$dir/config.inc", <<<'PHP'
<?php
namespace OPNsense\PingExporter;
class PingExporter {
    public $general;
    public function __construct() {
        $this->general = (object) [
            'enabled' => getenv('TEST_ENABLED'),
            'config' => getenv('TEST_CONFIG'),
            'port' => getenv('TEST_PORT'),
        ];
    }
}
PHP);
file_put_contents("$dir/util.inc", "<?php\n");
file_put_contents("$dir/service", <<<'SH'
#!/bin/sh
case "$1" in
    onestatus) test -f "$TEST_RUNNING" ;;
    onestop) rm -f "$TEST_RUNNING" ;;
    onestart)
        printf '%s' "$2" > "$TEST_PORT_FILE"
        if [ "$TEST_FAIL_START" = 1 ]; then exit 1; fi
        if [ "$TEST_EXIT_EARLY" != 1 ]; then touch "$TEST_RUNNING"; fi
        ;;
    *) exit 1 ;;
esac
SH);
chmod("$dir/service", 0755);
file_put_contents("$dir/reconfigure.php", str_replace(
    ['/usr/local/etc/rc.d/ping_exporter', '/usr/local/etc/ping_exporter'],
    ["$dir/service", "$dir/config"],
    file_get_contents($source)
));
file_put_contents("$dir/rc", str_replace(
    '. /etc/rc.subr',
    "load_rc_config() { :; }\nrun_rc_command() { printf '%s\\n' \"\$command_args\"; }",
    file_get_contents(__DIR__ . '/../src/usr/local/etc/rc.d/ping_exporter')
));

function runAction($dir, $mode, $enabled, $config = '', $extra = [])
{
    $env = array_merge(getenv(), [
        'TEST_RUNNING' => "$dir/running",
        'TEST_ENABLED' => $enabled,
        'TEST_CONFIG' => $config,
        'TEST_PORT' => '9427',
        'TEST_PORT_FILE' => "$dir/port",
        'TEST_FAIL_START' => '0',
        'TEST_EXIT_EARLY' => '0',
    ], $extra);
    $process = proc_open(
        [PHP_BINARY, '-d', "include_path=$dir", "$dir/reconfigure.php", $mode],
        [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        null,
        $env
    );
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    return [proc_close($process), trim($stdout), trim($stderr)];
}

function check($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function runRc($dir, $args)
{
    $process = proc_open(array_merge(['/bin/sh', "$dir/rc"], $args), [
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ], $pipes);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    return [proc_close($process), trim($stdout), trim($stderr)];
}

try {
    foreach ([['onestart', '1'], ['onestart', '65535'], ['onestart']] as $args) {
        [$status, $stdout] = runRc($dir, $args);
        $port = $args[1] ?? '9427';
        check($status === 0 && str_contains($stdout, "--web.listen-address=:$port"), 'RC command omitted the listen port');
    }
    foreach (['0', '65536', '123;echo bad', '999999'] as $port) {
        [$status] = runRc($dir, ['onestart', $port]);
        check($status !== 0, 'RC command accepted an invalid port');
    }

    [$status] = runAction($dir, 'reconfigure', '0');
    check($status === 0 && !file_exists("$dir/running"), 'Disabled reconfigure started the service');

    [$status] = runAction($dir, 'start', '0');
    check($status !== 0, 'Disabled service was allowed to start');

    [$status, $stdout] = runAction($dir, 'reconfigure', '1', "targets:\n  - 127.0.0.1\n");
    check($status === 0 && $stdout === 'done' && file_exists("$dir/running"), 'Enabled service did not start');
    check(file_get_contents("$dir/config/config.yml") === "targets:\n  - 127.0.0.1\n", 'Configuration was not written');
    check(file_get_contents("$dir/port") === '9427', 'Default listen port was not passed to the service');

    foreach (['0', '65536', '', '9427;echo bad', '999999'] as $port) {
        [$status, $stdout, $stderr] = runAction($dir, 'reconfigure', '1', 'targets: []', ['TEST_PORT' => $port]);
        check($status !== 0 && str_contains($stderr, 'listen port'), 'Invalid port was not rejected');
        check(file_exists("$dir/running"), 'Invalid port stopped the running service');
        check(file_get_contents("$dir/config/config.yml") === "targets:\n  - 127.0.0.1\n", 'Invalid port overwrote the active configuration');
    }

    [$status] = runAction($dir, 'reconfigure', '1', 'targets: []', ['TEST_PORT' => '12345']);
    check($status === 0 && file_get_contents("$dir/port") === '12345', 'Custom listen port was not applied');
    [$status] = runAction($dir, 'reconfigure', '1', "targets:\n  - 127.0.0.1\n");
    check($status === 0 && file_get_contents("$dir/port") === '9427', 'Listen port was not restored');

    foreach (['', " \n\t"] as $config) {
        foreach (['start', 'reconfigure'] as $action) {
            [$status, $stdout, $stderr] = runAction($dir, $action, '1', $config);
            check($status !== 0 && str_contains($stderr, 'non-empty YAML'), 'Empty config was not rejected');
            check(file_exists("$dir/running"), 'Empty config stopped the running service');
            check(file_get_contents("$dir/config/config.yml") === "targets:\n  - 127.0.0.1\n", 'Empty config overwrote the active configuration');
        }
    }

    [$status] = runAction($dir, 'reconfigure', '0');
    check($status === 0 && !file_exists("$dir/running"), 'Disabling did not stop the service');

    [$status] = runAction($dir, 'start', '1', 'targets: []', ['TEST_FAIL_START' => '1']);
    check($status !== 0, 'Start failure was not reported');
    [$status] = runAction($dir, 'start', '1', 'targets: []', ['TEST_EXIT_EARLY' => '1']);
    check($status !== 0, 'Early exporter exit was not reported');

    [$status] = runAction($dir, 'start', '1', 'targets: []');
    check($status === 0 && file_exists("$dir/running"), 'Manual start failed');
    [$status] = runAction($dir, 'stop', '1');
    check($status === 0 && !file_exists("$dir/running"), 'Manual stop failed');
    echo "Lifecycle tests passed\n";
} finally {
    foreach (glob("$dir/config/*") as $file) {
        unlink($file);
    }
    rmdir("$dir/config");
    foreach (glob("$dir/*") as $file) {
        unlink($file);
    }
    rmdir($dir);
}
