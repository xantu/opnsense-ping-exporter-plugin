<?php
namespace OPNsense\PingExporter\Api;

use OPNsense\Base\ApiMutableModelControllerBase;
use OPNsense\Core\Backend;

class ServiceController extends ApiMutableModelControllerBase
{
    protected static $internalModelClass = '\OPNsense\PingExporter\PingExporter';
    protected static $internalModelName  = 'ping_exporter';

    protected function validate($node = null, $prefix = null, $validateFullModel = false)
    {
        return parent::validate($node, $prefix, true);
    }

    public function startAction()
    {
        if (!$this->request->isPost()) {
            return ['result' => 'failed'];
        }
        return ['result' => trim((new Backend())->configdRun('ping_exporter start'))];
    }

    public function stopAction()
    {
        if (!$this->request->isPost()) {
            return ['result' => 'failed'];
        }
        return ['result' => trim((new Backend())->configdRun('ping_exporter stop'))];
    }

    public function reconfigureAction()
    {
        if (!$this->request->isPost()) {
            return ['result' => 'failed'];
        }
        return ['result' => trim((new Backend())->configdRun('ping_exporter reconfigure'))];
    }

    public function restartAction()
    {
        return $this->reconfigureAction();
    }

    public function statusAction()
    {
        $result = trim((new Backend())->configdRun('ping_exporter status'));
        $status = in_array($result, ['running', 'stopped'], true) ? $result : 'failed';
        return [
            'result' => $status,
            'status' => $status,
            'widget' => [
                'caption_restart' => gettext('Restart'),
                'caption_start' => gettext('Start'),
                'caption_stop' => gettext('Stop'),
            ],
        ];
    }
}
