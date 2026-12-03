(function () {
    'use strict';

    function start() {
        if (!document.body.matches('body.customers.scaf-client-quality') || document.body.classList.contains('admin')) {
            return;
        }
        var root = document.getElementById('wrapper');
        if (!root) return;

        function enhance() {
            root.querySelectorAll('table.dt-table').forEach(function (table) {
                // Core appDataTableInline owns wrapping and initialization. Never reparent a table.
                var viewport = table.parentElement;
                if (!viewport || !viewport.matches('.table-responsive, .dataTables_scrollBody')) return;
                viewport.classList.add('scaf-client-table-scroll');
                if (!viewport.hasAttribute('tabindex')) viewport.setAttribute('tabindex', '0');
                if (!viewport.hasAttribute('aria-label') && !viewport.hasAttribute('aria-labelledby')) {
                    var labels = Array.prototype.map.call(table.querySelectorAll('thead th'), function (th) {
                        return th.textContent.trim();
                    }).filter(Boolean);
                    if (labels.length) {
                        viewport.setAttribute('role', 'region');
                        // Reuse the rendered (translated) headers. No new UI strings or HTML.
                        viewport.setAttribute('aria-label', labels.join(' · '));
                    }
                }
            });
            root.querySelectorAll('.project_tab_overview').forEach(function (tab) {
                var track = tab.closest('.horizontal-scrollable-tabs');
                if (track) track.classList.add('scaf-client-project-tabs');
            });
        }

        enhance();
        if (window.jQuery) {
            window.jQuery(root).on('init.dt.scafClientQuality draw.dt.scafClientQuality', 'table.dt-table', enhance);
        }
    }

    if (window.jQuery) window.jQuery(start);
    else if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
}());
