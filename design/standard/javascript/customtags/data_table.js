/*
 * data_table (content.ini [data_table]): sorting by column and filtering of rows, added to the server-rendered table.
 * Vanilla JavaScript, loaded as a module only by the tags that need it. The table is complete without it.
 *
 * Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * License: GNU General Public License v2.0 (or any later version)
 */
(function () {
    'use strict';

    function cellValue(row, index) {
        var cell = row.cells[index];
        var text = cell ? cell.textContent.trim() : '';
        var number = parseFloat(text.replace(/[^0-9.,-]/g, '').replace(',', '.'));
        return { text: text, number: isNaN(number) ? null : number };
    }

    function sortBy(table, index, button) {
        var body = table.tBodies[0];
        if (!body) {
            return;
        }
        var header = button.closest('th');
        var ascending = header.getAttribute('aria-sort') !== 'ascending';
        Array.prototype.forEach.call(table.tHead.rows[0].cells, function (th) {
            th.removeAttribute('aria-sort');
        });
        header.setAttribute('aria-sort', ascending ? 'ascending' : 'descending');
        var rows = Array.prototype.slice.call(body.rows);
        rows.sort(function (a, b) {
            var x = cellValue(a, index);
            var y = cellValue(b, index);
            var order = (x.number !== null && y.number !== null) ? x.number - y.number : x.text.localeCompare(y.text);
            return ascending ? order : -order;
        });
        rows.forEach(function (row) {
            body.appendChild(row);
        });
    }

    function enhance(box) {
        var table = box.querySelector('table');
        if (!table || !table.tHead || box.hasAttribute('data-exp-table-ready')) {
            return;
        }
        box.setAttribute('data-exp-table-ready', '');
        if (box.hasAttribute('data-exp-sortable')) {
            Array.prototype.forEach.call(table.tHead.rows[0].cells, function (th, index) {
                var button = document.createElement('button');
                button.type = 'button';
                button.className = 'exp-tag-data__sort';
                while (th.firstChild) {
                    button.appendChild(th.firstChild);
                }
                th.appendChild(button);
                button.addEventListener('click', function () {
                    sortBy(table, index, button);
                });
            });
        }
        if (box.hasAttribute('data-exp-filterable')) {
            var label = document.createElement('label');
            label.className = 'exp-tag-data__filter';
            var text = document.createElement('span');
            text.textContent = box.getAttribute('data-exp-filter-label') || 'Filter';
            var input = document.createElement('input');
            input.type = 'search';
            label.appendChild(text);
            label.appendChild(input);
            table.parentNode.insertBefore(label, table);
            input.addEventListener('input', function () {
                var needle = input.value.toLowerCase();
                Array.prototype.forEach.call(table.tBodies[0].rows, function (row) {
                    row.hidden = needle !== '' && row.textContent.toLowerCase().indexOf(needle) === -1;
                });
            });
        }
    }

    function start() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-exp-tag="data_table"]'), enhance);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
}());
