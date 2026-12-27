<?php
namespace OPNsense\PingExporter;

use OPNsense\Base\IndexController as BaseIndexController;

class IndexController extends BaseIndexController
{
    public function indexAction()
    {
        $this->view->pick('OPNsense/PingExporter/index');
        $this->view->generalForm = $this->getForm('general');
    }

    public function logsAction()
    {
        $this->view->pick('OPNsense/PingExporter/logs');
    }
}
