<?php

namespace App\Controllers;

use App\Services\Growth\ShareReport;

/**
 * /share/market/{token} — the public, read-only, sanitized market report.
 *
 * Hard rules:
 *  - token is HMAC-signed and expiring; tampering/expiry renders a generic
 *    invalid page with zero data (no oracle about what went wrong)
 *  - the ONLY data rendered comes from ShareReport::sanitizedPayload(),
 *    which is assembled server-side — the template never sees internals
 *  - noindex, nofollow: shared links are not crawlable market inventory
 */
class ShareController extends BaseController
{
    public function market(string $token = '')
    {
        $db     = \Config\Database::connect();
        $report = new ShareReport($db);

        $marketId = $report->verify($token);
        if ($marketId === null) {
            return $this->response
                ->setStatusCode(404)
                ->setHeader('X-Robots-Tag', 'noindex, nofollow')
                ->setBody(view('share/invalid'));
        }

        $payload = $report->sanitizedPayload($marketId);
        if ($payload === null) {
            return $this->response
                ->setStatusCode(404)
                ->setHeader('X-Robots-Tag', 'noindex, nofollow')
                ->setBody(view('share/invalid'));
        }

        return $this->response
            ->setHeader('X-Robots-Tag', 'noindex, nofollow')
            ->setHeader('Referrer-Policy', 'no-referrer')
            ->setBody(view('share/market', ['r' => $payload]));
    }
}
