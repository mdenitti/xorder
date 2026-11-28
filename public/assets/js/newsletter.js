(function () {
    'use strict';

    var previewTargets = {
        subject: document.getElementById('newsletter-preview-subject'),
        preheader: document.getElementById('newsletter-preview-preheader'),
        headline: document.getElementById('newsletter-preview-headline'),
        body: document.getElementById('newsletter-preview-body'),
        'cta-label': document.getElementById('newsletter-preview-cta')
    };
    document.querySelectorAll('[data-newsletter-preview]').forEach(function (field) {
        var target = previewTargets[field.dataset.newsletterPreview];
        if (!target) {
            return;
        }

        var updatePreview = function () {
            var value = field.value.trim();
            target.textContent = value || field.dataset.newsletterDefault || '';

            if (field.dataset.newsletterPreview === 'cta-label') {
                var wrapper = document.getElementById('newsletter-preview-cta-wrap');
                if (wrapper) {
                    wrapper.hidden = value === '';
                }
            }
        };

        field.addEventListener('input', updatePreview);
    });

    var body = document.getElementById('newsletter-body');
    var bodyCount = document.getElementById('newsletter-body-count');
    if (body && bodyCount) {
        body.addEventListener('input', function () {
            bodyCount.textContent = Array.from(body.value).length;
        });
    }

    document.querySelectorAll('[data-newsletter-alert]').forEach(function (button) {
        button.addEventListener('click', function () {
            window.alert(button.dataset.newsletterAlert);
        });
    });

    document.querySelectorAll('form[data-newsletter-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.dataset.newsletterConfirm)) {
                event.preventDefault();
            }
        });
    });
})();
