<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Per-IP rate cap for the public funnel + checkout surfaces.
 *
 * Sliding window via CI4's Throttler: POSTs are capped hard (the spam
 * surface — bot submissions, CSRF bypass probes, price-guessing promos);
 * GETs get a much higher ceiling so real prospects clicking around the
 * builder never hit a wall.
 *
 * Limits (configurable via env):
 *   funnel.ratePost — POSTs per window  (default 30 / 60 s)
 *   funnel.rateGet  — GETs per window   (default 240 / 60 s)
 */
class FunnelRate implements FilterInterface
{
    private const POST_CAP = 30;
    private const GET_CAP  = 240;
    private const WINDOW   = 60; // seconds

    public function before(RequestInterface $request, $arguments = null)
    {
        $isPost = strtoupper($request->getMethod()) !== 'GET' && strtoupper($request->getMethod()) !== 'HEAD';
        $cap    = $isPost
            ? (int) env('funnel.ratePost', self::POST_CAP)
            : (int) env('funnel.rateGet', self::GET_CAP);

        $key = 'funnel_' . ($isPost ? 'post' : 'get') . '_' . $request->getIPAddress();
        if (service('throttler')->check($key, $cap, self::WINDOW) === false) {
            log_message('warning', 'funnel rate-limited :: ' . $request->getIPAddress()
                . ' ' . strtoupper($request->getMethod()) . ' ' . $request->getUri()->getPath());

            if ($request->isAJAX()) {
                return service('response')->setStatusCode(429)->setJSON([
                    'success' => false,
                    'message' => 'Too many requests — give it a minute and try again.',
                ]);
            }
            return service('response')->setStatusCode(429)
                ->setBody('<!DOCTYPE html><title>429</title><body style="font-family:system-ui;display:flex;min-height:100vh;align-items:center;justify-content:center;margin:0"><div style="text-align:center"><h1>One moment…</h1><p>Too many requests — refresh in about a minute.</p></div></body>');
        }
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
