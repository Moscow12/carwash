/**
 * One date picker for every <input type="date">, "month" and "datetime-local" in the system.
 *
 * Write a normal input (wire:model, min, max, required, readonly all work); nothing else is needed.
 * The input shows a friendly date ("26 Dec 2026") while its .value stays in the native format
 * ("2026-12-26"), so Livewire, Alpine and form posts see exactly what a native date input gives.
 * No extra elements are added next to the input, so Livewire can re-render the page freely.
 */
(function () {
    'use strict';

    var KINDS = { 'date': 'date', 'month': 'month', 'datetime-local': 'datetime' };
    var SELECTOR = 'input[type="date"], input[type="month"], input[type="datetime-local"]';
    var MARK = 'data-date-picker';
    var native = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
    var script = document.currentScript;
    var text = JSON.parse(script.dataset.text);
    var language = script.dataset.locale || 'en';
    var states = new WeakMap();
    var current = null; // { el, picker }

    function names(options, dates) {
        var format = new Intl.DateTimeFormat(language, options);
        return dates.map(function (date) { return format.format(date); });
    }

    var months = Array.from({ length: 12 }, function (_, i) { return new Date(2026, i, 1); });
    var days = Array.from({ length: 7 }, function (_, i) { return new Date(2026, 1, 1 + i); }); // 1 Feb 2026 is a Sunday
    var locale = {
        firstDayOfWeek: 1,
        weekdays: { shorthand: names({ weekday: 'short' }, days), longhand: names({ weekday: 'long' }, days) },
        months: { shorthand: names({ month: 'short' }, months), longhand: names({ month: 'long' }, months) },
        time_24hr: true
    };

    if (language === 'sw') { // browsers give the full Swahili day names even for "short"
        locale.weekdays.shorthand = ['Jpl', 'Jtt', 'Jnn', 'Jtn', 'Alh', 'Ijm', 'Jms'];
    }

    function pad(number, length) {
        return String(number).padStart(length || 2, '0');
    }

    function parse(value) {
        var part = /^(\d{4})-(\d{2})(?:-(\d{2})(?:[T ](\d{2}):(\d{2}))?)?/.exec(value || '');
        if (!part) return null;
        var day = Number(part[3] || 1);
        var date = new Date(2000, 0, 1, Number(part[4] || 0), Number(part[5] || 0));
        date.setFullYear(Number(part[1]), part[2] - 1, day);
        return date.getMonth() === part[2] - 1 && date.getDate() === day ? date : null;
    }

    function toValue(date, kind) {
        if (!date) return '';
        var value = pad(date.getFullYear(), 4) + '-' + pad(date.getMonth() + 1);
        if (kind !== 'month') value += '-' + pad(date.getDate());
        if (kind === 'datetime') value += 'T' + pad(date.getHours()) + ':' + pad(date.getMinutes());
        return value;
    }

    function toDisplay(date, kind) {
        if (!date) return '';
        var label = locale.months.shorthand[date.getMonth()] + ' ' + date.getFullYear();
        if (kind !== 'month') label = date.getDate() + ' ' + label;
        if (kind === 'datetime') label += ', ' + pad(date.getHours()) + ':' + pad(date.getMinutes());
        return label;
    }

    function render(el) {
        var state = states.get(el);
        native.set.call(el, toDisplay(parse(state.value), state.kind));
    }

    /** Presentation attributes. Livewire puts the server's back on every update, so this runs again after it. */
    function dress(el) {
        var state = states.get(el);
        if (KINDS[el.type]) {
            state.kind = KINDS[el.type];
            state.value = toValue(parse(state.value), state.kind);
        }
        el.type = 'text';
        el.setAttribute(MARK, state.kind);
        el.setAttribute('inputmode', 'none');
        el.setAttribute('autocomplete', 'off');
        el.setAttribute('aria-haspopup', 'dialog');
        if (!el.placeholder) el.placeholder = state.kind === 'month' ? text.selectMonth : text.selectDate;
        render(el);
    }

    function enhance(el) {
        if (states.has(el)) return dress(el);

        var kind = KINDS[el.type];
        states.set(el, { kind: kind, value: toValue(parse(native.get.call(el)), kind) });
        Object.defineProperty(el, 'value', {
            configurable: true,
            get: function () { return states.get(el).value; },
            set: function (value) {
                var state = states.get(el);
                state.value = toValue(parse(value == null ? '' : String(value)), state.kind);
                render(el);
            }
        });
        el.addEventListener('click', onClick);
        el.addEventListener('keydown', onKeydown);
        el.addEventListener('beforeinput', onBeforeInput);
        dress(el);
    }

    /** The element was reused for an ordinary text input. */
    function release(el) {
        if (current && current.el === el) current.picker.close();
        delete el.value;
        states.delete(el);
        el.removeEventListener('click', onClick);
        el.removeEventListener('keydown', onKeydown);
        el.removeEventListener('beforeinput', onBeforeInput);
        ['inputmode', 'aria-haspopup'].forEach(function (name) { el.removeAttribute(name); });
        native.set.call(el, '');
    }

    function commit(el, value) {
        if (!states.has(el) || el.value === value) return;
        el.value = value;
        el.dispatchEvent(new Event('input', { bubbles: true }));
        el.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function onBeforeInput(event) {
        event.preventDefault(); // dates are picked, not typed
    }

    function onClick(event) {
        open(event.currentTarget);
    }

    function onKeydown(event) {
        var el = event.currentTarget;
        if (el.readOnly || el.disabled) return;

        if (event.key === 'Enter' || event.key === ' ' || event.key === 'ArrowDown') {
            event.preventDefault();
            open(el);
            var calendar = current && current.picker.calendarContainer;
            var target = calendar && (calendar.querySelector('.selected')
                || calendar.querySelector('.today:not(.flatpickr-disabled)')
                || calendar.querySelector('.flatpickr-day:not(.flatpickr-disabled), .flatpickr-monthSelect-month:not(.flatpickr-disabled)'));
            if (target) target.focus();
        } else if ((event.key === 'Backspace' || event.key === 'Delete') && !el.required) {
            event.preventDefault();
            commit(el, '');
            if (current && current.el === el) current.picker.close();
        } else if ((event.key === 'Escape' || event.key === 'Tab') && current && current.el === el) {
            if (event.key === 'Escape') event.stopPropagation(); // close the calendar, not the dialog behind it
            current.picker.close();
        }
    }

    function footerButton(label, action, disabled) {
        var button = document.createElement('button');
        button.type = 'button';
        button.textContent = label;
        button.disabled = !!disabled;
        button.addEventListener('click', action);
        return button;
    }

    function footer(el, kind, picker, min, max) {
        var now = new Date();
        var today = toValue(now, kind);
        var bar = document.createElement('div');
        bar.className = 'date-picker-footer';

        if (!el.required) {
            bar.appendChild(footerButton(text.clear, function () {
                picker.clear(false);
                commit(el, '');
                picker.close();
            }));
        }
        bar.appendChild(footerButton(kind === 'month' ? text.thisMonth : text.today, function () {
            picker.setDate(parse(today), false);
            commit(el, today);
            picker.close();
        }, (min && today < toValue(min, kind)) || (max && today > toValue(max, kind))));
        if (kind === 'datetime') {
            bar.appendChild(footerButton(text.close, function () { picker.close(); }));
        }
        return bar;
    }

    function open(el) {
        if (el.readOnly || el.disabled || (current && current.el === el)) return;
        if (current) current.picker.close();

        var kind = states.get(el).kind;
        var min = parse(el.getAttribute('min'));
        var max = parse(el.getAttribute('max'));
        var picker = window.flatpickr(document.createElement('input'), {
            locale: locale,
            defaultDate: parse(el.value),
            minDate: min || undefined,
            maxDate: max || undefined,
            enableTime: kind === 'datetime',
            time_24hr: true,
            minuteIncrement: 1,
            disableMobile: true,
            clickOpens: false,
            positionElement: el,
            ignoredFocusElements: [el],
            plugins: kind === 'month' ? [window.monthSelectPlugin({ shorthand: true, dateFormat: 'Y-m' })] : [],
            onChange: function (dates) {
                if (dates.length) commit(el, toValue(dates[0], kind));
            },
            onClose: function (dates, _, instance) {
                if (!current || current.picker !== instance) return;
                current = null;
                if (dates.length) commit(el, toValue(dates[0], kind));
                if (el.isConnected && (document.activeElement === document.body || instance.calendarContainer.contains(document.activeElement))) {
                    el.focus({ preventScroll: true });
                }
                setTimeout(function () { instance.destroy(); }); // flatpickr still uses itself after this hook
            }
        });

        picker.calendarContainer.classList.add('date-picker');
        picker.calendarContainer.appendChild(footer(el, kind, picker, min, max));
        current = { el: el, picker: picker };
        picker.open();
    }

    new MutationObserver(function (changes) {
        changes.forEach(function (change) {
            if (change.type === 'attributes') {
                var el = change.target;
                if (KINDS[el.type] && el.matches(SELECTOR)) enhance(el);
                else if (states.has(el) && !el.hasAttribute(MARK)) release(el);
                return;
            }
            change.addedNodes.forEach(function (node) {
                if (node.nodeType !== 1) return;
                if (node.matches(SELECTOR)) enhance(node);
                node.querySelectorAll(SELECTOR).forEach(enhance);
            });
        });
        if (current && !current.el.isConnected) current.picker.close();
    }).observe(document, { subtree: true, childList: true, attributes: true, attributeFilter: ['type', MARK] });

    document.querySelectorAll(SELECTOR).forEach(enhance);

    // Plain form posts send the native value, not the friendly text
    document.addEventListener('formdata', function (event) {
        Array.from(event.target.elements).forEach(function (el) {
            if (states.has(el) && el.name && !el.disabled) event.formData.set(el.name, el.value);
        });
    });

    // Stay attached to the input when a modal or panel scrolls behind the calendar
    document.addEventListener('scroll', function (event) {
        if (current && !current.picker.calendarContainer.contains(event.target)) current.picker._positionCalendar();
    }, true);
})();
