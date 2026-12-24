<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Customer-portal auth gate.
 *
 * Customer sessions are still owned by the legacy auth stack
 * (app/Legacy/main/assets/php/auth.php) which stores the user row in
 * $_SESSION['user'] under its own session name ('kfdigitals_session',
 * env SESSION_NAME). CI4's session service never sees it, so this
 * filter boots the legacy-named session itself. It must run BEFORE the
 * csrf filter — declared ahead of it in Filters::$filters — otherwise
 * CI4's session starts first under the wrong cookie name.
 */
class AccountAuth implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        self::bootSession();

        if (empty($_SESSION['user']['id'])) {
            $path = $request->getUri()->getPath();
            return redirect()->to('/login?redirect=' . urlencode('/' . ltrim($path, '/')));
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }

    /**
     * Start the legacy-named PHP session exactly the way
     * Legacy/main/assets/php/config.php::init_session() does.
     */
    public static function bootSession(): void
    {
        if (session_status() !== PHP_SESSION_NONE) {
            return;
        }
        session_name(env('SESSION_NAME', 'kfdigitals_session'));
        session_set_cookie_params([
            'lifetime' => (int) env('SESSION_LIFETIME', 86400 * 7),
            'path'     => '/',
            'secure'   => env('CI_ENVIRONMENT', ENVIRONMENT) === 'production',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}
