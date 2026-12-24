<?php

namespace App\Controllers\Account;

/**
 * /account/chat — chat widget settings + recent conversations.
 * Gated by the plan's `chat` feature. Settings live in
 * user_templates.chat_settings (JSON) and are merged into
 * KFChatbotData by TemplateRenderer::siteScript().
 */
class ChatController extends AccountBase
{
    private const QA_MAX = 20;

    /** GET /account/chat */
    public function index()
    {
        if (($err = $this->requireFeature('chat')) !== null) {
            return $err;
        }
        return $this->response->setBody($this->accountView('chat', [
            'settings'      => $this->settings(),
            'conversations' => $this->conversations(),
        ], 'chat', 'Chat Widget | KF Digitals'));
    }

    /** POST /account/chat/save — {enabled, greeting, fallback, hours, qa[]} */
    public function save()
    {
        if (($err = $this->requireFeature('chat')) !== null) {
            return $err;
        }
        if (! $this->site) {
            return $this->bad('No site', 404);
        }

        $qa = [];
        foreach ((array) $this->request->getPost('qa') as $pair) {
            if (! is_array($pair)) {
                continue;
            }
            $q = mb_substr(trim((string) ($pair['q'] ?? '')), 0, 200);
            $a = mb_substr(trim((string) ($pair['a'] ?? '')), 0, 500);
            if ($q !== '' && $a !== '') {
                $qa[] = ['q' => $q, 'a' => $a];
            }
            if (count($qa) >= self::QA_MAX) {
                break;
            }
        }

        $settings = array_filter([
            'enabled'  => (bool) $this->request->getPost('enabled'),
            'greeting' => mb_substr(trim((string) $this->request->getPost('greeting')), 0, 300) ?: null,
            'fallback' => mb_substr(trim((string) $this->request->getPost('fallback')), 0, 300) ?: null,
            'hours'    => mb_substr(trim((string) $this->request->getPost('hours')), 0, 120) ?: null,
            'qa'       => $qa !== [] ? $qa : null,
        ], static fn ($v) => $v !== null);
        // 'enabled' is meaningful even when false — keep it.
        $settings['enabled'] = (bool) $this->request->getPost('enabled');

        $this->db->table('user_templates')->where('id', (int) $this->site['id'])
            ->update(['chat_settings' => json_encode($settings)]);
        return $this->ok(['message' => 'Chat settings saved']);
    }

    // ------------------------------------------------------------ helpers --

    private function settings(): array
    {
        return array_merge([
            'enabled'  => true,
            'greeting' => '',
            'fallback' => '',
            'hours'    => '',
            'qa'       => [],
        ], json_decode($this->site['chat_settings'] ?? '[]', true) ?: []);
    }

    /** Recent visitor conversations for this site (live widget logs). */
    private function conversations(): array
    {
        if (! $this->site) {
            return [];
        }
        try {
            return $this->db->table('chatbot_interactions')
                ->where('user_template_id', (int) $this->site['id'])
                ->orderBy('id', 'DESC')->get(50)->getResultArray();
        } catch (\Throwable) {
            return [];
        }
    }
}
