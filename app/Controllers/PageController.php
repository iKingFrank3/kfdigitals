<?php

namespace App\Controllers;

/**
 * Main-site page controller.
 *
 * Serves the public static pages from app/Views/main and the ported legacy
 * PHP pages (login, dashboards, templates-gallery) via buffered includes so
 * the legacy code keeps exact parity while CI4 owns routing and responses.
 */
class PageController extends BaseController
{
    private const LEGACY_MAIN = ROOTPATH . 'app/Legacy/main/';

    /** Homepage (static marketing page). */
    public function home()
    {
        return $this->serveStatic('index');
    }

    /** Generic static page: help, privacy, terms, cookies. */
    public function page(string $page = 'home')
    {
        return $this->serveStatic($page);
    }

    /** Google Search Console verification file. */
    public function googleVerify()
    {
        $body = file_get_contents(FCPATH . 'google5a107fa07c9c98ad.html');
        return $this->response->setBody($body)->setContentType('text/html');
    }

    /**
     * Public marketing pages that really resolve — the only URLs allowed
     * in the root sitemap. Login, checkout, portal, health and form
     * endpoints are deliberately excluded.
     */
    public const MARKETING_PATHS = [
        '/',
        '/growth',
        '/services',
        '/website-builder',
        '/templates',
        '/custom',
        '/help',
        '/terms',
        '/privacy',
        '/subscription-terms',
        '/refund-policy',
        '/acceptable-use',
        '/cookie-policy',
        '/accessibility',
        '/copyright',
    ];

    /** Root sitemap.xml — host-aware so staging and production each serve their own URLs. */
    public function sitemap()
    {
        $base = $this->requestOrigin();
        $urls = array_map(static fn (string $p): string => $base . $p, self::MARKETING_PATHS);
        return $this->response
            ->setContentType('application/xml', 'utf-8')
            ->setBody(\App\Services\SitemapBuilder::xml($urls));
    }

    /** Root robots.txt — dynamic so the Sitemap line matches the serving host. */
    public function robots()
    {
        return $this->response
            ->setContentType('text/plain', 'utf-8')
            ->setBody(\App\Services\SitemapBuilder::robots($this->requestOrigin() . '/sitemap.xml'));
    }

    private function requestOrigin(): string
    {
        $host = strtolower(explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0]);
        $https = (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'
            || ! in_array($host, ['localhost', '127.0.0.1', ''], true);
        return ($https ? 'https' : 'http') . '://' . $host;
    }

    /** Legacy PHP page in app/Legacy/main (login.php, templates-gallery.php). */
    public function legacy(string $page = 'login')
    {
        $page = basename($page);
        $file = self::LEGACY_MAIN . $page . '.php';
        if (!is_file($file)) {
            return $this->notFound();
        }
        return $this->includeLegacy($file);
    }

    /** Role dashboard shells: admin / va / user. */
    public function dashboard(string $role = 'user')
    {
        $role = basename($role);
        $file = self::LEGACY_MAIN . $role . '/dashboard.php';
        if (!is_file($file)) {
            return $this->notFound();
        }
        return $this->includeLegacy($file);
    }

    /** Additional admin-only pages inside admin/ (e.g. funnel.php). */
    public function adminPage(string $page = 'funnel')
    {
        $page = basename($page);
        $file = self::LEGACY_MAIN . 'admin/' . $page . '.php';
        if (!is_file($file)) {
            return $this->notFound();
        }
        return $this->includeLegacy($file);
    }

    /** Legacy /user/dashboard(.php) → new customer portal. */
    public function accountRedirect()
    {
        return redirect()->to('/account');
    }

    /** Retired admin/va dashboards → staff portal (optional sub-path, e.g. funnel). */
    public function staffRedirect(string $target = '')
    {
        $target = preg_replace('#[^a-z-]#', '', $target);
        return redirect()->to('/staff' . ($target !== '' ? '/' . $target : ''), 301);
    }

