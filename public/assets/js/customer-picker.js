(function () {
    'use strict';

    var root = document.querySelector('[data-customer-picker]');
    if (!root) return;

    var input = root.querySelector('[data-picker-input]');
    var list = root.querySelector('[data-picker-results]');
    var chip = root.querySelector('[data-picker-chip]');
    var chipName = root.querySelector('[data-picker-chip-name]');
    var clearBtn = root.querySelector('[data-picker-clear]');
    var newBtn = root.querySelector('[data-picker-new]');
    var dialog = document.querySelector('[data-picker-dialog]');
    var quickForm = dialog ? dialog.querySelector('[data-picker-form]') : null;
    var errorBox = dialog ? dialog.querySelector('[data-picker-error]') : null;
    var cancelBtn = dialog ? dialog.querySelector('[data-picker-cancel]') : null;

    var idField = document.querySelector('[data-picker-id]');
    var nameField = document.querySelector('[data-picker-name]');
    var phoneField = document.querySelector('[data-picker-phone]');
    var emailField = document.querySelector('[data-picker-email]');

    var searchUrl = root.getAttribute('data-search-url');
    var msgNone = root.getAttribute('data-msg-none') || '';
    var msgError = root.getAttribute('data-msg-error') || '';

    var timer = null;
    var seq = 0;
    var controller = null;
    var results = [];
    var active = -1;

    function hideResults() {
        list.hidden = true;
        list.textContent = '';
        input.setAttribute('aria-expanded', 'false');
        active = -1;
    }

    function setActive(index) {
        var items = list.querySelectorAll('[role="option"]');
        items.forEach(function (li, i) {
            li.classList.toggle('is-active', i === index);
            li.setAttribute('aria-selected', i === index ? 'true' : 'false');
        });
        active = index;
    }

    function choose(customer) {
        idField.value = String(customer.id);
        nameField.value = customer.name || '';
        phoneField.value = customer.phone || '';
        emailField.value = customer.email || '';
        chipName.textContent = customer.name || '';
        chip.hidden = false;
        input.value = '';
        hideResults();
    }

    function render(customers) {
        list.textContent = '';
        results = customers;
        if (customers.length === 0) {
            var empty = document.createElement('li');
            empty.className = 'customers-picker-empty';
            empty.textContent = msgNone;
            list.appendChild(empty);
        }
        customers.forEach(function (c, i) {
            var li = document.createElement('li');
            li.setAttribute('role', 'option');
            li.className = 'customers-picker-item';
            var strong = document.createElement('strong');
            strong.textContent = c.name;
            li.appendChild(strong);
            var meta = [c.phone, c.email].filter(Boolean).join(' · ');
            if (meta) {
                var small = document.createElement('small');
                small.textContent = meta;
                li.appendChild(small);
            }
            li.addEventListener('mousedown', function (ev) {
                ev.preventDefault();
                choose(c);
            });
            li.addEventListener('mousemove', function () { setActive(i); });
            list.appendChild(li);
        });
        list.hidden = false;
        input.setAttribute('aria-expanded', 'true');
        active = -1;
    }

    function search(term) {
        var mine = ++seq;
        if (controller) controller.abort();
        controller = typeof AbortController === 'function' ? new AbortController() : null;
        fetch(searchUrl + '?q=' + encodeURIComponent(term), {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' },
            signal: controller ? controller.signal : undefined
        }).then(function (res) {
            if (!res.ok) throw new Error('http ' + res.status);
            return res.json();
        }).then(function (data) {
            if (mine !== seq) return;
            render(data && data.customers ? data.customers : []);
        }).catch(function (err) {
            if (err && err.name === 'AbortError') return;
            if (mine !== seq) return;
            list.textContent = '';
            var li = document.createElement('li');
            li.className = 'customers-picker-empty';
            li.textContent = msgError;
            list.appendChild(li);
            list.hidden = false;
        });
    }

    input.addEventListener('input', function () {
        clearTimeout(timer);
        var term = input.value.trim();
        if (term === '') {
            seq++;
            hideResults();
            return;
        }
        timer = setTimeout(function () { search(term); }, 250);
    });

    input.addEventListener('keydown', function (ev) {
        var count = results.length;
        if (ev.key === 'ArrowDown' && count > 0) {
            ev.preventDefault();
            setActive((active + 1) % count);
        } else if (ev.key === 'ArrowUp' && count > 0) {
            ev.preventDefault();
            setActive(active <= 0 ? count - 1 : active - 1);
        } else if (ev.key === 'Enter') {
            ev.preventDefault();
            if (active >= 0 && results[active]) choose(results[active]);
        } else if (ev.key === 'Escape') {
            hideResults();
        }
    });

    document.addEventListener('click', function (ev) {
        if (!root.contains(ev.target)) hideResults();
    });

    clearBtn.addEventListener('click', function () {
        idField.value = '';
        chip.hidden = true;
        chipName.textContent = '';
    });

    function openDialog() {
        if (!dialog) return;
        errorBox.hidden = true;
        errorBox.textContent = '';
        quickForm.reset();
        var term = input.value.trim();
        if (term) quickForm.elements.name.value = term;
        if (typeof dialog.showModal === 'function') dialog.showModal();
        else dialog.setAttribute('open', '');
        quickForm.elements.name.focus();
    }

    function closeDialog() {
        if (typeof dialog.close === 'function') dialog.close();
        else dialog.removeAttribute('open');
    }

    if (newBtn && dialog) {
        newBtn.addEventListener('click', openDialog);
        cancelBtn.addEventListener('click', closeDialog);

        quickForm.addEventListener('submit', function (ev) {
            ev.preventDefault();
            errorBox.hidden = true;
            var submit = quickForm.querySelector('[type="submit"]');
            submit.disabled = true;
            fetch(quickForm.getAttribute('action'), {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' },
                body: new FormData(quickForm)
            }).then(function (res) {
                return res.json().then(function (data) { return { ok: res.ok, data: data }; });
            }).then(function (r) {
                submit.disabled = false;
                if (r.ok && r.data && r.data.ok && r.data.customer) {
                    choose(r.data.customer);
                    closeDialog();
                } else {
                    errorBox.textContent = (r.data && r.data.error) || msgError;
                    errorBox.hidden = false;
                }
            }).catch(function () {
                submit.disabled = false;
                errorBox.textContent = msgError;
                errorBox.hidden = false;
            });
        });
    }
}());
