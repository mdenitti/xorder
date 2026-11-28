(function () {
    'use strict';

    var form = document.getElementById('insights-filter-form');
    var growthInput = document.getElementById('insights-growth');
    var growthHint = document.getElementById('insights-growth-hint');
    var growthWrap = growthInput ? growthInput.closest('.insights-percent-wrap') : null;
    var submitBtn = form ? form.querySelector('.insights-filter-btn') : null;
    var btnLabel = submitBtn ? submitBtn.querySelector('.insights-btn-label') : null;
    var root = document.getElementById('insights-root');
    var periodMeta = document.getElementById('insights-period-meta');

    if (!form || !growthInput || !root) {
        return;
    }

    var defaultHint = form.getAttribute('data-hint') || '';
    var invalidHint = form.getAttribute('data-hint-invalid') || '';
    var loadingText = form.getAttribute('data-loading') || '...';
    var defaultBtnText = btnLabel ? btnLabel.textContent : '';
    var isLoading = false;

    function validateGrowth() {
        var raw = String(growthInput.value || '').trim().replace(',', '.');
        var num = Number(raw);
        var valid = raw !== '' && Number.isFinite(num) && num > 1 && num < 100;

        if (growthWrap) {
            growthWrap.classList.toggle('is-invalid', !valid);
        }
        growthInput.setAttribute('aria-invalid', valid ? 'false' : 'true');
        if (growthHint) {
            growthHint.textContent = valid ? defaultHint : invalidHint;
        }

        return valid;
    }

    function setLoading(loading) {
        isLoading = loading;
        root.classList.toggle('insights-is-refreshing', loading);
        if (submitBtn) {
            submitBtn.disabled = loading;
            submitBtn.classList.toggle('is-loading', loading);
        }
        if (btnLabel) {
            btnLabel.textContent = loading ? loadingText : defaultBtnText;
        }
    }

    function pageUrl() {
        var url = new URL(form.getAttribute('action') || window.location.pathname, window.location.origin);
        url.search = new URLSearchParams(new FormData(form)).toString();
        return url;
    }

    function refresh(pageTarget, pushHistory) {
        if (isLoading) return;
        setLoading(true);

        var partial = new URL(pageTarget.toString());
        partial.searchParams.set('partial', '1');

        fetch(partial.toString(), { credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } })
            .then(function (response) {
                if (!response.ok) throw new Error('HTTP ' + response.status);
                return response.text();
            })
            .then(function (html) {
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var next = doc.getElementById('insights-root');
                if (!next) {
                    window.location.assign(pageTarget.toString());
                    return;
                }

                root.innerHTML = next.innerHTML;
                root.setAttribute('data-growth', next.getAttribute('data-growth') || '');
                root.setAttribute('data-year', next.getAttribute('data-year') || '');
                if (periodMeta && next.getAttribute('data-period')) {
                    periodMeta.textContent = next.getAttribute('data-period');
                }

                // Het formulier toont wat de server werkelijk toepaste (bv. bijgestuurd groeipercentage)
                var serverGrowth = next.getAttribute('data-growth');
                var yearSelect = document.getElementById('insights-year');
                if (serverGrowth) {
                    growthInput.value = serverGrowth;
                    validateGrowth();
                }
                if (yearSelect && next.getAttribute('data-year')) {
                    yearSelect.value = next.getAttribute('data-year');
                }

                if (pushHistory && window.history && window.history.pushState) {
                    window.history.pushState({ insights: true }, '', pageTarget.toString());
                }
                setLoading(false);
            })
            .catch(function () {
                window.location.assign(pageTarget.toString());
            });
    }

    growthInput.addEventListener('input', validateGrowth);
    growthInput.addEventListener('blur', validateGrowth);

    form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        if (!validateGrowth()) {
            growthInput.focus();
            return;
        }
        var parsed = Math.round(Number(String(growthInput.value).trim().replace(',', '.')));
        growthInput.value = String(Math.max(2, Math.min(99, parsed)));
        refresh(pageUrl(), true);
    });

    window.addEventListener('popstate', function () {
        refresh(new URL(window.location.href), false);
    });
}());
