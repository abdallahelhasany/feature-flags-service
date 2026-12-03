/*
 * Flag editor: repeatable rows and the live "who gets it" preview.
 */
(function () {
    'use strict';

    var form = document.getElementById('flag-form');

    if (!form) {
        return;
    }

    var counters = {};

    function addRow(name) {
        var template = document.getElementById('tpl-' + name);
        var list = document.getElementById('rows-' + name);
        counters[name] = (counters[name] || 0) + 1;
        var html = template.innerHTML.replace(/__i__/g, 'n' + counters[name] + Date.now());
        list.insertAdjacentHTML('beforeend', html);
        schedulePreview();
    }

    form.addEventListener('click', function (event) {
        var add = event.target.closest('[data-add-row]');
        var remove = event.target.closest('[data-remove-row]');

        if (add) {
            event.preventDefault();
            addRow(add.getAttribute('data-add-row'));
        }

        if (remove) {
            event.preventDefault();
            remove.closest('.row-item').remove();
            schedulePreview();
        }
    });

    var number = form.querySelector('[name="rollout_percentage"]');
    var range = document.getElementById('rollout-range');

    if (number && range) {
        range.addEventListener('input', function () {
            number.value = range.value;
            schedulePreview();
        });
        number.addEventListener('input', function () {
            range.value = number.value === '' ? 0 : number.value;
        });
    }

    var timer = null;
    var summary = document.getElementById('preview-summary');
    var body = document.getElementById('preview-body');
    var fieldset = form.querySelector('fieldset');
    var token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    function schedulePreview() {
        clearTimeout(timer);
        timer = setTimeout(runPreview, 250);
    }

    function cell(text) {
        var td = document.createElement('td');
        td.textContent = text || '-';

        return td;
    }

    function render(data) {
        var s = data.summary;
        summary.textContent = s.on + ' of ' + s.total + ' customers (' + s.percent + '%)';

        var note = document.getElementById('preview-note');
        note.hidden = !s.kill_switch;

        body.replaceChildren();
        data.rows.forEach(function (row) {
            var tr = document.createElement('tr');
            var state = document.createElement('td');
            var badge = document.createElement('span');
            badge.className = 'badge ' + (row.enabled ? 'ok' : 'muted');
            badge.textContent = row.enabled ? 'On' : 'Off';
            state.appendChild(badge);
            tr.appendChild(cell(row.name));
            tr.appendChild(cell(row.tenant));
            tr.appendChild(cell(row.country));
            tr.appendChild(state);
            tr.appendChild(cell(row.reason));
            body.appendChild(tr);
        });
    }

    function runPreview() {
        // Disabled controls are skipped by FormData, so read-only viewers still get a preview.
        var wasDisabled = fieldset && fieldset.disabled;
        if (wasDisabled) {
            fieldset.disabled = false;
        }
        var data = new FormData(form);
        if (wasDisabled) {
            fieldset.disabled = true;
        }
        data.delete('_method');

        fetch(form.getAttribute('data-preview-url'), {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token },
            credentials: 'same-origin',
            body: data,
        })
            .then(function (response) {
                if (response.status === 422) {
                    summary.textContent = 'Fix the highlighted fields to see the preview.';
                    return null;
                }

                if (!response.ok) {
                    throw new Error('Preview failed');
                }

                return response.json();
            })
            .then(function (json) {
                if (json) {
                    render(json);
                }
            })
            .catch(function () {
                summary.textContent = 'Preview unavailable.';
            });
    }

    form.addEventListener('input', schedulePreview);
    form.addEventListener('change', schedulePreview);
    runPreview();
})();
