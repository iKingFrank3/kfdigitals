/**
 * staff-tour.js — dependency-free spotlight tour for the staff portal.
 *
 * A page opts in by setting window.KF_TOUR before this script:
 *   window.KF_TOUR = { tour: 'leads', steps: [{sel,title,text},…], lesson: 'tour.leads' }
 * …usually emitted server-side via App\Academy\Tours::script().
 *
 * Auto-starts only when the URL carries ?tour=<key> matching (or the
 * page explicitly calls KFTour.start()). On finish it POSTs the lesson
 * completion to /staff/academy/complete when `lesson` is set.
 */
(function () {
    'use strict';
    // cfg is re-read on every start() so a page may swap window.KF_TOUR
    // mid-session (e.g. leads.php's drawer leg of the tour).
    var cfg = window.KF_TOUR;

    var i = 0, overlay = null, hole, panel, active;

    function el(tag, cls, html) {
        var e = document.createElement(tag);
        if (cls) e.className = cls;
        if (html != null) e.innerHTML = html;
        return e;
    }

    function find(sel) {
        // data-tour name wins; fall back to treating sel as a selector.
        var e = document.querySelector('[data-tour="' + sel + '"]');
        if (!e) { try { e = document.querySelector(sel); } catch (x) { e = null; } }
        return e;
    }

    function build() {
        overlay = el('div', '', '');
        // pointer-events:none — the page under a tour stays clickable;
        // dimming is drawn by `hole`'s 9999px box-shadow, not this layer.
        overlay.style.cssText = 'position:fixed;inset:0;z-index:90;pointer-events:none;';
        hole = el('div', '', '');
        hole.style.cssText = 'position:fixed;z-index:91;border-radius:14px;box-shadow:0 0 0 9999px rgba(2,6,23,.78);border:2px solid #6366f1;transition:all .25s ease;pointer-events:none;';
        panel = el('div', '', '');
        panel.style.cssText = 'position:fixed;z-index:92;width:300px;background:#0f172a;border:1px solid rgba(255,255,255,.12);border-radius:14px;padding:16px;color:#fff;font-family:Inter,system-ui,sans-serif;box-shadow:0 20px 60px rgba(0,0,0,.5);';
        document.body.appendChild(overlay);
        document.body.appendChild(hole);
        document.body.appendChild(panel);
        // Interacting with the page itself = user moved on → dismiss.
        // Panel clicks are excluded so Next/Back/Skip keep working.
        document.addEventListener('pointerdown', onPageDown, true);
        document.addEventListener('keydown', onKey);
    }

    function onPageDown(e) {
        if (panel && panel.contains(e.target)) return;
        finish(false);
    }

    function onKey(e) {
        if (e.key === 'Escape') finish(false);
        if (e.key === 'ArrowRight' || e.key === 'Enter') step(i + 1);
        if (e.key === 'ArrowLeft') step(i - 1);
    }

    function place(step) {
        var t = find(step.sel), pad = 8;
        if (t) {
            var r = t.getBoundingClientRect();
            t.scrollIntoView({ block: 'center', behavior: 'smooth' });
            // re-measure after scroll settles
            setTimeout(function () {
                var r2 = t.getBoundingClientRect();
                hole.style.top = (r2.top - pad) + 'px';
                hole.style.left = (r2.left - pad) + 'px';
                hole.style.width = (r2.width + pad * 2) + 'px';
                hole.style.height = (r2.height + pad * 2) + 'px';
                positionPanel(r2);
            }, 280);
            hole.style.top = (r.top - pad) + 'px';
            hole.style.left = (r.left - pad) + 'px';
            hole.style.width = (r.width + pad * 2) + 'px';
            hole.style.height = (r.height + pad * 2) + 'px';
            positionPanel(r);
        } else {
            // centered modal step when the target is absent
            hole.style.cssText += ';display:none';
            hole.style.display = 'none';
            positionPanel(null);
        }
    }

    function positionPanel(r) {
        var pw = 300, ph = 160, vw = window.innerWidth, vh = window.innerHeight;
        var top = vh / 2 - ph / 2, left = vw / 2 - pw / 2;
        if (r) {
            if (r.bottom + ph + 24 < vh) { top = r.bottom + 14; left = Math.min(Math.max(8, r.left), vw - pw - 8); }
            else if (r.top - ph - 24 > 0) { top = r.top - ph - 14; left = Math.min(Math.max(8, r.left), vw - pw - 8); }
            else { top = Math.min(Math.max(8, r.top), vh - ph - 8); left = r.left + r.width + 16 < vw - pw ? r.right + 16 : Math.max(8, r.left - pw - 16); }
        }
        panel.style.top = top + 'px';
        panel.style.left = left + 'px';
    }

    function step(n) {
        if (n >= cfg.steps.length) { finish(true); return; }
        if (n < 0) n = 0;
        i = n;
        var s = cfg.steps[i];
        var last = i === cfg.steps.length - 1;
        hole.style.display = '';
        panel.innerHTML =
            '<div style="font-size:11px;color:#818cf8;font-weight:700;letter-spacing:.05em;margin-bottom:4px">STEP ' + (i + 1) + ' OF ' + cfg.steps.length + '</div>' +
            '<div style="font-weight:700;margin-bottom:6px">' + esc(s.title) + '</div>' +
            '<div style="font-size:13px;color:#cbd5e1;line-height:1.5;margin-bottom:12px">' + esc(s.text) + '</div>' +
            '<div style="display:flex;justify-content:space-between;align-items:center">' +
            '<button id="kft-skip" style="font-size:12px;color:#64748b">Skip tour</button>' +
            '<span>' +
            (i > 0 ? '<button id="kft-prev" style="font-size:12px;color:#94a3b8;margin-right:10px">← Back</button>' : '') +
            '<button id="kft-next" style="font-size:12px;font-weight:700;background:linear-gradient(135deg,#6366f1,#8b5cf6);border-radius:10px;padding:7px 14px">' + (last ? 'Finish' : 'Next →') + '</button>' +
            '</span></div>';
        panel.querySelector('#kft-next').onclick = function () { step(i + 1); };
        var prev = panel.querySelector('#kft-prev');
        if (prev) prev.onclick = function () { step(i - 1); };
        panel.querySelector('#kft-skip').onclick = function () { finish(false); };
        place(s);
        if (active == null) active = true;
    }

    function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }

    function finish(done) {
        document.removeEventListener('pointerdown', onPageDown, true);
        document.removeEventListener('keydown', onKey);
        [overlay, hole, panel].forEach(function (e) { if (e && e.parentNode) e.parentNode.removeChild(e); });
        overlay = null;
        if (done && cfg && cfg.lesson && window.staffPost) {
            window.staffPost('academy/complete', { lesson: cfg.lesson }).then(function (r) {
                if (window.staffToast) window.staffToast(r.success ? 'Tour complete — lesson marked done' : (r.message || ''), r.success);
            });
        } else if (done && window.staffToast) {
            window.staffToast('Tour complete', true);
        }
        if (window.KF_TOUR_DONE) { try { window.KF_TOUR_DONE(done); } catch (x) {} }
    }

    window.KFTour = {
        start: function () {
            cfg = window.KF_TOUR;
            if (!cfg || !cfg.steps || !cfg.steps.length) return;
            if (!overlay) build();
            step(0);
        }
    };

    // Auto-start when the URL asks for THIS tour (or any tour on the page).
    var m = location.search.match(/[?&]tour=([a-z0-9-]+)/i);
    if (m && cfg && cfg.steps && cfg.steps.length && (m[1] === cfg.tour || !cfg.tour)) {
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', window.KFTour.start);
        else window.KFTour.start();
    }
})();
