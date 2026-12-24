<?php

namespace App\Controllers\Account;

use App\Controllers\BaseController;

/**
 * /account/reaccept — material-change re-acceptance interstitial.
 *
 * GET  shows each pending document (linked, with version + date) and a
 *      single required checkbox covering all of them.
 * POST records acceptance evidence for every pending document's current
 *      version, then sends the customer back where they were going.
 *
 * The checkbox label is assembled from the same canonical sentence parts
 * as every other clickwrap, with the document list made explicit — the
 * exact string lands in evidence.
 */
class ReacceptController extends BaseController
{
    public function index()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            \App\Filters\AccountAuth::bootSession();
        }
        $user = $_SESSION['user'] ?? null;
        if (empty($user['id'])) {
            return redirect()->to('/login');
        }

        $legal   = new \App\Compliance\Services\LegalDocuments();
        $pending = $legal->pendingAcceptances('reaccept', (int) $user['id'], (string) ($user['email'] ?? ''));

        $method = strtolower($this->request->getMethod());
        if ($method === 'post') {
            if (! (bool) $this->request->getPost('accept')) {
                return $this->response->setStatusCode(422)->setJSON([
                    'success' => false, 'message' => 'Please confirm you have reviewed and accept the updated terms.',
                ]);
            }
            $docs = $legal->requiredCurrentVersions('reaccept');
            $titles = [];
            $config = new \App\Compliance\Config\Compliance();
            foreach (array_keys($docs) as $slug) {
                $titles[] = $config->documents[$slug]['title'] ?? $slug;
            }
            $text = 'I have reviewed and accept the updated ' . implode(' and ', $titles) . '.';
            try {
                (new \App\Compliance\Services\ConsentRecorder())->recordAcceptances(
                    $docs,
                    ['user_id' => (int) $user['id'], 'lead_email' => (string) ($user['email'] ?? '')],
                    ['ip' => (string) $this->request->getIPAddress(), 'user_agent' => (string) $this->request->getUserAgent(), 'method' => 'checkbox'],
                    $text,
                    'reaccept'
                );
            } catch (\Throwable $e) {
                log_message('error', 'reaccept record failed :: ' . $e->getMessage());
                return $this->response->setStatusCode(500)->setJSON(['success' => false, 'message' => 'Could not save — try again']);
            }
            return $this->response->setJSON(['success' => true]);
        }

        if ($pending === []) {
            $next = (string) $this->request->getGet('next');
            return redirect()->to($next !== '' && str_starts_with($next, '/account') ? $next : '/account');
        }

        // Build the interstitial data: each pending doc with version info.
        $config = new \App\Compliance\Config\Compliance();
        $docs = [];
        foreach ($pending as $slug) {
            $cur = $legal->currentVersion($slug);
            $docs[] = [
                'title'   => $config->documents[$slug]['title'] ?? $slug,
                'path'    => $config->documents[$slug]['path'] ?? '/terms',
                'version' => $cur['version'] ?? '',
                'date'    => ! empty($cur['published_at']) ? date('F j, Y', strtotime((string) $cur['published_at'])) : '',
            ];
        }

        return $this->response->setBody(view('account/reaccept', [
            'docs' => $docs,
            'next' => (string) $this->request->getGet('next'),
        ]));
    }
}
