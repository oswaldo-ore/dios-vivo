(() => {
    'use strict';

    const selector = 'input[data-money-scale]';
    const scaleOf = input => /^\d{1,2}$/.test(input.dataset.moneyScale)
        ? parseInt(input.dataset.moneyScale, 10)
        : 2;
    const ungroup = value => value.replace(/,/g, '');
    const group = value => value.replace(/^\d+/, whole => whole.replace(/\B(?=(\d{3})+(?!\d))/g, ','));

    function parse(value, scale, editing = false) {
        const match = /^(\d{1,3}(?:,\d{3})+|\d*)(?:\.(\d*))?$/.exec(value);
        if (!match || match[0] !== value || (match[2] ?? '').length > scale) {
            return null;
        }
        if (editing) {
            return ungroup(value);
        }
        if (!(match[1] || match[2]) || match[2] === '') {
            return null;
        }

        const whole = ungroup(match[1]).replace(/^0+/, '') || '0';
        const fraction = (match[2] ?? '').replace(/0+$/, '');
        return fraction ? `${whole}.${fraction}` : whole;
    }

    function format(value, scale) {
        const raw = parse(value, scale);
        return raw === null ? value : group(raw);
    }

    function set(input, value) {
        input.value = format(value, scaleOf(input));
    }

    function renderEdit(input, value, start, end = start) {
        const raw = parse(value, scaleOf(input), true);
        const display = raw === null ? value : group(raw);
        const position = offset => {
            if (raw === null) {
                return offset;
            }
            const digits = ungroup(value.slice(0, offset)).length;
            let index = 0;
            for (let seen = 0; index < display.length && seen < digits; index++) {
                if (display[index] !== ',') {
                    seen++;
                }
            }
            return index;
        };
        if (input.value !== display) {
            input.value = display;
            input.setSelectionRange(position(start), position(end));
        } else if (input.selectionStart !== position(start) || input.selectionEnd !== position(end)) {
            input.setSelectionRange(position(start), position(end));
        }
    }

    function replaceSelection(input, inserted, deletion = '') {
        const raw = parse(input.value, scaleOf(input), true);
        if (raw === null) {
            return false;
        }
        let start = ungroup(input.value.slice(0, input.selectionStart)).length;
        let end = ungroup(input.value.slice(0, input.selectionEnd)).length;
        if (input.selectionStart === input.selectionEnd && deletion) {
            if (deletion === 'deleteContentBackward') {
                start = Math.max(0, start - 1);
            } else {
                end++;
            }
        }

        const value = raw.slice(0, start) + inserted + raw.slice(end);
        renderEdit(input, value, start + inserted.length);
        return true;
    }

    document.addEventListener('beforeinput', event => {
        const input = event.target;
        if (!event.cancelable || event.isComposing || !input.matches?.(selector) || input.readOnly
            || !/[0-9],[0-9]/.test(input.value)) {
            return;
        }
        if (event.inputType === 'insertText' && typeof event.data === 'string' && !event.data.includes(',')) {
            if (replaceSelection(input, event.data)) {
                event.preventDefault();
            }
        } else if (['deleteContentBackward', 'deleteContentForward'].includes(event.inputType)
            && replaceSelection(input, '', event.inputType)) {
            event.preventDefault();
        }
    });

    document.addEventListener('paste', event => {
        const input = event.target;
        if (!input.matches?.(selector) || input.readOnly || !event.clipboardData) {
            return;
        }
        const pasted = event.clipboardData.getData('text/plain');
        if (parse(pasted, scaleOf(input)) === null) {
            // Do not splice a malformed fragment into a different, valid amount.
            event.preventDefault();
            if (pasted !== '' && !/[\r\n]/.test(pasted)
                && input.selectionStart === 0 && input.selectionEnd === input.value.length) {
                renderEdit(input, pasted, pasted.length);
            }
            return;
        }
        if (replaceSelection(input, ungroup(pasted))) {
            event.preventDefault();
        }
    });

    document.addEventListener('input', event => {
        const input = event.target;
        if (input.matches?.(selector) && !event.isComposing) {
            renderEdit(input, input.value, input.selectionStart, input.selectionEnd);
        }
    });

    document.addEventListener('focusout', event => {
        const input = event.target;
        if (input.matches?.(selector)) {
            set(input, input.value);
        }
    });

    function formatInputs(inputs) {
        for (const input of inputs) {
            if (input.matches(selector)) {
                set(input, input.value);
            }
        }
    }

    const formatInitialInputs = () => formatInputs(document.querySelectorAll(selector));
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', formatInitialInputs, {once: true});
    } else {
        formatInitialInputs();
    }

    document.addEventListener('reset', event => {
        const form = event.target;
        if (form.elements) {
            requestAnimationFrame(() => {
                if (!event.defaultPrevented) {
                    formatInputs(form.elements);
                }
            });
        }
    });

    window.MoneyInput = {
        read: input => parse(input.value, scaleOf(input)),
        set,
        format,
    };
})();
