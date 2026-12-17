(function () {
    'use strict';
    const cfg = document.getElementById('f19-cookie-config');
    const banner = document.getElementById('f19-cookie-banner');
    if (!cfg || !banner) return;
    const version = cfg.dataset.version;
    const days = Number(cfg.dataset.days) || 185;
    const analyticsEnabled = cfg.dataset.analytics === '1';
    const key = 'f19_cookie_preferences_v1';
    const options = document.getElementById('f19-cookie-options');
    const checkbox = document.getElementById('f19-cookie-analytics');
    const status = document.getElementById('f19-cookie-status');
    const customize = banner.querySelector('[data-f19-cookie-action="customize"]');
    let active = false;
    let pending = false;
    let current = null;
    let opener = null;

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

    function closeBanner() {
        banner.hidden = true;
        options.hidden = true;
        customize.setAttribute('aria-expanded', 'false');
        status.hidden = true;
        if (opener && document.contains(opener)) opener.focus();
        opener = null;
    }

    function openBanner(expand) {
        if (pending) return;
        banner.hidden = false;
        options.hidden = !expand;
        customize.setAttribute('aria-expanded', String(!!expand));
        checkbox.checked = Boolean(current && current.analytics && analyticsEnabled);
        if (expand) banner.querySelector('[data-f19-cookie-action="reject"]').focus();
    }

    async function record(analytics, previous) {
        const csrf = document.querySelector('meta[name="csrf-token"]');
        if (!csrf) throw new Error('CSRF token not available');
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 8000);
        let res;
        try {
            res = await fetch(cfg.dataset.endpoint, {
            signal: controller.signal,
            method: 'POST', credentials: 'same-origin', keepalive: true,
            headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf.content},
            body: JSON.stringify({version, analytics, previous: previous || null})
            });
        } finally { clearTimeout(timeout); }
        if (!res.ok) throw new Error('Consent receipt unavailable');
        const data = await res.json();
        if (data.version !== version || typeof data.analytics !== 'boolean' || !data.receipt
            || !Number.isFinite(data.expires)) throw new Error('Invalid receipt');
        return data;
    }

    async function save(analytics) {
        if (pending) return;
        pending = true;
        analytics = analyticsEnabled && analytics;
        const prior = current && current.receipt;
        banner.querySelectorAll('button').forEach(button => button.disabled = true);
        status.hidden = true;
        try {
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
                    promise.catch(() => {});
                    location.reload();
                    return;
                }
                closeBanner();
                try {
                    const data = await promise;
                    if (current === denied && !read()?.analytics) { current = data; store(data); }
                } catch (_) { /* denial remains effective locally */ }
            } else {
                const data = await record(true, prior);
                if (!data.analytics || !store(data)) throw new Error('Preferences cannot be stored');
                current = data;
                closeBanner();
                startAnalytics();
            }
        } catch (_) {
            status.textContent = 'Non è stato possibile salvare il consenso. Puoi continuare con i soli cookie necessari.';
            status.hidden = false;
        } finally {
            pending = false;
            banner.querySelectorAll('button').forEach(button => button.disabled = false);
        }
    }

    banner.addEventListener('click', function (event) {
        const button = event.target.closest('[data-f19-cookie-action]');
        if (!button) return;
        switch (button.dataset.f19CookieAction) {
            case 'reject': save(false); break;
            case 'accept': save(true); break;
            case 'save': save(checkbox.checked); break;
            case 'customize':
                options.hidden = !options.hidden;
                customize.setAttribute('aria-expanded', String(!options.hidden));
                break;
        }
    });
    document.addEventListener('click', function (event) {
        const trigger = event.target.closest('[data-f19-cookie-open]');
        if (!trigger) return;
        event.preventDefault();
        opener = trigger;
        current = read();
        openBanner(true);
    });
    function recheck() {
        const next = read();
        if (active && (!next || !next.analytics)) {
            clearTrackingCookies();
            location.reload();
            return;
        }
        current = next;
        if (!current || !current.analytics) clearTrackingCookies();
        if (!current) openBanner(false);
        else if (!opener) { closeBanner(); startAnalytics(); }
    }
    window.addEventListener('storage', function (event) { if (event.key === key || event.key === null) recheck(); });
    window.addEventListener('pageshow', function (event) { if (event.persisted) recheck(); });
    document.addEventListener('visibilitychange', function () { if (!document.hidden && !pending) recheck(); });
    recheck();
})();
