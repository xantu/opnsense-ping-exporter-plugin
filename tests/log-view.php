<?php

namespace OPNsense\Base {
    class IndexController
    {
        public $view;
    }
}

namespace {
    require __DIR__ . '/../src/usr/local/opnsense/mvc/app/controllers/OPNsense/PingExporter/IndexController.php';
    $controller = new \OPNsense\PingExporter\IndexController();
    $controller->view = new class {
        public $template;
        public $module;
        public $scope;
        public $service;
        public $default_log_severity;
        public function pick($template)
        {
            $this->template = $template;
        }
    };
    $controller->logsAction();
    $view = $controller->view;
    if (
        $view->template !== 'OPNsense/Diagnostics/log' ||
        $view->module !== 'core' ||
        $view->scope !== 'pingexporter' ||
        $view->default_log_severity !== 'Notice'
    ) {
        throw new \RuntimeException('Native log viewer configuration does not match the syslog destination');
    }
    echo "Native log viewer test passed\n";
}
