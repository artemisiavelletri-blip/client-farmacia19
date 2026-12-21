(function () {
    'use strict';
    const cfg = document.getElementById('f19-cookie-config');
    const banner = document.getElementById('f19-cookie-banner');
    if (!cfg || !banner || banner.dataset.f19CookieBound === '1') return;
    banner.dataset.f19CookieBound = '1';
    const version = cfg.dataset.version;
    const days = Number(cfg.dataset.days) || 185;
    const analyticsEnabled = cfg.dataset.analytics === '1';
    const key = 'f19_cookie_preferences_v1';
    const options = document.getElementById('f19-cookie-options');
    const checkbox = document.getElementById('f19-cookie-analytics');
    const status = document.getElementById('f19-cookie-status');
    const continueNecessary = document.getElementById('f19-cookie-continue-necessary');
    const rejectionWarningKey = 'f19_personal_revoke_warning';
    const personal = document.getElementById('f19-cookie-personal');
    const personalStatus = document.getElementById('f19-cookie-personal-status');
    const guestMode = personal?.dataset.mode === 'guest';
    let personalState = null;
    let personalLoad = 0;
    const dialog = banner.querySelector('.f19-cookie-dialog');
    const customize = banner.querySelector('[data-f19-cookie-action="customize"]');
    let active = false;
    let pending = false;
    let current = null;
    let opener = null;
    let previousFocus = null;
    let previousScroll = null;
    const lockedElements = new Set();

    function read() {
        try {
            const value = JSON.parse(localStorage.getItem(key) || 'null');
            if (!value || value.version !== version || typeof value.analytics !== 'boolean'
                || !Number.isFinite(value.expires) || value.expires <= Date.now()) return null;
            if (value.analytics && (!analyticsEnabled || !value.receipt)) return null;
            return value;
        } catch (_) { return null; }
    }

    function store(value) {
        try {
            localStorage.setItem(key, JSON.stringify(value));
            return localStorage.getItem(key) === JSON.stringify(value);
        } catch (_) {
            return false;
        }
    }

    function clearTrackingCookies() {
        // Only recognisable optional cookies, never the Laravel session,
        // CSRF, remember-me, shopping cart or consent preferences.
        const names = document.cookie.split(';').map(s => s.trim().split('=')[0])
            .filter(name => /^(_ga($|_)|_gid$|_gat($|_)|_gac_|_gcl_|_fbp$|_fbc$|_ttp$|_clck$|_clsk$|_hj)/.test(name));
        const paths = new Set(['/']);
        let path = '';
        location.pathname.split('/').filter(Boolean).forEach(part => { path += '/' + part; paths.add(path); paths.add(path + '/'); });
        const domains = ['', location.hostname];
        if (location.hostname === 'farmacia19.it' || location.hostname.endsWith('.farmacia19.it')) domains.push('.farmacia19.it');
        names.forEach(name => paths.forEach(p => domains.forEach(domain => {
            document.cookie = name + '=; Max-Age=0; Path=' + p + (domain ? '; Domain=' + domain : '') + '; SameSite=Lax';
        })));
    }

    function safePage() {
        if (cfg.dataset.safePage !== '1' || location.pathname !== '/' || location.search || location.hash) return false;
        // Don't load a tag on a homepage reached from a sensitive URL.
        if (document.referrer) {
            try {
                const ref = new URL(document.referrer);
                if (ref.origin !== location.origin || ref.pathname !== '/' || ref.search || ref.hash) return false;
            } catch (_) { return false; }
        }
        return true;
    }

    function startAnalytics() {
        if (active || !current || !current.analytics || !analyticsEnabled || !safePage()) return;
        const id = cfg.dataset.gtm || '';
        if (!/^GTM-[A-Z0-9]+$/.test(id)) return;
        const layer = window.dataLayer = window.dataLayer || [];
        function gtag() { layer.push(arguments); }
        // Basic Consent Mode: no script or request before explicit consent.
        gtag('consent', 'default', {
            analytics_storage: 'denied', ad_storage: 'denied',
            ad_user_data: 'denied', ad_personalization: 'denied',
            functionality_storage: 'denied', personalization_storage: 'denied',
            security_storage: 'granted'
        });
        gtag('consent', 'update', {
            analytics_storage: 'granted', ad_storage: 'denied',
            ad_user_data: 'denied', ad_personalization: 'denied'
        });
        gtag('set', 'allow_google_signals', false);
        gtag('set', 'allow_ad_personalization_signals', false);
        gtag('set', 'page_referrer', '');
        layer.push({'gtm.start': Date.now(), event: 'gtm.js'});
        const script = document.createElement('script');
        script.async = true;
        script.referrerPolicy = 'no-referrer';
        script.src = 'https://www.googletagmanager.com/gtm.js?id=' + encodeURIComponent(id);
        active = true;
        document.head.appendChild(script);
    }

    // The full privacy and cookie notice must be readable before making a choice.
    function policyPage() {
        return location.pathname.replace(/\/+$/, '') === '/privacy-policy';
    }

    function lockBackground() {
        document.documentElement.classList.add('f19-cookie-modal-open');
        document.body.classList.add('f19-cookie-modal-open');
        // Also works when the banner is included inside a layout wrapper.
        let node = banner;
        while (node && node !== document.body && node.parentElement) {
            for (const sibling of node.parentElement.children) {
                if (sibling === node || sibling.inert || /^(SCRIPT|STYLE|LINK|NOSCRIPT|TEMPLATE)$/.test(sibling.tagName)) continue;
                sibling.inert = true;
                lockedElements.add(sibling);
            }
            node = node.parentElement;
        }
    }

    function unlockBackground() {
        lockedElements.forEach(element => { element.inert = false; });
        lockedElements.clear();
        document.body.classList.remove('f19-cookie-modal-open');
        document.documentElement.classList.remove('f19-cookie-modal-open');
    }

    function focusable() {
        return Array.from(dialog.querySelectorAll('a[href], button, input, select, textarea, [tabindex]'))
            .filter(element => !element.disabled && element.tabIndex >= 0 && element.getClientRects().length > 0);
    }

    function closeBanner() {
        // A visibility/storage event must not change focus or scroll on a normal page.
        if (banner.hidden) return;
        banner.hidden = true;
        personalLoad++;
        personalState = null;
        if (personal) personal.disabled = true;
        unlockBackground();
        options.hidden = true;
        customize.setAttribute('aria-expanded', 'false');
        status.hidden = true;
        if (continueNecessary) continueNecessary.hidden = true;
        const target = opener || previousFocus;
        const position = previousScroll;
        opener = null;
        previousFocus = null;
        previousScroll = null;
        if (target && target !== document.body && target !== document.documentElement &&
            document.contains(target) && !target.inert && typeof target.focus === 'function') {
            target.focus({preventScroll: true});
        }
        // Restore only if locking/unlocking actually moved the document.
        if (position && (window.scrollX !== position.x || window.scrollY !== position.y)) {
            window.scrollTo({left: position.x, top: position.y, behavior: 'instant'});
        }
    }

    function openBanner(expand) {
        if (pending) return;
        const wasHidden = banner.hidden;
        if (wasHidden) {
            previousFocus = document.activeElement;
            previousScroll = {x: window.scrollX, y: window.scrollY};
            banner.hidden = false;
            lockBackground();
        }
        options.hidden = !expand;
        customize.setAttribute('aria-expanded', String(!!expand));
        checkbox.checked = Boolean(current && current.analytics && analyticsEnabled);
        if (wasHidden) dialog.focus({preventScroll: true});
        if (expand && personal) loadPersonal();
    }

    document.addEventListener('keydown', function (event) {
        if (banner.hidden) return;
        // Outside clicks and Escape must not record a decision or dismiss the dialog.
        if (event.key === 'Escape') {
            event.preventDefault();
            event.stopImmediatePropagation();
            return;
        }
        if (event.key !== 'Tab') return;
        const items = focusable();
        if (!items.length) { event.preventDefault(); dialog.focus({preventScroll: true}); return; }
        const index = items.indexOf(document.activeElement);
        if (event.shiftKey && index <= 0) {
            event.preventDefault();
            items[items.length - 1].focus({preventScroll: true});
        } else if (!event.shiftKey && (index < 0 || index === items.length - 1)) {
            event.preventDefault();
            items[0].focus({preventScroll: true});
        }
    }, true);

    // Background elements are inert; avoid global focusin refocusing loops
    // with carousels, autocomplete, preloader or other dialogs.

    function consentError(code) {
        const error = new Error('Cookie consent: ' + code);
        error.consentCode = code;
        return error;
    }

    async function request(url, init) {
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 8000);
        try {
            return await fetch(url, Object.assign({
                signal: controller.signal, credentials: 'same-origin',
                cache: 'no-store', redirect: 'error'
            }, init));
        } finally { clearTimeout(timeout); }
    }

    async function refreshToken(meta) {
        const res = await request(cfg.dataset.endpoint, {
            method: 'GET', headers: {'Accept': 'application/json'}
        });
        if (!res.ok) throw consentError('CSRF-' + res.status);
        const data = await res.json();
        if (typeof data.token !== 'string' || !data.token) throw consentError('CSRF-TOKEN');
        if (meta) meta.setAttribute('content', data.token);
        return data.token;
    }

    function validPersonal(data) {
        return data && typeof data.available === 'boolean' &&
            typeof data.enabled === 'boolean' && typeof data.version === 'string';
    }

    async function loadPersonal() {
        if (!personal || pending) return;
        const seq = ++personalLoad;
        personalState = null;
        personal.disabled = true;
        personal.checked = false;
        personalStatus.hidden = false;
        personalStatus.textContent = 'Caricamento preferenza account…';
        try {
            if (window.f19PersonalClaim) await window.f19PersonalClaim;
            const url = personal.dataset.endpoint + (guestMode ? '' : '?account=' + encodeURIComponent(personal.dataset.account));
            const res = await request(url, {
                method: 'GET', headers: {'Accept': 'application/json'}
            });
            if (!res.ok) throw consentError('PERSONAL-' + res.status);
            const data = await res.json();
            if (!validPersonal(data)) throw consentError('PERSONAL-RESPONSE');
            if (seq !== personalLoad || banner.hidden) return;
            personalState = data;
            personal.checked = data.enabled;
            personal.disabled = !data.available || pending;
            personalStatus.textContent = data.available
                ? (guestMode
                    ? (data.enabled ? 'Scelta salvata per il prossimo accesso nella stessa sessione.' : 'Seleziona e salva per autorizzare le statistiche dopo l’accesso.')
                    : (data.enabled ? 'Consenso attivo. Deseleziona e salva per revocarlo ed eliminare lo storico.' : ''))
                : 'Statistiche personalizzate non disponibili.';
            personalStatus.hidden = !personalStatus.textContent;
        } catch (_) {
            if (seq !== personalLoad || banner.hidden) return;
            personalStatus.hidden = false;
            personalStatus.textContent = 'Impossibile leggere la preferenza account. Riprova riaprendo Personalizza preferenze oppure ricarica la pagina.';
        }
    }

    async function savePersonal(enabled, choiceVersion = personalState?.version) {
        if (window.f19PersonalClaim) await window.f19PersonalClaim;
        if (!choiceVersion || (enabled && (guestMode || personal.dataset.scope !== 'catalog-health-v1'))) throw consentError('PERSONAL-VERSION');
        const csrf = document.querySelector('meta[name="csrf-token"]');
        let token = csrf && csrf.content ? csrf.content : await refreshToken(csrf);
        const post = () => request(personal.dataset.endpoint, {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token},
            body: JSON.stringify({...(guestMode ? {} : {account: personal.dataset.account}), enabled, version: choiceVersion, ...(enabled && !guestMode ? {scope:personal.dataset.scope} : {})})
        });
        let res = await post();
        if (res.status === 419) {
            token = await refreshToken(csrf);
            res = await post();
        }
        if (!res.ok) throw consentError('PERSONAL-' + res.status);
        const data = await res.json();
        if (!validPersonal(data) || data.enabled !== enabled || (enabled && data.scope !== personal.dataset.scope)) throw consentError('PERSONAL-RESPONSE');
        personalState = data;
        personal.checked = data.enabled;
        personalStatus.hidden = false;
        personalStatus.textContent = guestMode
            ? (enabled ? 'Scelta salvata per il prossimo accesso.' : 'Scelta per il prossimo accesso rimossa.')
            : (enabled ? 'Consenso account salvato.' : 'Consenso revocato e storico individuale eliminato.');
    }

    async function record(analytics, previous) {
        const csrf = document.querySelector('meta[name="csrf-token"]');
        let token = csrf && csrf.content ? csrf.content : await refreshToken(csrf);
        const post = () => request(cfg.dataset.endpoint, {
            method: 'POST', keepalive: true,
            headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token},
            body: JSON.stringify({version, analytics, previous: previous || null})
        });
        let res = await post();
        if (res.status === 419) {
            token = await refreshToken(csrf);
            res = await post();
        }
        if (!res.ok) throw consentError('HTTP-' + res.status);
        let data;
        try { data = await res.json(); } catch (_) { throw consentError('RESPONSE'); }
        if (!data || data.version !== version || typeof data.analytics !== 'boolean'
            || typeof data.receipt !== 'string' || !data.receipt
            || !Number.isFinite(data.expires) || data.expires <= Date.now()) {
            throw consentError('RECEIPT');
        }
        return data;
    }

    function showRejectionWarning() {
        status.textContent = 'Cookie facoltativi disattivati. Non è stato possibile confermare la revoca delle statistiche personalizzate sul server. Riprova oppure continua senza cookie facoltativi.';
        status.hidden = false;
        if (continueNecessary) continueNecessary.hidden = false;
    }

    async function save(analytics, includePersonal = false, directPersonal = null) {
        if (pending) return;
        const isDirect = directPersonal !== null;
        if (isDirect) personalLoad++; // Ignore a stale status response after an explicit global choice.
        const personalChoice = personal && isDirect ? directPersonal
            : (includePersonal && personal && !personal.disabled && personalState && personalState.available ? personal.checked : null);
        pending = true;
        if (personal) personal.disabled = true;
        analytics = analyticsEnabled && analytics;
        const prior = current && current.receipt;
        banner.querySelectorAll('button').forEach(button => button.disabled = true);
        status.hidden = true;
        if (continueNecessary) continueNecessary.hidden = true;
        let accountSaved = false;
        let rejectionFailed = false;
        try {
            // Direct buttons explicitly cover all available categories; custom saves are independent.
            if (personalChoice !== null && (isDirect || personalChoice !== personalState?.enabled)) {
                try {
                    await savePersonal(personalChoice, isDirect ? personal.dataset.version : personalState.version);
                    accountSaved = true;
                } catch (_) {
                    personalStatus.hidden = false;
                    personalStatus.textContent = 'Impossibile confermare il salvataggio del consenso account. Riprova oppure riapri Personalizza preferenze per verificare la scelta.';
                    if (isDirect && personalChoice === false) {
                        rejectionFailed = true;
                    } else {
                        status.textContent = 'Preferenza delle statistiche personalizzate non confermata. Nessuna modifica ai cookie effettuata.';
                        status.hidden = false;
                        return;
                    }
                }
            }
            if (!analytics) {
                // Refusal must work even when the logging endpoint or network is unavailable.
                const denied = {version, analytics: false, receipt: null, expires: Date.now() + days * 86400000};
                try { localStorage.removeItem(key); } catch (_) {}
                store(denied);
                current = denied;
                clearTrackingCookies();
                // If a script has already run, unload the document to stop future events.
                // Keepalive records the withdrawal even on navigation.
                const promise = record(false, prior);
                if (active) {
                    if (rejectionFailed) {
                        try { sessionStorage.setItem(rejectionWarningKey,'1'); } catch (_) {}
                    }
                    promise.catch(() => {});
                    location.reload();
                    return;
                }
                if (rejectionFailed) showRejectionWarning();
                else closeBanner();
                try {
                    const data = await promise;
                    if (current === denied && !read()?.analytics) { current = data; store(data); }
                } catch (_) { /* denial remains effective locally */ }
            } else {
                const data = await record(true, prior);
                if (!data.analytics) throw consentError('DISABLED');
                if (!store(data)) throw consentError('STORAGE');
                current = data;
                closeBanner();
                startAnalytics();
            }
        } catch (error) {
            const code = error.consentCode || 'CONNECTION';
            console.warn('[Farmacia19 cookie] Salvataggio non riuscito:', code);
            status.textContent = code === 'HTTP-409' || code === 'DISABLED'
                ? 'Le preferenze sono state aggiornate. Ricarica la pagina e riprova.'
                : 'Impossibile salvare il consenso (' + code + '). Riprova oppure scegli Accetta solo necessari.';
            if (accountSaved) status.textContent += guestMode ? ' La preferenza per il prossimo accesso è stata salvata.' : ' La preferenza account è stata salvata.';
            status.hidden = false;
        } finally {
            pending = false;
            if (personal) personal.disabled = !personalState || !personalState.available;
            banner.querySelectorAll('button').forEach(button => button.disabled = false);
        }
    }

    banner.addEventListener('click', function (event) {
        // On the information page a hash link stays in this document.
        // Allow the user to read the notice without saving any preference.
        if (event.target.closest('[data-f19-cookie-policy-link]')) {
            if (policyPage() && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) closeBanner();
            return;
        }
        const button = event.target.closest('[data-f19-cookie-action]');
        if (!button) return;
        event.preventDefault();
        event.stopPropagation();
        switch (button.dataset.f19CookieAction) {
            case 'reject': save(false, false, false); break;
            case 'accept': save(true, false, personal && !guestMode ? true : null); break;
            case 'save': save(checkbox.checked, true); break;
            case 'continue-necessary': if (!pending) closeBanner(); break;
            case 'customize':
                options.hidden = !options.hidden;
                customize.setAttribute('aria-expanded', String(!options.hidden));
                if (!options.hidden && personal) loadPersonal();
                break;
        }
    });
    document.addEventListener('click', function (event) {
        const trigger = event.target.closest('[data-f19-cookie-open]');
        if (!trigger) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        opener = trigger;
        current = read();
        openBanner(false);
    }, true);
    function recheck() {
        const next = read();
        if (active && (!next || !next.analytics)) {
            clearTrackingCookies();
            location.reload();
            return;
        }
        current = next;
        if (!current || !current.analytics) clearTrackingCookies();
        if (!current) {
            if (policyPage() && !opener) closeBanner();
            else if (banner.hidden) openBanner(false);
        } else if (!opener) { closeBanner(); startAnalytics(); }
    }
    window.addEventListener('storage', function (event) { if (event.key === key || event.key === null) recheck(); });
    window.addEventListener('pageshow', function (event) { if (event.persisted) recheck(); });
    document.addEventListener('visibilitychange', function () { if (!document.hidden && !pending) recheck(); });
    // No new modal: consume only an explicit, unexpired guest choice kept by Laravel.
    if (personal && !guestMode && personal.dataset.claim === '1') {
        window.f19PersonalClaim = (async () => {
            try {
                const csrf = document.querySelector('meta[name="csrf-token"]');
                let token = csrf && csrf.content ? csrf.content : await refreshToken(csrf);
                const post = () => request('/statistics-personal/claim', {
                    method: 'POST',
                    headers: {'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':token},
                    body: JSON.stringify({account:personal.dataset.account})
                });
                let res = await post();
                if (res.status === 419) {
                    token = await refreshToken(csrf);
                    res = await post();
                }
                if (!res.ok) throw consentError('PERSONAL-CLAIM-' + res.status);
                const data = await res.json();
                if (!validPersonal(data)) throw consentError('PERSONAL-CLAIM-RESPONSE');
                return data;
            } catch (_) {
                // Leave the server-side choice available for another page load, never grant locally.
                return null;
            }
        })();
    }
    recheck();
    try {
        if (sessionStorage.getItem(rejectionWarningKey) === '1') {
            sessionStorage.removeItem(rejectionWarningKey);
            openBanner(false);
            showRejectionWarning();
        }
    } catch (_) {}
})();
