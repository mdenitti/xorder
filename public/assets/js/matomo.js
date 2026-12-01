(function () {
    'use strict';

    var cfgEl = document.getElementById('xorder-matomo');
    if (!cfgEl) {
        return;
    }

    var trackerUrl = cfgEl.getAttribute('data-tracker-url') || '';
    var scriptUrl = cfgEl.getAttribute('data-script-url') || '';
    var siteId = cfgEl.getAttribute('data-site-id') || '';
    if (!trackerUrl || !scriptUrl || !siteId) {
        return;
    }

    var trackPageView = cfgEl.getAttribute('data-track-pageview') === '1';
    var currentUrl = cfgEl.getAttribute('data-current-url') || window.location.href;
    var conversions = [];
    try {
        var raw = cfgEl.getAttribute('data-conversions');
        if (raw) {
            var parsed = JSON.parse(raw);
            if (Array.isArray(parsed)) {
                conversions = parsed;
            }
        }
    } catch (e) {
        conversions = [];
    }

    if (!trackPageView && conversions.length === 0) {
        return;
    }

    window._paq = window._paq || [];
    if (!window.xorderMatomoInitialized) {
        window._paq.push(['disableCookies']);
        window._paq.push(['setDoNotTrack', true]);
        window._paq.push(['setRequestMethod', 'POST']);
        window._paq.push(['setTrackerUrl', trackerUrl]);
        window._paq.push(['setSiteId', siteId]);
        window.xorderMatomoInitialized = true;
    }

    var referrerOrigin = '';
    if (document.referrer) {
        try {
            referrerOrigin = new URL(document.referrer).origin;
        } catch (e) {
            referrerOrigin = '';
        }
    }
    window._paq.push(['setReferrerUrl', referrerOrigin]);

    if (trackPageView) {
        try {
            var analyticsUrl = new URL(currentUrl, window.location.origin);
            var params = new URLSearchParams(window.location.search);
            [
                'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term',
                'mtm_source', 'mtm_medium', 'mtm_campaign', 'mtm_content', 'mtm_keyword',
                'pk_campaign', 'pk_kwd'
            ].forEach(function (name) {
                if (params.has(name)) {
                    analyticsUrl.searchParams.set(name, params.get(name));
                }
            });
            window._paq.push(['setCustomUrl', analyticsUrl.href]);
        } catch (e) {
            window._paq.push(['setCustomUrl', currentUrl]);
        }
        window._paq.push(['setDocumentTitle', document.title]);
        window._paq.push(['trackPageView']);
    }

    window.xorderMatomoConversions = window.xorderMatomoConversions || new Set();
    conversions.forEach(function (conv) {
        if (!conv || !conv.id || window.xorderMatomoConversions.has(conv.id)) {
            return;
        }
        window._paq.push(['setCustomUrl', conv.url || currentUrl]);
        window._paq.push(['setDocumentTitle', 'XOrder | Conversion']);
        window._paq.push(['trackEvent', 'Acquisition', conv.event || 'Conversion']);
        window.xorderMatomoConversions.add(conv.id);
    });

    if (!document.getElementById('xorder-matomo-script')) {
        var script = document.createElement('script');
        script.id = 'xorder-matomo-script';
        script.async = true;
        script.src = scriptUrl;
        document.head.appendChild(script);
    }
})();
