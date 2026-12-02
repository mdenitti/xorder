/*
 * XOrder onboarding tour engine.
 *
 * Ported from BadgeApp/cassur: per-page parts, global step numbers, 8-second
 * auto-advance with a pausable timer bar, white fade between pages via
 * ?start_tour=N, saved progress, and a one-time resume prompt.
 * Content comes from config/onboarding.php as window.XOrderTour (or via the
 * CSP-safe #xorder-tour data-tour-payload attribute).
 */
(function () {
    'use strict';

    var bootstrapEl = document.getElementById('xorder-tour');
    var csrfToken = bootstrapEl ? (bootstrapEl.getAttribute('data-csrf') || '') : '';
    if (!window.XOrderTour && bootstrapEl) {
        try {
            window.XOrderTour = JSON.parse(bootstrapEl.getAttribute('data-tour-payload') || 'null');
        } catch (err) {
            window.XOrderTour = null;
        }
    }

    var T = window.XOrderTour;
    if (!T || !T.parts || !T.parts.length) {
        return;
    }
    if (!window.driver || !window.driver.js) {
        console.warn('[Tour] Driver.js is not loaded.');
        return;
    }

    var TRANSITION_MS = 400;
    var WAIT_MS = 2000;
    var POLL_MS = 100;

    var parts = T.parts;
    var lastPartIndex = parts.length - 1;
    var partIndex = -1;
    for (var p = 0; p < parts.length; p++) {
        if (parts[p].key === T.currentPart) {
            partIndex = p;
            break;
        }
    }

    // ── Server calls (never in preview/impersonation: persist is false there) ──

    var pendingSave = Promise.resolve();

    function post(url, data) {
        if (!T.persist || !url) {
            return Promise.resolve();
        }
        var payload = new URLSearchParams(data || {});
        if (csrfToken && !payload.has('_csrf')) {
            payload.set('_csrf', csrfToken);
        }
        pendingSave = pendingSave.then(function () {
            return fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                keepalive: true,
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: payload
            }).then(function (response) {
                if (!response.ok) {
                    throw new Error('Tour state: ' + response.status);
                }
            });
        }).catch(function (e) {
            console.warn('[Tour] Could not save the tour state.', e);
        });

        return pendingSave;
    }

    function saveProgress(gi) { return post(T.endpoints.progress, { step: gi }); }
    function saveComplete() { return post(T.endpoints.complete); }
    function saveDismiss() { return post(T.endpoints.dismiss); }

    // ── URLs ──

    function withParams(href, params) {
        var url = new URL(href, window.location.href);
        Object.keys(params).forEach(function (k) {
            url.searchParams.set(k, params[k]);
        });
        return url.toString();
    }

    function lastGi(i) {
        return parts[i].offset + parts[i].steps.length - 1;
    }

    function partForGlobal(gi) {
        for (var i = parts.length - 1; i >= 0; i--) {
            if (gi >= parts[i].offset) {
                return i;
            }
        }
        return 0;
    }

    // Forward to part i or the first reachable part after it. A record part is
    // only reachable from the page of the part before it, through its first
    // record link; without one it is skipped.
    function forwardTarget(i) {
        for (; i < parts.length; i++) {
            if (parts[i].url) {
                return { index: i, url: withParams(parts[i].url, { start_tour: parts[i].offset }) };
            }
            var link = (i - 1 === partIndex && parts[i].record_link)
                ? document.querySelector(parts[i].record_link)
                : null;
            if (link && link.getAttribute('href')) {
                return { index: i, url: withParams(link.getAttribute('href'), { start_tour: parts[i].offset }) };
            }
        }
        return null;
    }

    // Back to the last step of part i. A record part is reached through its
    // source page, which forwards to the first record or, without records,
    // stays on its own last step (tour_dir=back).
    function backTarget(i) {
        for (; i >= 0; i--) {
            if (parts[i].url) {
                return { index: i, url: withParams(parts[i].url, { start_tour: lastGi(i) }) };
            }
            if (i > 0 && parts[i - 1].url) {
                return { index: i, url: withParams(parts[i - 1].url, { start_tour: lastGi(i), tour_dir: 'back' }) };
            }
        }
        return null;
    }

    function urlForGlobal(gi) {
        var t = partForGlobal(gi);
        return withParams(parts[t].url || parts[t - 1].url, { start_tour: gi });
    }

    function smoothNavigate(url) {
        clearAutoTimer();
        var overlay = document.createElement('div');
        overlay.className = 'onb-transition-overlay';
        document.body.appendChild(overlay);
        requestAnimationFrame(function () {
            overlay.classList.add('active');
        });
        setTimeout(function () {
            pendingSave.finally(function () {
                window.location.href = url;
            });
        }, TRANSITION_MS);
    }

    function goToGlobal(gi) {
        var t = partForGlobal(gi);
        if (t === partIndex) {
            startPart(gi - parts[t].offset);
            return;
        }
        var link = (t === partIndex + 1 && !parts[t].url && parts[t].record_link)
            ? document.querySelector(parts[t].record_link)
            : null;
        smoothNavigate(link && link.getAttribute('href')
            ? withParams(link.getAttribute('href'), { start_tour: gi })
            : urlForGlobal(gi));
    }

    // ── Auto-advance timer (pauses while hovering the popover) ──

    var autoTimer = null;
    var timerStartedAt = 0;
    var timerRemaining = 0;

    function timerBar() {
        return document.querySelector('.onb-timer-bar');
    }

    function clearAutoTimer() {
        if (autoTimer) {
            clearTimeout(autoTimer);
            autoTimer = null;
        }
        timerRemaining = 0;
        var bar = timerBar();
        if (bar) {
            bar.style.animation = 'none';
        }
    }

    function advance() {
        autoTimer = null;
        timerRemaining = 0;
        if (driverObj && driverObj.getActiveIndex() < visible.length - 1) {
            driverObj.moveNext();
        }
    }

    function resumeAutoTimer() {
        if (autoTimer || timerRemaining <= 0) {
            return;
        }
        timerStartedAt = Date.now();
        autoTimer = setTimeout(advance, timerRemaining);
        var bar = timerBar();
        if (bar) {
            bar.style.animationPlayState = 'running';
        }
    }

    function pauseAutoTimer() {
        if (!autoTimer) {
            return;
        }
        clearTimeout(autoTimer);
        autoTimer = null;
        timerRemaining -= Date.now() - timerStartedAt;
        var bar = timerBar();
        if (bar) {
            bar.style.animationPlayState = 'paused';
        }
    }

    function startAutoTimer() {
        clearAutoTimer();
        var duration = T.autoAdvanceMs || 8000;
        var bar = timerBar();
        if (bar) {
            void bar.offsetHeight; // restart the CSS animation
            bar.style.animation = 'onbTimerShrink ' + duration + 'ms linear forwards';
        }
        timerRemaining = duration;
        resumeAutoTimer();
    }

    function addTimerBar(wrapper) {
        if (!wrapper.querySelector('.onb-timer-bar-wrap')) {
            var wrap = document.createElement('div');
            wrap.className = 'onb-timer-bar-wrap';
            wrap.innerHTML = '<div class="onb-timer-bar"></div>';
            wrapper.appendChild(wrap);
        }
        if (!wrapper.dataset.onbBound) {
            wrapper.dataset.onbBound = '1';
            wrapper.addEventListener('mouseenter', pauseAutoTimer);
            wrapper.addEventListener('mouseleave', resumeAutoTimer);
        }
    }

    // ── Playing one part ──

    var driverObj = null;
    var visible = [];
    var activeIdx = -1;
    var finished = false;

    function isVisible(el) {
        if (!el || !el.getClientRects().length) {
            return false;
        }
        var style = window.getComputedStyle(el);
        if (style.visibility === 'hidden' || style.display === 'none') {
            return false;
        }
        var rect = el.getBoundingClientRect();
        return rect.width > 0 && rect.height > 0 && rect.bottom > -200 && rect.top < 10000;
    }

    function waitForElements(steps, done) {
        var started = Date.now();
        (function check() {
            var any = steps.some(function (s) {
                return isVisible(document.querySelector(s.selector));
            });
            if (any || Date.now() - started >= WAIT_MS) {
                done();
                return;
            }
            setTimeout(check, POLL_MS);
        })();
    }

    function finish() {
        finished = true;
        clearAutoTimer();
        saveComplete();
        if (driverObj) {
            var d = driverObj;
            driverObj = null;
            d.destroy();
        }
    }

    function startPart(localIndex) {
        if (partIndex < 0) {
            return;
        }
        var part = parts[partIndex];
        waitForElements(part.steps, function () {
            visible = part.steps.filter(function (s) {
                return isVisible(document.querySelector(s.selector));
            });

            if (!visible.length) {
                var onward = partIndex < lastPartIndex ? forwardTarget(partIndex + 1) : null;
                if (onward) {
                    smoothNavigate(onward.url);
                } else {
                    finish();
                }
                return;
            }

            var wanted = part.steps[Math.max(0, Math.min(localIndex, part.steps.length - 1))].gi;
            var start = visible.length - 1;
            for (var i = 0; i < visible.length; i++) {
                if (visible[i].gi >= wanted) {
                    start = i;
                    break;
                }
            }

            if (driverObj) {
                driverObj.destroy();
            }
            finished = false;
            buildDriver().drive(start);
        });
    }

    function buildDriver() {
        var next = partIndex < lastPartIndex ? forwardTarget(partIndex + 1) : null;
        var prev = partIndex > 0 ? backTarget(partIndex - 1) : null;
        var finishedByButton = false;
        var labels = T.labels || {};

        driverObj = window.driver.js.driver({
            showProgress: true,
            progressText: labels.progress || '{{current}} / {{total}}',
            nextBtnText: labels.next || 'Next',
            prevBtnText: labels.back || 'Back',
            doneBtnText: labels.finish || 'Finish tour',
            allowClose: true,
            disableActiveInteraction: true,
            overlayColor: 'rgba(12, 33, 27, 0.58)',
            steps: visible.map(function (s) {
                return {
                    element: s.selector,
                    popover: { title: s.title, description: s.text, side: s.side, align: 'start' }
                };
            }),

            onHighlightStarted: function () {
                if (!driverObj) {
                    return;
                }
                activeIdx = driverObj.getActiveIndex();
                saveProgress(visible[activeIdx].gi);
                // Never call driverObj.setConfig() here: in Driver.js v1 it
                // replaces the whole config (steps and hooks included).
            },

            onNextClick: function () {
                if (!driverObj) {
                    return;
                }
                if (driverObj.getActiveIndex() < visible.length - 1) {
                    driverObj.moveNext();
                } else if (next) {
                    smoothNavigate(next.url);
                } else {
                    finishedByButton = true;
                    finish();
                }
            },

            onPrevClick: function () {
                if (!driverObj) {
                    return;
                }
                if (driverObj.getActiveIndex() > 0) {
                    driverObj.movePrevious();
                } else if (prev) {
                    smoothNavigate(prev.url);
                }
            },

            onPopoverRender: function (popover) {
                if (!driverObj) {
                    return;
                }
                var idx = driverObj.getActiveIndex();
                var isLast = idx === visible.length - 1;
                popover.closeButton.setAttribute('aria-label', labels.close || 'Close');

                var partLabel = (labels.part || 'Part {{part}}/{{parts}}')
                    .replace('{{part}}', String(partIndex + 1))
                    .replace('{{parts}}', String(parts.length));
                var stepLabel = (labels.progress || '{{current}} / {{total}}')
                    .replace('{{current}}', String(visible[idx].gi + 1))
                    .replace('{{total}}', String(lastGi(lastPartIndex) + 1));
                popover.progress.textContent = stepLabel + ' (' + partLabel + ')';

                if (isLast && next) {
                    popover.nextButton.textContent = (labels.to || 'To') + ' ' + parts[next.index].label;
                    popover.nextButton.classList.add('onb-nav-btn');
                } else if (isLast) {
                    popover.nextButton.textContent = labels.finish || 'Finish tour';
                    popover.nextButton.classList.add('onb-done-btn');
                }
                if (idx === 0 && prev) {
                    // Driver disables Back on a part's first step; here it leads to the previous page.
                    popover.previousButton.disabled = false;
                    popover.previousButton.classList.remove('driver-popover-btn-disabled');
                    popover.previousButton.textContent = (labels.backTo || 'Back to') + ' ' + parts[prev.index].label;
                    popover.previousButton.classList.add('onb-nav-btn');
                }

                addTimerBar(popover.wrapper);
                if (isLast) {
                    clearAutoTimer(); // the user clicks to change page or finish
                } else {
                    startAutoTimer();
                }
            },

            onDestroyed: function () {
                clearAutoTimer();
                // Closing (x / Esc) on the very last step counts as finishing.
                if (!finished && !finishedByButton && !next && activeIdx === visible.length - 1) {
                    saveComplete();
                }
                driverObj = null;
            }
        });

        return driverObj;
    }

    // ── Welcome panel and resume prompt ──

    function closeMenus() {
        var more = document.querySelector('details.nav-more');
        if (more && more.open) {
            more.open = false;
        }
        var drawerClose = document.getElementById('mobile-nav-close');
        var drawer = document.getElementById('mobile-nav-drawer');
        if (drawer && drawer.classList.contains('is-open') && drawerClose) {
            drawerClose.click();
        }
    }

    function bindPanels(offerResume) {
        Array.prototype.forEach.call(document.querySelectorAll('[data-onb-start]'), function (el) {
            el.addEventListener('click', function (e) {
                e.preventDefault();
                closeMenus();
                var panel = document.querySelector('[data-onb-panel]');
                if (panel) {
                    panel.remove();
                }
                goToGlobal(0);
            });
        });

        Array.prototype.forEach.call(document.querySelectorAll('[data-onb-dismiss]'), function (el) {
            el.addEventListener('click', function (e) {
                e.preventDefault();
                saveDismiss();
                var panel = el.closest('[data-onb-panel]');
                if (panel) {
                    panel.classList.add('is-leaving');
                    setTimeout(function () { panel.remove(); }, 250);
                }
            });
        });

        var modal = document.getElementById('onbResumeModal');
        if (offerResume && modal && T.resume && T.state && T.state.last_step !== null) {
            var chosen = false;
            var resumeBtn = modal.querySelector('[data-onb-resume]');
            var restartBtn = modal.querySelector('[data-onb-restart]');
            var laterBtn = modal.querySelector('[data-onb-later]');

            if (resumeBtn) {
                resumeBtn.addEventListener('click', function () {
                    chosen = true;
                    modal.close();
                    goToGlobal(T.state.last_step);
                });
            }
            if (restartBtn) {
                restartBtn.addEventListener('click', function () {
                    chosen = true;
                    modal.close();
                    goToGlobal(0);
                });
            }
            if (laterBtn) {
                laterBtn.addEventListener('click', function () {
                    modal.close();
                });
            }
            modal.addEventListener('click', function (event) {
                if (event.target === modal) {
                    modal.close();
                }
            });
            // "Not now", backdrop click, and Esc all close without choosing.
            modal.addEventListener('close', function () {
                if (!chosen) {
                    saveDismiss();
                }
            });
            modal.showModal();
        }
    }

    // ── Public API ──

    window.startXOrderTour = goToGlobal;

    // ── On page load: continue a tour that brought us here ──

    function bootTour() {
        var url = new URL(window.location.href);
        var raw = url.searchParams.get('start_tour');

        // A tour already running brought us here: no resume prompt on top of it.
        bindPanels(raw === null);
        if (raw === null) {
            return;
        }
        var dir = url.searchParams.get('tour_dir');
        var hopped = url.searchParams.get('tour_hop') !== null;
        ['start_tour', 'tour_dir', 'tour_hop'].forEach(function (k) {
            url.searchParams.delete(k);
        });
        window.history.replaceState({}, document.title, url.pathname + url.search + url.hash);

        var gi = Math.max(0, Math.min(parseInt(raw, 10) || 0, lastGi(lastPartIndex)));
        var t = partForGlobal(gi);

        if (t === partIndex) {
            startPart(gi - parts[t].offset);
            return;
        }

        // The source page of a record part: forward to its first record.
        if (partIndex >= 0 && t === partIndex + 1 && !parts[t].url && parts[t].record_link) {
            var link = document.querySelector(parts[t].record_link);
            if (link && link.getAttribute('href')) {
                window.location.href = withParams(link.getAttribute('href'), { start_tour: gi });
            } else if (dir === 'back') {
                startPart(parts[partIndex].steps.length - 1);
            } else {
                var onward = forwardTarget(t + 1);
                if (onward) {
                    window.location.href = onward.url;
                } else {
                    finish();
                }
            }
            return;
        }

        // Wrong page (menu link, resume, or redirect). Go once; never loop.
        if (hopped) {
            console.warn('[Tour] Could not reach part "' + parts[t].key + '" from this page.');
            return;
        }
        smoothNavigate(withParams(urlForGlobal(gi), { tour_hop: 1 }));
    }

    if (document.readyState === 'complete') {
        bootTour();
    } else {
        window.addEventListener('load', bootTour, { once: true });
    }
})();
