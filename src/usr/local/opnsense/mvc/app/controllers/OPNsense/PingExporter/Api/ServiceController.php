<?php
namespace OPNsense\PingExporter\Api;

use OPNsense\Base\ApiMutableModelControllerBase;
use OPNsense\Core\Backend;

class ServiceController extends ApiMutableModelControllerBase
{
    protected static $internalModelClass = '\OPNsense\PingExporter\PingExporter';
    protected static $internalModelName  = 'ping_exporter';

    public function startAction()
    {
        if (!$this->request->isPost()) {
            return ['result' => 'failed'];
        }
        $this->sessionClose();
        return ['result' => trim((new Backend())->configdRun('ping_exporter start'))];
    }

    public function stopAction()
    {
        if (!$this->request->isPost()) {
            return ['result' => 'failed'];
        }
        $this->sessionClose();
        return ['result' => trim((new Backend())->configdRun('ping_exporter stop'))];
    }

    public function reconfigureAction()
    {
        if (!$this->request->isPost()) {
            return ['result' => 'failed'];
        }
        $this->sessionClose();
        return ['result' => trim((new Backend())->configdRun('ping_exporter reconfigure'))];
    }

    public function statusAction()
    {
        $this->sessionClose();
        $result = trim((new Backend())->configdRun('ping_exporter status'));
        return ['result' => in_array($result, ['running', 'stopped'], true) ? $result : 'failed'];
    }
}
