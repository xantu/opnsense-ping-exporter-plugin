<?php

namespace OPNsense\Base {
    class ApiControllerBase
    {
        public $request;
    }

    class ApiMutableModelControllerBase extends ApiControllerBase {}
}

namespace OPNsense\Core {
    class Backend
    {
        public static $response = '';
        public static $events = [];

        public function configdRun($event)
        {
            self::$events[] = $event;
            return self::$response;
        }
    }
}

namespace OPNsense\PingExporter\Api {
    function gettext($message)
    {
        return $message;
    }
}

namespace {
    require __DIR__ . '/../src/usr/local/opnsense/mvc/app/controllers/OPNsense/PingExporter/Api/ServiceController.php';

    use OPNsense\Core\Backend;
    use OPNsense\PingExporter\Api\ServiceController;

    $controller = new ServiceController();
    $controller->request = new class {
        public $post = true;
        public function isPost()
        {
            return $this->post;
        }
    };

    foreach (['start', 'stop', 'reconfigure'] as $action) {
        Backend::$response = "done\n";
        $result = $controller->{$action . 'Action'}();
        if ($result !== ['result' => 'done'] || end(Backend::$events) !== "ping_exporter $action") {
            throw new RuntimeException("API $action failed");
        }
    }
    Backend::$response = "done\n";
    if ($controller->restartAction() !== ['result' => 'done'] || end(Backend::$events) !== 'ping_exporter reconfigure') {
        throw new RuntimeException('API restart failed');
    }
    foreach (['running', 'stopped', 'Execute error', ''] as $response) {
        Backend::$response = $response;
        $expected = in_array($response, ['running', 'stopped'], true) ? $response : 'failed';
        $result = $controller->statusAction();
        if ($result['result'] !== $expected || $result['status'] !== $expected || empty($result['widget']['caption_restart'])) {
            throw new RuntimeException("API status failed for '$response'");
        }
    }
    $controller->request->post = false;
    $events = Backend::$events;
    foreach (['start', 'stop', 'reconfigure', 'restart'] as $action) {
        if ($controller->{$action . 'Action'}() !== ['result' => 'failed'] || Backend::$events !== $events) {
            throw new RuntimeException("API $action accepted a non-POST request");
        }
    }
    echo "Service API tests passed\n";
}
