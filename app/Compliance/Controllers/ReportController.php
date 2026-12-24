<?php

namespace App\Compliance\Controllers;

use App\Controllers\BaseController;

/**
 * /report — public content-report intake.
 *
 * One form serves four report types; the copyright type collects every
 * element 17 U.S.C. §512(c)(3) requires so valid DMCA notices arrive
 * complete and actionable:
 *   - copyright  — DMCA notice (contact info + sworn statement required)
 *   - trademark  — trademark/other IP complaint
 *   - abuse      — AUP violations (fraud, malware, hate, deception…)
 *   - accessibility — barriers on our pages or hosted sites
 *
 * Honeypot-guarded like the funnel; no login required (rights holders
 * are not customers).
 */
class ReportController extends BaseController
{
    private const TYPES = ['copyright', 'trademark', 'abuse', 'accessibility'];

    public function index()
    {
        if (strtolower($this->request->getMethod()) === 'post') {
            return $this->submit();
        }
        return $this->response->setBody(view('compliance/report', [
            'types' => self::TYPES,
            'done'  => false, 'error' => '', 'old' => [],
        ]));
    }

    private function submit()
    {
        // Honeypot — bots filling the invisible field get a fake success.
        if ((string) $this->request->getPost('website') !== '') {
            return $this->response->setBody(view('compliance/report', [
                'types' => self::TYPES, 'done' => true, 'error' => '', 'old' => [],
            ]));
        }

        $type    = (string) $this->request->getPost('type');
        $url     = trim((string) $this->request->getPost('url'));
        $name    = trim((string) $this->request->getPost('name'));
        $email   = strtolower(trim((string) $this->request->getPost('email')));
        $phone   = trim((string) $this->request->getPost('phone'));
        $address = trim((string) $this->request->getPost('address'));
        $details = trim((string) $this->request->getPost('details'));
        $sworn   = (bool) $this->request->getPost('sworn');

        $old = compact('type', 'url', 'name', 'email', 'phone', 'address', 'details', 'sworn');

        if (! in_array($type, self::TYPES, true)) {
            return $this->renderForm('Choose what you are reporting.', $old);
        }
        if ($url === '' || mb_strlen($url) > 500) {
            return $this->renderForm('The web address of the content is required.', $old);
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->renderForm('A valid email address is required so we can respond.', $old);
        }
        if ($details === '') {
            return $this->renderForm('Please describe the issue.', $old);
        }
        if ($type === 'copyright') {
            // DMCA §512(c)(3) — incomplete notices cannot be processed.
            $missing = [];
            if ($name === '')    $missing[] = 'your full legal name (your electronic signature)';
            if ($address === '') $missing[] = 'your mailing address';
            if (! $sworn)        $missing[] = 'the sworn good-faith statement';
            if ($missing !== []) {
                return $this->renderForm('Copyright complaints require ' . implode(', ', $missing) . '.', $old);
            }
        }

        try {
            \Config\Database::connect()->table('content_reports')->insert([
                'type'             => $type,
                'url'              => mb_substr($url, 0, 500),
                'reporter_name'    => mb_substr($name, 0, 190) ?: null,
                'reporter_email'   => mb_substr($email, 0, 190),
                'reporter_phone'   => mb_substr($phone, 0, 40) ?: null,
                'reporter_address' => mb_substr($address, 0, 400) ?: null,
                'details'          => $details,
                'sworn_statement'  => $sworn ? 1 : 0,
                'status'           => 'new',
                'created_at'       => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'content report insert failed :: ' . $e->getMessage());
            return $this->renderForm('Something went wrong — please email contact@kfdigitals.com directly.', $old);
        }

        return $this->response->setBody(view('compliance/report', [
            'types' => self::TYPES, 'done' => true, 'error' => '', 'old' => [],
        ]));
    }

    private function renderForm(string $error, array $old)
    {
        return $this->response->setBody(view('compliance/report', [
            'types' => self::TYPES, 'done' => false, 'error' => $error, 'old' => $old,
        ]));
    }
}
