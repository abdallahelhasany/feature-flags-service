/*
 * Feature flag helper. Reads window.FEATURE_FLAGS (printed by @flagsScript)
 * and shows or hides elements marked with data-flag="key" (visible when on)
 * or data-flag-off="key" (visible when off).
 */
(function () {
    'use strict';

    var flags = window.FEATURE_FLAGS || {};

    function enabled(key) {
        return flags[key] === true;
    }

    function apply(root) {
        var scope = root || document;

        scope.querySelectorAll('[data-flag]').forEach(function (el) {
            el.hidden = !enabled(el.getAttribute('data-flag'));
        });
        scope.querySelectorAll('[data-flag-off]').forEach(function (el) {
            el.hidden = enabled(el.getAttribute('data-flag-off'));
        });
    }

    function refresh(url) {
        return fetch(url || '/flags/me', {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('Could not load flags (' + response.status + ')');
                }

                return response.json();
            })
            .then(function (data) {
                flags = data;
                apply();
                document.dispatchEvent(new CustomEvent('flags:updated', { detail: flags }));

                return flags;
            });
    }

    window.Flags = {
        enabled: enabled,
        all: function () {
            return Object.assign({}, flags);
        },
        apply: apply,
        refresh: refresh,
    };

    document.addEventListener('DOMContentLoaded', function () {
        apply();
    });
})();
