/**
 * KF Digitals – Universal Template Chatbot
 * Visitor-facing Q&A widget that uses template content for context-aware responses.
 *
 * Usage (injected by template PHP after the chatbot add-on check):
 *   <script>
 *     window.KFChatbotData = { ... }; // passed from PHP
 *   </script>
 *   <script src="/path/to/template-chatbot.js"></script>
 *
 * KFChatbotData shape:
 *   {
 *     businessName : string,
 *     phone        : string,
 *     email        : string,
 *     address      : string,
 *     services     : string[],    // service titles
 *     hours        : string,
 *     primaryColor : string,      // hex, e.g. '#1e3a8a'
 *     accentColor  : string,
 *     industry     : string,      // 'lawyers' | 'hvac' | ...
 *   }
 */
(function () {
    'use strict';

    const D = window.KFChatbotData || {};

    const PRIMARY = D.primaryColor || '#1e3a8a';
    const ACCENT  = D.accentColor  || '#b8860b';
    const BIZ     = D.businessName || 'our firm';
    const PHONE   = D.phone        || '';
    const EMAIL   = D.email        || '';
    const ADDRESS = D.address      || '';
    const HOURS   = D.hours        || 'Monday – Friday, 9 AM – 6 PM';
    const SVCS    = Array.isArray(D.services) ? D.services : [];
    // Customer overrides from portal Chat settings (optional).
    const GREETING = D.greeting || '';
    const FALLBACK = D.fallback || '';
    const QA       = Array.isArray(D.qa) ? D.qa : [];

    // ── Analytics: session ID for chatbot interaction logging ─────────────
    const _cbSessionId = Array.from(crypto.getRandomValues(new Uint8Array(8))).map(b => b.toString(16).padStart(2, '0')).join('');
    const _cbTemplateId = (window.SITE_DATA && window.SITE_DATA._template_id) ? window.SITE_DATA._template_id : 0;

    function _logChatInteraction(userMsg, botResp, intent) {
        if (!_cbTemplateId) return;
        try {
            const origin = window.location.origin || '';
            const logUrl = origin.includes('sales.kfdigitals.com')
                ? '/api/log_chatbot.php'
                : 'https://sales.kfdigitals.com/api/log_chatbot.php';
            fetch(logUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    user_template_id: _cbTemplateId,
                    visitor_message: userMsg,
                    bot_response: botResp,
                    intent_matched: intent || '',
                    session_id: _cbSessionId
                })
            }).catch(() => {});
        } catch (e) { /* silent */ }
    }

    // ── Intent matching ──────────────────────────────────────────────────────
    const intents = [
        {
            label: 'greeting',
            patterns: [/hello|hi|hey|good (morning|afternoon|evening)/i],
            response: () => GREETING || `Hello! Welcome to ${BIZ}. How can I help you today?`,
        },
        {
            label: 'hours',
            patterns: [/hours?|open|available|when/i],
            response: () => HOURS
                ? `Our office is open ${HOURS}.`
                : `Please call us at ${PHONE || 'the number above'} to confirm availability.`,
        },
        {
            label: 'contact',
            patterns: [/phone|call|number|contact/i],
            response: () => PHONE
                ? `You can reach us by phone at <strong>${PHONE}</strong>.`
                : `Please use the contact form on this page and we'll get back to you shortly.`,
        },
        {
            label: 'email',
            patterns: [/email|message|mail/i],
            response: () => EMAIL
                ? `You can email us at <strong><a href="mailto:${EMAIL}" style="color:${ACCENT}">${EMAIL}</a></strong>.`
                : `Please use the contact form on this page and we'll get back to you shortly.`,
        },
        {
            label: 'location',
            patterns: [/address|location|office|where|find you/i],
            response: () => ADDRESS
                ? `Our office is located at <strong>${ADDRESS}</strong>.`
                : `Please call us or email us and we'll share our location details.`,
        },
        {
            label: 'services',
            patterns: [/service|speciali[sz]|practice|help with|handle/i],
            response: () => SVCS.length
                ? `We offer the following services:<br><ul style="margin:.5rem 0 0 1rem;line-height:1.8">${SVCS.map(s => `<li>${s}</li>`).join('')}</ul>`
                : `We offer a range of professional services. Please contact us for details.`,
        },
        {
            label: 'pricing',
            patterns: [/price|cost|fee|charge|rate|how much/i],
            response: () => `Fees vary depending on your specific needs. We'd be happy to discuss options — please ${PHONE ? `call us at ${PHONE}` : 'get in touch'} for a consultation.`,
        },
        {
            label: 'consultation',
            patterns: [/consult|appointment|schedule|book|meeting/i],
            response: () => `We'd love to set up a consultation! ${PHONE ? `Call us at <strong>${PHONE}</strong>` : 'Use the contact form below'} to get started.`,
        },
        {
            label: 'thanks',
            patterns: [/thank|thanks|appreciate/i],
            response: () => `You're welcome! Is there anything else I can help you with?`,
        },
        {
            label: 'goodbye',
            patterns: [/bye|goodbye|no thanks|that.s all/i],
            response: () => `Thanks for reaching out! Don't hesitate to contact us if you need anything. Have a great day!`,
        },
    ];

    function getResponse(msg) {
        const clean = msg.trim();
        const lower = clean.toLowerCase();
        // Customer Q&A pairs (substring match on the "asks about" text)
        // take priority over built-in intents.
        for (const pair of QA) {
            const q = (pair && pair.q ? String(pair.q) : '').trim().toLowerCase();
            if (q !== '' && lower.includes(q)) {
                return { text: String(pair.a), intent: 'custom_qa' };
            }
        }
        for (let i = 0; i < intents.length; i++) {
            if (intents[i].patterns.some(p => p.test(clean))) {
                return { text: intents[i].response(), intent: intents[i].label || ('intent_' + i) };
            }
        }
        // Default fallback — customer's custom message if set.
        return { text: FALLBACK || `Thanks for your message! For personalised assistance, please ${PHONE ? `call us at <strong>${PHONE}</strong>` : 'use the contact form'} and we'll get back to you promptly.`, intent: null };
    }

    // ── Inject CSS ───────────────────────────────────────────────────────────
    const style = document.createElement('style');
    style.textContent = `
        .kfc-container { position:fixed; bottom:20px; right:20px; z-index:9999; font-family:'Inter',sans-serif; }
        .kfc-toggle {
            width:56px; height:56px;
            background:linear-gradient(135deg,${PRIMARY},${ACCENT});
            border-radius:50%; display:flex; align-items:center; justify-content:center;
            cursor:pointer; box-shadow:0 4px 18px rgba(0,0,0,.3);
            transition:transform .2s,box-shadow .2s;
            animation:kfc-pulse 2.5s infinite;
        }
        .kfc-toggle:hover { transform:scale(1.1); box-shadow:0 6px 24px rgba(0,0,0,.35); }
        .kfc-toggle i { color:#fff; font-size:22px; }
        @keyframes kfc-pulse {
            0%,100% { box-shadow:0 4px 18px rgba(0,0,0,.3); }
            50%      { box-shadow:0 4px 26px rgba(0,0,0,.45); }
        }
        .kfc-window {
            position:absolute; bottom:70px; right:0;
            width:320px; height:460px;
            background:#fff; border-radius:14px;
            box-shadow:0 12px 48px rgba(0,0,0,.22);
            display:flex; flex-direction:column;
            overflow:hidden; transition:opacity .2s,transform .2s;
        }
        .kfc-window.kfc-hidden { opacity:0; pointer-events:none; transform:translateY(12px) scale(.97); }
        .kfc-header {
            padding:14px 16px; display:flex; align-items:center; gap:10px;
            background:linear-gradient(135deg,${PRIMARY},${ACCENT}); color:#fff;
            flex-shrink:0;
        }
        .kfc-avatar { width:36px;height:36px;border-radius:50%;background:rgba(255,255,255,.25);display:flex;align-items:center;justify-content:center;flex-shrink:0; }
        .kfc-header-title { font-weight:700; font-size:14px; line-height:1.2; }
        .kfc-header-sub   { font-size:11px; opacity:.85; }
        .kfc-close { margin-left:auto; cursor:pointer; opacity:.8; padding:4px; }
        .kfc-close:hover { opacity:1; }
        .kfc-messages { flex:1; overflow-y:auto; padding:14px; display:flex; flex-direction:column; gap:10px; }
        .kfc-messages::-webkit-scrollbar { width:4px; }
        .kfc-messages::-webkit-scrollbar-thumb { background:#e2e8f0; border-radius:4px; }
        .kfc-msg { display:flex; gap:8px; align-items:flex-end; max-width:88%; }
        .kfc-msg.kfc-user { align-self:flex-end; flex-direction:row-reverse; }
        .kfc-bubble { padding:9px 13px; border-radius:16px; font-size:13px; line-height:1.5; }
        .kfc-bot  .kfc-bubble { background:#f1f5f9; color:#1e293b; border-bottom-left-radius:4px; }
        .kfc-user .kfc-bubble {
            background:linear-gradient(135deg,${PRIMARY},${ACCENT});
            color:#fff; border-bottom-right-radius:4px;
        }
        .kfc-typing span { display:inline-block; width:7px;height:7px;background:#94a3b8;border-radius:50%;animation:kfc-dot 1.2s infinite; }
        .kfc-typing span:nth-child(2) { animation-delay:.2s; }
        .kfc-typing span:nth-child(3) { animation-delay:.4s; }
        @keyframes kfc-dot { 0%,80%,100%{transform:scale(0.8);opacity:.5} 40%{transform:scale(1.1);opacity:1} }
        .kfc-footer { padding:10px 12px; border-top:1px solid #f1f5f9; display:flex; gap:8px; flex-shrink:0; }
        .kfc-input {
            flex:1; padding:9px 13px; border:1px solid #e2e8f0; border-radius:20px;
            font-size:13px; outline:none; background:#fafafa;
            transition:border-color .15s;
        }
        .kfc-input:focus { border-color:${PRIMARY}; }
        .kfc-send {
            width:36px; height:36px; border-radius:50%;
            background:linear-gradient(135deg,${PRIMARY},${ACCENT});
            border:none; cursor:pointer; display:flex; align-items:center; justify-content:center;
            flex-shrink:0;
        }
        .kfc-send:disabled { opacity:.5; cursor:not-allowed; }
        .kfc-send i { color:#fff; font-size:13px; }
        @media(max-width:400px){ .kfc-window{ width:calc(100vw - 40px); } }
    `;
    document.head.appendChild(style);

    // ── Inject HTML ──────────────────────────────────────────────────────────
    const wrap = document.createElement('div');
    wrap.className = 'kfc-container';
    wrap.innerHTML = `
        <div class="kfc-window kfc-hidden" id="kfc-window">
            <div class="kfc-header">
                <div class="kfc-avatar"><i class="fas fa-balance-scale" style="font-size:16px"></i></div>
                <div>
                    <div class="kfc-header-title">${BIZ}</div>
                    <div class="kfc-header-sub">Ask us anything</div>
                </div>
                <button class="kfc-close" id="kfc-close" aria-label="Close chat"><i class="fas fa-times"></i></button>
            </div>
            <div class="kfc-messages" id="kfc-messages"></div>
            <div class="kfc-footer">
                <input id="kfc-input" class="kfc-input" type="text" placeholder="Type a message..." maxlength="300" autocomplete="off">
                <button id="kfc-send" class="kfc-send" aria-label="Send"><i class="fas fa-paper-plane"></i></button>
            </div>
        </div>
        <div class="kfc-toggle" id="kfc-toggle" role="button" aria-label="Open chat" tabindex="0">
            <i class="fas fa-comments"></i>
        </div>
    `;
    document.body.appendChild(wrap);

    // ── Wire up ──────────────────────────────────────────────────────────────
    const win      = document.getElementById('kfc-window');
    const toggle   = document.getElementById('kfc-toggle');
    const closeBtn = document.getElementById('kfc-close');
    const input    = document.getElementById('kfc-input');
    const sendBtn  = document.getElementById('kfc-send');
    const msgs     = document.getElementById('kfc-messages');
    let open = false;

    function openChat() {
        win.classList.remove('kfc-hidden');
        open = true;
        toggle.setAttribute('aria-expanded', 'true');
        input.focus();
        if (msgs.childElementCount === 0) {
            addBotMessage(GREETING || `Hi there! 👋 I'm the virtual assistant for <strong>${BIZ}</strong>. How can I help you today?`);
        }
    }

    function closeChat() {
        win.classList.add('kfc-hidden');
        open = false;
        toggle.setAttribute('aria-expanded', 'false');
    }

    function addBotMessage(html) {
        const row = document.createElement('div');
        row.className = 'kfc-msg kfc-bot';
        row.innerHTML = `<div class="kfc-bubble">${html}</div>`;
        msgs.appendChild(row);
        msgs.scrollTop = msgs.scrollHeight;
    }

    function addUserMessage(text) {
        const row = document.createElement('div');
        row.className = 'kfc-msg kfc-user';
        row.innerHTML = `<div class="kfc-bubble">${text.replace(/[<>&]/g, c => ({'<':'&lt;','>':'&gt;','&':'&amp;'}[c]))}</div>`;
        msgs.appendChild(row);
        msgs.scrollTop = msgs.scrollHeight;
    }

    function showTyping() {
        const row = document.createElement('div');
        row.className = 'kfc-msg kfc-bot';
        row.id = 'kfc-typing';
        row.innerHTML = `<div class="kfc-bubble kfc-typing"><span></span><span></span><span></span></div>`;
        msgs.appendChild(row);
        msgs.scrollTop = msgs.scrollHeight;
    }

    function hideTyping() {
        document.getElementById('kfc-typing')?.remove();
    }

    function send() {
        const text = input.value.trim();
        if (!text) return;
        addUserMessage(text);
        input.value = '';
        sendBtn.disabled = true;
        showTyping();
        setTimeout(() => {
            hideTyping();
            const resp = getResponse(text);
            addBotMessage(resp.text);
            _logChatInteraction(text, resp.text, resp.intent);
            sendBtn.disabled = false;
            input.focus();
        }, 700 + Math.random() * 600);
    }

    toggle.addEventListener('click', () => open ? closeChat() : openChat());
    toggle.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); open ? closeChat() : openChat(); } });
    closeBtn.addEventListener('click', closeChat);
    sendBtn.addEventListener('click', send);
    input.addEventListener('keydown', e => { if (e.key === 'Enter') send(); });

    // Close on outside click
    document.addEventListener('click', e => {
        if (open && !wrap.contains(e.target)) closeChat();
    });
})();
