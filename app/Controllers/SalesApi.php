<?php

namespace App\Controllers;

/**
 * Sales portal API dispatcher.
 *
 * Public sales-side endpoints live in app/Legacy/sales/api/. Blog and shop
 * endpoints self-dispatch on the request URI (/api/blog/posts, etc.);
 * the remaining api/*.php files are include endpoints that read php://input
 * or query params directly.
 */
class SalesApi extends BaseController
{
    private const API_DIR = ROOTPATH . 'app/Legacy/sales/api/';

    /** /api/blog/* — public blog content for published sites. */
    public function blog(?string $sub = null)
    {
        return $this->run(self::API_DIR . 'blog_api.php');
    }

    /** /api/shop/* — public store products/checkout/order for published sites. */
    public function shop(?string $sub = null)
    {
        return $this->run(self::API_DIR . 'shop_api.php');
    }

    /**
     * /api/<script> — include endpoint.
     * E.g. /api/create_checkout_session.php, /api/webhook_handler.php,
     * /api/complete_signup.php, /api/create_lead_and_checkout.php,
     * /api/create_chatbot_subscription.php, /api/log_chatbot.php.
     */
    public function dispatch(string $script = '')
    {
        $script = basename($script);            // traversal guard
        if ($script === '' || str_contains($script, '..')) {
            return $this->response->setStatusCode(400)->setJSON([
                'success' => false,
                'message' => 'Invalid endpoint',
            ]);
        }
        if (!str_ends_with($script, '.php')) {
            $script .= '.php';
        }
        return $this->run(self::API_DIR . $script);
    }

    private function run(string $file)
    {
        if (!is_file($file)) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => 'Endpoint not found',
            ]);
        }
        ob_start();
        try {
            require $file;
        } catch (\Throwable $e) {
            log_message('error', 'Sales API endpoint failed ' . $file . ' :: ' . $e->getMessage());
            ob_clean();
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => 'Server error',
            ]);
        }
        $body = ob_get_clean();
        return $this->response->setBody($body);
    }
}
