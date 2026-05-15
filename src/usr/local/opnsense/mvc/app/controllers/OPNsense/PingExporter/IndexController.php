<?php
namespace OPNsense\PingExporter;

use OPNsense\Base\IndexController;

class IndexController extends IndexController
{
    public function indexAction()
    {
        $this->view->generalForm = $this->getForm('general');
    }
}
