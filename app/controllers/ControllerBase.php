<?php

namespace App\Controllers;

use Phalcon\Http\Response;
use Phalcon\Mvc\Controller;

class ControllerBase extends Controller
{
    protected function sendJson(array $payload, int $status = 200, array $extraHeaders = []): Response
    {
        $this->response->setStatusCode($status);
        $this->response->setJsonContent($payload);

        foreach ($extraHeaders as $name => $value) {
            $this->response->setHeader($name, $value);
        }

        return $this->response;
    }

    protected function sendError(string $message, int $status = 400, array $details = []): Response
    {
        $payload = ['error' => $message];

        if ($details !== []) {
            $payload['details'] = $details;
        }

        return $this->sendJson($payload, $status);
    }
}