    /**
     * GET|POST /forgot-password — mints a single-use token in the same
     * users.set_password_hash + expiry columns the welcome-email flow uses,
     * then emails a /set-password/{token} link. The confirmation is shown
     * whether or not the email exists so the form can't enumerate accounts.
     */
    public function forgotPassword()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->response->setBody(view('funnel/forgot_password', [
                'sent' => false, 'error' => null,
            ]));
        }
        $email = strtolower(trim((string) $this->request->getPost('email')));
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->response->setBody(view('funnel/forgot_password', [
                'sent' => false, 'error' => 'Enter a valid email address',
            ]));
        }
        $user = \Config\Database::connect()->table('users')
            ->where('email', $email)->get()->getRowArray();
        if ($user) {
            $token = bin2hex(random_bytes(24));
            \Config\Database::connect()->table('users')->where('id', $user['id'])->update([
                'set_password_hash'    => password_hash($token, PASSWORD_DEFAULT),
                'set_password_expires' => date('Y-m-d H:i:s', time() + 3600),
            ]);
            $link = rtrim((string) env('app.baseURL'), '/') . '/set-password/' . $token;
            try {
                service('email')
                    ->setTo($email)
                    ->setSubject('Reset your KF Digitals password')
                    ->setMailType('html')
                    ->setMessage(
                        '<p>Someone asked to reset the password for this account. '
                        . '<a href="' . esc($link, 'attr') . '">Set a new password</a> '
                        . '(link expires in 1 hour).</p>'
                        . '<p>If that wasn\'t you, ignore this — your password stays the same.</p>'
                    )
                    ->send();
            } catch (\Throwable $e) {
                log_message('error', 'forgotPassword email failed :: ' . $e->getMessage());
            }
        }
        return $this->response->setBody(view('funnel/forgot_password', [
            'sent' => true, 'error' => null,
        ]));
    }

    /** Log out via the legacy auth functions, then send to login. */
    public function logout()
    {
        require_once self::LEGACY_MAIN . 'assets/php/config.php';
        require_once self::LEGACY_MAIN . 'assets/php/auth.php';
        init_session();
        logout();
        return redirect()->to('/login');
    }

    /** Simple unauthorized page (legacy redirect target). */
    public function unauthorized()
    {
        return $this->response->setStatusCode(403)->setBody(
            '<!doctype html><meta charset="utf-8"><title>403 Forbidden</title>'
            . '<style>body{font-family:system-ui,sans-serif;display:grid;place-items:center;height:100vh;margin:0;background:#fafafa;color:#333;text-align:center}</style>'
            . '<div><h1>403 &mdash; Forbidden</h1><p>You do not have permission to view this page.</p>'
            . '<p><a href="/">Back to home</a></p></div>'
        );
    }

    /** Static error page. */
    public function error(string $code = '404')
    {
        $code = in_array($code, ['403', '404', '500'], true) ? $code : '404';
        $file = FCPATH . 'error/' . $code . '.html';
        $body = is_file($file) ? file_get_contents($file) : '<h1>Error ' . $code . '</h1>';
        return $this->response->setStatusCode((int) $code)->setBody($body)->setContentType('text/html');
    }

    /**
     * Resolver for unmapped paths: tries a same-named .php / .html file in the
     * legacy tree first (e.g. /help.php, /privacy.html), otherwise 404.
     */
    public function resolve(string $path = '')
    {
        $path = trim($path, '/');

        // Guard against traversal — allow simple nested paths, no '..'.
        if ($path === '' || str_contains($path, '..')) {
            return $this->notFound();
        }

        $candidates = [$path, rtrim($path, '/') . '.php', rtrim($path, '/') . '.html'];
        foreach ($candidates as $candidate) {
            $candidate = ltrim($candidate, '/');
            $file      = self::LEGACY_MAIN . $candidate;
            if (is_file($file) && str_ends_with($file, '.php')) {
                return $this->includeLegacy($file);
            }
            if (is_file($file) && str_ends_with($file, '.html')) {
                return $this->response->setBody(file_get_contents($file))->setContentType('text/html');
            }
        }

        return $this->notFound();
    }

    // ------------------------------------------------------------ internals --

    private function serveStatic(string $name)
    {
        $name = basename($name);
        $file = APPPATH . 'Views/main/' . $name . '.html';
        if (!is_file($file)) {
            return $this->notFound();
        }
        return $this->response->setBody(file_get_contents($file))->setContentType('text/html');
    }

    /**
     * Buffer a legacy PHP file's full output (it may set headers, use
     * sessions, echo HTML) and return it as the response body. The legacy
     * file runs in this method's scope — superglobals work unchanged.
     */
    private function includeLegacy(string $file)
    {
        ob_start();
        try {
            require $file;
        } catch (\Throwable $e) {
            log_message('error', 'Legacy include failed ' . $file . ' :: ' . $e->getMessage());
            ob_clean();
            return $this->response->setStatusCode(500)->setBody('<h1>Server Error</h1>');
        }
        $body = ob_get_clean();
        return $this->response->setBody($body);
    }

    private function notFound()
    {
        return $this->error('404');
    }
}
