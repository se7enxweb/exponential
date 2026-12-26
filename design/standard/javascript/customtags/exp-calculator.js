/*
 * Calculators of library custom tags (roi_calculator, loan_payment_calculator ...). Vanilla JavaScript, linked on
 * demand as a module. Each form [data-exp-calc="<kind>"] has number inputs by name and an <output> the result goes
 * to, as the reader types; the output is a polite live region. Without JavaScript the form says it needs it.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';

    function annuity(principal, ratePercent, months) {
        var r = ratePercent / 1200;
        if (months <= 0) {
            return NaN;
        }
        return r === 0 ? principal / months : principal * r / (1 - Math.pow(1 + r, -months));
    }

    var kinds = {
        roi: function (v) { return v.investment > 0 ? (v.gain - v.investment) / v.investment * 100 : NaN; },
        savings: function (v) {
            var r = v.rate / 1200, n = v.years * 12;
            return r === 0 ? v.monthly * n : v.monthly * (Math.pow(1 + r, n) - 1) / r;
        },
        loan: function (v) { return annuity(v.amount, v.rate, v.term); },
        vat: function (v) { return v.amount * (1 + v.vat / 100); },
        mortgage: function (v) { return annuity(v.amount - v.deposit, v.rate, v.years * 12); },
        discount: function (v) { return v.price * (1 - v.percent / 100); },
        unit: function (v) { return v.quantity > 0 ? v.price / v.quantity : NaN; }
    };

    function calculate(form) {
        var kind = kinds[form.getAttribute('data-exp-calc')];
        var out = form.querySelector('[data-exp-calc-out]');
        if (!kind || !out) {
            return;
        }
        var values = {};
        Array.prototype.forEach.call(form.querySelectorAll('input[type="number"]'), function (input) {
            values[input.name] = parseFloat(input.value) || 0;
        });
        var result = kind(values);
        var unit = form.getAttribute('data-exp-calc-unit') || '';
        if (!isFinite(result)) {
            out.textContent = '\u2013';
            return;
        }
        var number = new Intl.NumberFormat(document.documentElement.lang || undefined, { maximumFractionDigits: 2, minimumFractionDigits: 2 }).format(result);
        out.textContent = unit === '%' ? number + '\u00a0%' : (unit ? number + '\u00a0' + unit : number);
    }

    function activate(root) {
        Array.prototype.forEach.call(root.querySelectorAll('form[data-exp-calc]:not([data-exp-calc-ready])'), function (form) {
            form.setAttribute('data-exp-calc-ready', '');
            form.addEventListener('input', function () {
                calculate(form);
            });
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                calculate(form);
            });
            calculate(form);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            activate(document);
        });
    } else {
        activate(document);
    }
}());
