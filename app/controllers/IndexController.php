<?php

namespace App\Controllers;

class IndexController extends ControllerBase
{
    public function indexAction(): void
    {
        $this->response->setContentType('text/html', 'UTF-8');
        $this->view->setVar('apiToken', $this->config->apiToken);
        $this->view->pick('products/index');
    }
}
