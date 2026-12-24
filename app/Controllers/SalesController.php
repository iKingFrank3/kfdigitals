<?php

namespace App\Controllers;

/**
 * Sales portal front controller (sales.kfdigitals.com).
 *
 * Every request funnels through the ported legacy front controller at
 * app/Legacy/sales/index.php, which routes '/', '/login', '/templates/<industry>',
 * '/pages/<username>', '/<username>', and the internal /api/blog|shop calls
 * itself — preserving the exact sales-site behaviour.
 */
class SalesController extends BaseController
{
    public function index()
    {
        $file = ROOTPATH . 'app/Legacy/sales/index.php';
        if (!is_file($file)) {
            return $this->response->setStatusCode(503)->setBody('<h1>Portal unavailable</h1>');
        }
        ob_start();
        try {
            require $file;
        } catch (\Throwable $e) {
            log_message('error', 'Sales front controller failed :: ' . $e->getMessage());
            ob_clean();
            return $this->response->setStatusCode(500)->setBody('<h1>Server Error</h1>');
        }
        $body = ob_get_clean();
        return $this->response->setBody($body);
    }
}
