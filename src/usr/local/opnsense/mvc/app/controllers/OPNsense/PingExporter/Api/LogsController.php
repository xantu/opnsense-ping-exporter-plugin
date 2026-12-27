<?php
namespace OPNsense\PingExporter\Api;

use OPNsense\Base\ApiControllerBase;
use OPNsense\Core\Backend;

class LogsController extends ApiControllerBase
{
    public function getAction()
    {
        if (!$this->request->isGet()) {
            return ['result' => 'failed', 'message' => gettext('Use GET to retrieve logs.')];
        }
        $response = json_decode((new Backend())->configdRun('ping_exporter logs'), true);
        if (
            !is_array($response) ||
            ($response['result'] ?? null) !== 'ok' ||
            !is_string($response['content'] ?? null)
        ) {
            return ['result' => 'failed', 'message' => gettext('Unable to read Ping Exporter logs. Check the system logs.')];
        }
        return $response;
    }
}
