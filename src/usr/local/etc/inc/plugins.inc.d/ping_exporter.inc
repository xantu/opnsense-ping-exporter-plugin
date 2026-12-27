<?php
function ping_exporter_services()
{
    return [[
        'description' => gettext('Ping Exporter'),
        'configd'     => [
            'start'   => ['ping_exporter start'],
            'stop'    => ['ping_exporter stop'],
            'restart' => ['ping_exporter reconfigure'],
        ],
        'name' => 'ping_exporter',
        'pidfile' => '/var/run/ping_exporter.pid',
    ]];
}

function ping_exporter_configure()
{
    return ['bootup' => ['ping_exporter_bootup']];
}

function ping_exporter_bootup($verbose = false)
{
    $result = trim((new \OPNsense\Core\Backend())->configdRun('ping_exporter reconfigure'));
    if ($result !== 'done') {
        error_log('Ping Exporter boot configuration failed: ' . $result);
    }
}
