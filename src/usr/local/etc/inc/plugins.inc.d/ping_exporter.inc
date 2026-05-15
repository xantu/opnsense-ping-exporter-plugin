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
    ]];
}
