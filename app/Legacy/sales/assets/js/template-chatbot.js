/**
 * KF Digitals - Universal Template Chatbot
 * Visitor-facing chatbot that answers questions using the template's
 * actual content data (services, contact, hours, about, etc.).
 * Injected into published templates when chatbot add-on is active.
 * Uses CSS variables from the template for dynamic branding.
 */
(function() {
    'use strict';

    const SITE = window.SITE_DATA || {};
    if (!SITE || typeof SITE !== 'object') return;

    // ── Analytics: session ID for chatbot interaction logging ─────────────
    const _cbSessionId = Array.from(crypto.getRandomValues(new Uint8Array(8))).map(b => b.toString(16).padStart(2, '0')).join('');
    const _cbTemplateId = SITE._template_id || 0;

    function _logChatInteraction(userMsg, botResp, intent) {
        if (!_cbTemplateId) return;
        try {
            fetch('/api/log_chatbot.php', {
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

    // ============================================
    // STYLE INJECTION
    // ============================================
    function injectStyles() {
        if (document.getElementById('kf-chatbot-css')) return;
        const style = document.createElement('style');
        style.id = 'kf-chatbot-css';
        style.textContent = `
            .kf-chatbot-toggle {
                position: fixed;
                bottom: 24px;
                right: 24px;
                width: 60px;
                height: 60px;
                border-radius: 50%;
                background: var(--accent, var(--primary, #6366f1));
                color: #fff;
                border: none;
                cursor: pointer;
                box-shadow: 0 4px 20px rgba(0,0,0,0.3);
                z-index: 9999;
                display: flex;
                align-items: center;
                justify-content: center;
                transition: transform 0.3s ease, box-shadow 0.3s ease;
                font-size: 24px;
            }
            .kf-chatbot-toggle:hover {
                transform: scale(1.1);
                box-shadow: 0 6px 28px rgba(0,0,0,0.4);
            }
            .kf-chatbot-toggle svg {
                width: 28px;
                height: 28px;
                fill: currentColor;
            }
            .kf-chatbot-window {
                position: fixed;
                bottom: 96px;
                right: 24px;
                width: 380px;
                max-width: calc(100vw - 48px);
                height: 520px;
                max-height: calc(100vh - 140px);
                background: #fff;
                border-radius: 16px;
                box-shadow: 0 10px 40px rgba(0,0,0,0.25);
                z-index: 9999;
                display: none;
                flex-direction: column;
                overflow: hidden;
                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            }
            .kf-chatbot-window.open {
                display: flex;
                animation: kf-cb-slide-up 0.3s ease;
            }
            @keyframes kf-cb-slide-up {
                from { opacity: 0; transform: translateY(20px); }
                to { opacity: 1; transform: translateY(0); }
            }
            .kf-chatbot-header {
                background: linear-gradient(135deg, var(--primary, #1e3a8a), var(--secondary, #3730a3));
                color: #fff;
                padding: 16px 20px;
                display: flex;
                align-items: center;
                justify-content: space-between;
            }
            .kf-chatbot-header-info {
                display: flex;
                align-items: center;
                gap: 10px;
            }
            .kf-chatbot-avatar {
                width: 36px;
                height: 36px;
                border-radius: 50%;
                background: rgba(255,255,255,0.2);
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 18px;
            }
            .kf-chatbot-header-text h4 {
                margin: 0;
                font-size: 14px;
                font-weight: 600;
            }
            .kf-chatbot-header-text p {
                margin: 2px 0 0;
                font-size: 11px;
                opacity: 0.8;
            }
            .kf-chatbot-close {
                background: rgba(255,255,255,0.15);
                border: none;
                color: #fff;
                width: 28px;
                height: 28px;
                border-radius: 50%;
                cursor: pointer;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 14px;
                transition: background 0.2s;
            }
            .kf-chatbot-close:hover { background: rgba(255,255,255,0.3); }
            .kf-chatbot-messages {
                flex: 1;
                overflow-y: auto;
                padding: 16px;
                display: flex;
                flex-direction: column;
                gap: 12px;
                background: #f9fafb;
            }
            .kf-chatbot-messages::-webkit-scrollbar { width: 4px; }
            .kf-chatbot-messages::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 2px; }
            .kf-cb-msg {
                max-width: 85%;
                padding: 10px 14px;
                border-radius: 12px;
                font-size: 13px;
                line-height: 1.5;
                word-break: break-word;
            }
            .kf-cb-msg.bot {
                background: #fff;
                color: #1f2937;
                align-self: flex-start;
                border: 1px solid #e5e7eb;
                border-bottom-left-radius: 4px;
            }
            .kf-cb-msg.user {
                background: var(--primary, #6366f1);
                color: #fff;
                align-self: flex-end;
                border-bottom-right-radius: 4px;
            }
            .kf-cb-msg a {
                color: var(--accent, #6366f1);
                text-decoration: underline;
            }
            .kf-cb-msg.user a { color: #fff; }
            .kf-cb-quick-actions {
                display: flex;
                flex-wrap: wrap;
                gap: 6px;
                padding: 0 16px 8px;
                background: #f9fafb;
            }
            .kf-cb-quick-btn {
                padding: 6px 12px;
                border-radius: 16px;
                border: 1px solid var(--primary, #6366f1);
                background: #fff;
                color: var(--primary, #6366f1);
                font-size: 12px;
                cursor: pointer;
                transition: all 0.2s;
                font-family: inherit;
            }
            .kf-cb-quick-btn:hover {
                background: var(--primary, #6366f1);
                color: #fff;
            }
            .kf-chatbot-input-area {
                display: flex;
                padding: 12px;
                border-top: 1px solid #e5e7eb;
                background: #fff;
                gap: 8px;
            }
            .kf-chatbot-input {
                flex: 1;
                padding: 10px 14px;
                border: 1px solid #d1d5db;
                border-radius: 24px;
                font-size: 13px;
                outline: none;
                font-family: inherit;
                transition: border-color 0.2s;
            }
            .kf-chatbot-input:focus { border-color: var(--primary, #6366f1); }
            .kf-chatbot-send {
                width: 38px;
                height: 38px;
                border-radius: 50%;
                background: var(--primary, #6366f1);
                color: #fff;
                border: none;
                cursor: pointer;
                display: flex;
                align-items: center;
                justify-content: center;
                transition: opacity 0.2s;
                font-size: 15px;
            }
            .kf-chatbot-send:hover { opacity: 0.85; }
            .kf-cb-typing {
                display: flex;
                gap: 4px;
                padding: 10px 14px;
                align-self: flex-start;
            }
            .kf-cb-typing span {
                width: 6px; height: 6px;
                border-radius: 50%;
                background: #9ca3af;
                animation: kf-cb-bounce 1.4s infinite ease-in-out;
            }
            .kf-cb-typing span:nth-child(2) { animation-delay: 0.2s; }
            .kf-cb-typing span:nth-child(3) { animation-delay: 0.4s; }
            @keyframes kf-cb-bounce {
                0%, 80%, 100% { transform: scale(0); }
                40% { transform: scale(1); }
            }
            @media (max-width: 480px) {
                .kf-chatbot-window {
                    bottom: 0; right: 0;
                    width: 100vw; height: 100vh;
                    max-width: 100vw; max-height: 100vh;
                    border-radius: 0;
                }
                .kf-chatbot-toggle { bottom: 16px; right: 16px; width: 52px; height: 52px; }
            }
        `;
        document.head.appendChild(style);
    }

    // ============================================
    // DATA HELPERS
    // ============================================
    function get(path, fallback) {
        const parts = path.split('.');
        let obj = SITE;
        for (const p of parts) {
            if (obj == null || typeof obj !== 'object') return fallback;
            obj = obj[p];
        }
        return obj != null ? obj : fallback;
    }

    function getBusinessName() {
        return get('meta.business_name') || get('hero.tagline') || 'our business';
    }

    function getServicesText() {
        const items = get('services.items');
        if (!items || !Array.isArray(items)) {
            // Try numbered keys: services.item_1_title, services.item_2_title
            const services = [];
            for (let i = 1; i <= 6; i++) {
                const title = get(`services.item_${i}_title`);
                const desc = get(`services.item_${i}_description`);
                if (title) services.push({ title, description: desc || '' });
            }
            if (services.length) return services;
            return null;
        }
        return items.filter(s => s && s.title);
    }

    function getContactInfo() {
        return {
            phone: get('contact.phone'),
            email: get('contact.email') || get('hero.email'),
            address: get('contact.address.line1'),
            city: get('contact.address.line2'),
            hours: get('contact.hours')
        };
    }

    function getAboutText() {
        return get('about.bio_full') || get('about.bio') || null;
    }

    // ============================================
    // KNOWLEDGE BASE — Question matching
    // ============================================
    const INTENT_PATTERNS = [
        {
            id: 'services',
            patterns: [/\bservices?\b/i, /\bwhat do you (do|offer)\b/i, /\bwhat.*offer/i, /\bpractice areas?\b/i, /\bspecializ/i, /\bhelp with\b/i, /\bwhat kind/i, /\btypes of/i],
            handler: handleServices
        },
        {
            id: 'contact',
            patterns: [/\bcontact\b/i, /\breach\b/i, /\bphone\b/i, /\bcall\b/i, /\bnumber\b/i, /\bget in touch\b/i, /\bspeak to\b/i, /\btalk to\b/i],
            handler: handleContact
        },
        {
            id: 'email',
            patterns: [/\bemail\b/i, /\be-?mail\b/i, /\bsend.*message\b/i, /\bwrite to\b/i],
            handler: handleEmail
        },
        {
            id: 'hours',
            patterns: [/\bhours\b/i, /\bopen\b/i, /\bwhen.*available\b/i, /\bschedule\b/i, /\bavailab/i, /\bwhat time\b/i, /\bclosed\b/i],
            handler: handleHours
        },
        {
            id: 'location',
            patterns: [/\blocatio?n\b/i, /\bwhere\b/i, /\baddress\b/i, /\bdirections?\b/i, /\bfind you\b/i, /\boffice\b/i],
            handler: handleLocation
        },
        {
            id: 'about',
            patterns: [/\babout\b/i, /\bwho are\b/i, /\btell me about\b/i, /\bbackground\b/i, /\bexperience\b/i, /\bqualif/i, /\bcredential/i, /\byears\b/i],
            handler: handleAbout
        },
        {
            id: 'pricing',
            patterns: [/\bpric/i, /\bcost\b/i, /\bhow much\b/i, /\bfee\b/i, /\brate\b/i, /\bafford/i, /\bcharg/i, /\bexpens/i, /\bquote\b/i, /\bestimate\b/i],
            handler: handlePricing
        },
        {
            id: 'consultation',
            patterns: [/\bconsultation\b/i, /\bfree consult/i, /\bappointment\b/i, /\bbook\b/i, /\bmeeting\b/i, /\bmeet\b/i],
            handler: handleConsultation
        },
        {
            id: 'greeting',
            patterns: [/^(hi|hello|hey|good morning|good afternoon|good evening|howdy|sup)\b/i],
            handler: handleGreeting
        }
    ];

    function handleServices() {
        const services = getServicesText();
        const biz = getBusinessName();
        if (!services || !services.length) {
            return `${biz} offers a range of professional services. For specific details, please contact us directly.`;
        }
        const list = services.map(s => `• <strong>${s.title}</strong>${s.description ? ' — ' + s.description : ''}`).join('<br>');
        return `Here are the services offered by ${biz}:<br><br>${list}<br><br>Would you like to know more about any of these?`;
    }

    function handleContact() {
        const c = getContactInfo();
        const parts = [];
        if (c.phone) parts.push(`📞 <strong>Phone:</strong> <a href="tel:${c.phone.replace(/\D/g, '')}">${c.phone}</a>`);
        if (c.email) parts.push(`📧 <strong>Email:</strong> <a href="mailto:${c.email}">${c.email}</a>`);
        if (c.address) parts.push(`📍 <strong>Address:</strong> ${c.address}${c.city ? ', ' + c.city : ''}`);
        if (!parts.length) return `Please use the contact form on the website to get in touch with us.`;
        return `Here's how you can reach us:<br><br>${parts.join('<br>')}`;
    }

    function handleEmail() {
        const c = getContactInfo();
        if (c.email) return `You can email us at <a href="mailto:${c.email}">${c.email}</a>. We typically respond within 24 hours.`;
        return `You can reach us through the contact form on the website. We'll get back to you as soon as possible.`;
    }

    function handleHours() {
        const c = getContactInfo();
        if (c.hours) return `Our business hours are: <strong>${c.hours}</strong>`;
        return `Please contact us for our current business hours. We're happy to accommodate your schedule.`;
    }

    function handleLocation() {
        const c = getContactInfo();
        const parts = [];
        if (c.address) parts.push(c.address);
        if (c.city) parts.push(c.city);
        if (parts.length) return `We're located at: <strong>${parts.join(', ')}</strong>`;
        return `Please contact us for directions to our office.`;
    }

    function handleAbout() {
        const bio = getAboutText();
        const name = get('about.name');
        const title = get('about.title');
        const years = get('stats.years_experience');

        const intro = [];
        if (name && title) intro.push(`<strong>${name}</strong> is a ${title}`);
        else if (name) intro.push(`<strong>${name}</strong>`);
        if (years) intro.push(`with over ${years} years of experience`);

        if (bio) {
            const shortBio = bio.length > 250 ? bio.substring(0, 250).replace(/\s+\S*$/, '') + '...' : bio;
            return (intro.length ? intro.join(' ') + '.<br><br>' : '') + shortBio;
        }
        if (intro.length) return intro.join(' ') + '.';
        return `We're a dedicated team committed to providing excellent service. Feel free to ask about our specific services or qualifications.`;
    }

    function handlePricing() {
        const c = getContactInfo();
        const biz = getBusinessName();
        let msg = `Pricing varies depending on your specific needs. ${biz} offers competitive rates and will be happy to discuss options with you.`;
        if (c.phone) msg += `<br><br>Call us at <a href="tel:${c.phone.replace(/\D/g, '')}">${c.phone}</a> for a personalized quote.`;
        return msg;
    }

    function handleConsultation() {
        const c = getContactInfo();
        const cta = get('hero.cta_primary_text') || 'Get in Touch';
        let msg = `We'd love to set up a consultation with you!`;
        if (c.phone) msg += ` Call us at <a href="tel:${c.phone.replace(/\D/g, '')}">${c.phone}</a>.`;
        if (c.email) msg += ` Or email <a href="mailto:${c.email}">${c.email}</a>.`;
        return msg;
    }

    function handleGreeting() {
        const biz = getBusinessName();
        return `Hello! 👋 Welcome to ${biz}. How can I help you today? You can ask about our services, hours, location, or how to get in touch.`;
    }

    function matchIntent(text) {
        const lower = text.toLowerCase().trim();
        for (const intent of INTENT_PATTERNS) {
            if (intent.patterns.some(p => p.test(lower))) {
                return { handler: intent.handler, id: intent.id };
            }
        }
        return null;
    }

    function generateResponse(text) {
        const match = matchIntent(text);
        if (match) return { text: match.handler(), intent: match.id };

        // Fallback: try to match against service titles
        const services = getServicesText();
        if (services && services.length) {
            const lower = text.toLowerCase();
            const matched = services.find(s => lower.includes(s.title.toLowerCase()));
            if (matched) {
                let msg = `<strong>${matched.title}</strong>`;
                if (matched.description) msg += ` — ${matched.description}`;
                if (matched.features) {
                    const feats = Array.isArray(matched.features) ? matched.features : matched.features.split(',');
                    msg += `<br><br>This includes: ${feats.map(f => f.trim()).join(', ')}.`;
                }
                return { text: msg + '<br><br>Would you like to schedule a consultation or learn about other services?', intent: 'service_match' };
            }
        }

        // Generic fallback
        const c = getContactInfo();
        let fallback = `I'm not sure I understand that question. I can help you with information about our services, hours, location, and contact details.`;
        if (c.phone) fallback += `<br><br>Or you can speak with us directly at <a href="tel:${c.phone.replace(/\D/g, '')}">${c.phone}</a>.`;
        return { text: fallback, intent: null };
    }

    // ============================================
    // UI RENDERING
    // ============================================
    class TemplateChatbot {
        constructor() {
            this.isOpen = false;
            this.messages = [];
            injectStyles();
            this.render();
            this.addBotMessage(handleGreeting());
            this.showQuickActions();
        }

        render() {
            // Toggle button
            this.toggleBtn = document.createElement('button');
            this.toggleBtn.className = 'kf-chatbot-toggle';
            this.toggleBtn.setAttribute('aria-label', 'Open chat');
            this.toggleBtn.innerHTML = '<svg viewBox="0 0 24 24"><path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm0 14H6l-2 2V4h16v12z"/></svg>';
            this.toggleBtn.addEventListener('click', () => this.toggle());
            document.body.appendChild(this.toggleBtn);

            // Chat window
            this.window = document.createElement('div');
            this.window.className = 'kf-chatbot-window';
            const biz = getBusinessName();
            this.window.innerHTML = `
                <div class="kf-chatbot-header">
                    <div class="kf-chatbot-header-info">
                        <div class="kf-chatbot-avatar">💬</div>
                        <div class="kf-chatbot-header-text">
                            <h4>${this.escHtml(biz)}</h4>
                            <p>Online • Typically replies instantly</p>
                        </div>
                    </div>
                    <button class="kf-chatbot-close" aria-label="Close chat">&times;</button>
                </div>
                <div class="kf-chatbot-messages"></div>
                <div class="kf-cb-quick-actions"></div>
                <div class="kf-chatbot-input-area">
                    <input class="kf-chatbot-input" type="text" placeholder="Type your message..." autocomplete="off">
                    <button class="kf-chatbot-send" aria-label="Send">➤</button>
                </div>
            `;
            document.body.appendChild(this.window);

            // Refs
            this.messagesEl = this.window.querySelector('.kf-chatbot-messages');
            this.quickActionsEl = this.window.querySelector('.kf-cb-quick-actions');
            this.inputEl = this.window.querySelector('.kf-chatbot-input');
            this.sendBtn = this.window.querySelector('.kf-chatbot-send');
            this.closeBtn = this.window.querySelector('.kf-chatbot-close');

            // Events
            this.closeBtn.addEventListener('click', () => this.toggle());
            this.sendBtn.addEventListener('click', () => this.send());
            this.inputEl.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') { e.preventDefault(); this.send(); }
            });
        }

        toggle() {
            this.isOpen = !this.isOpen;
            this.window.classList.toggle('open', this.isOpen);
            this.toggleBtn.innerHTML = this.isOpen
                ? '<svg viewBox="0 0 24 24"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>'
                : '<svg viewBox="0 0 24 24"><path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm0 14H6l-2 2V4h16v12z"/></svg>';
            if (this.isOpen) {
                setTimeout(() => this.inputEl.focus(), 100);
            }
        }

        send() {
            const text = this.inputEl.value.trim();
            if (!text) return;
            this.inputEl.value = '';
            this.addUserMessage(text);
            this.quickActionsEl.innerHTML = '';

            // Show typing indicator
            const typing = document.createElement('div');
            typing.className = 'kf-cb-typing';
            typing.innerHTML = '<span></span><span></span><span></span>';
            this.messagesEl.appendChild(typing);
            this.scrollToBottom();

            // Simulate typing delay
            const delay = Math.min(300 + text.length * 10, 1200);
            setTimeout(() => {
                typing.remove();
                const resp = generateResponse(text);
                this.addBotMessage(resp.text);
                _logChatInteraction(text, resp.text, resp.intent);
            }, delay);
        }

        addBotMessage(html) {
            const el = document.createElement('div');
            el.className = 'kf-cb-msg bot';
            el.innerHTML = html;
            this.messagesEl.appendChild(el);
            this.scrollToBottom();
        }

        addUserMessage(text) {
            const el = document.createElement('div');
            el.className = 'kf-cb-msg user';
            el.textContent = text;
            this.messagesEl.appendChild(el);
            this.scrollToBottom();
        }

        showQuickActions() {
            const actions = [];
            if (getServicesText()) actions.push('Services');
            if (getContactInfo().phone || getContactInfo().email) actions.push('Contact Info');
            if (getContactInfo().hours) actions.push('Business Hours');
            if (getAboutText()) actions.push('About Us');
            actions.push('Book Consultation');

            this.quickActionsEl.innerHTML = actions.map(a =>
                `<button class="kf-cb-quick-btn">${a}</button>`
            ).join('');

            this.quickActionsEl.querySelectorAll('.kf-cb-quick-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    this.inputEl.value = btn.textContent;
                    this.send();
                });
            });
        }

        scrollToBottom() {
            this.messagesEl.scrollTop = this.messagesEl.scrollHeight;
        }

        escHtml(str) {
            const d = document.createElement('div');
            d.textContent = str || '';
            return d.innerHTML;
        }
    }

    // ============================================
    // AUTO-INIT
    // ============================================
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => new TemplateChatbot());
    } else {
        new TemplateChatbot();
    }
})();
