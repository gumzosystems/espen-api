/* global DataTable, jQuery */
window.EspenGrid = (function ($) {
    'use strict';

    function init(cfg) {
        var $form = $(cfg.form);
        var $status = $(cfg.status);
        var table = null;

        function currentFilters() {
            var out = {};
            $form.serializeArray().forEach(function (f) {
                if (f.value !== '') { out[f.name] = f.value; }
            });
            return out;
        }

        function setStatus(msg, isError) {
            $status.text(msg).toggleClass('text-red-600', !!isError).toggleClass('text-slate-500', !isError);
        }

        function viewHref(id, filters) {
            var q = $.param($.extend({}, filters, {id: id}));
            return cfg.viewUrl + (cfg.viewUrl.indexOf('?') === -1 ? '?' : '&') + q;
        }

        function exportName() {
            return cfg.exportName + '_' + new Date().toISOString().slice(0, 10);
        }

        function render(res, filters) {
            if (table) {
                table.destroy();
                $(cfg.table).empty();
                table = null;
            }

            // column 0 = row id -> "View" button; columns 1..n = API fields (positional, so odd names are safe)
            var columns = [{
                title: '',
                data: 0,
                orderable: false,
                searchable: false,
                className: 'no-export text-nowrap',
                render: function (id, type) {
                    if (type !== 'display') { return id; }
                    return $('<a>', {
                        href: viewHref(id, filters),
                        text: 'View',
                        'class': 'rounded border border-blue-600 px-2 py-1 text-xs text-blue-600 hover:bg-blue-50'
                    })[0].outerHTML;
                }
            }];
            res.columns.forEach(function (name, i) {
                columns.push({
                    title: $('<div>').text(name).html(),
                    data: i + 1,
                    render: DataTable.render.text()
                });
            });

            var ex = {columns: ':not(.no-export)'};
            table = new DataTable(cfg.table, {
                data: res.data,
                columns: columns,
                deferRender: true,
                scrollX: true,
                pageLength: 25,
                order: [],
                layout: {
                    topStart: {
                        buttons: [
                            {extend: 'copyHtml5', exportOptions: ex},
                            {extend: 'csvHtml5', exportOptions: ex, filename: exportName},
                            {extend: 'excelHtml5', exportOptions: ex, filename: exportName},
                            {extend: 'pdfHtml5', exportOptions: ex, filename: exportName, orientation: 'landscape', pageSize: 'A3'},
                            {extend: 'print', exportOptions: ex},
                            'colvis',
                            'pageLength'
                        ]
                    },
                    topEnd: 'search',
                    bottomStart: 'info',
                    bottomEnd: 'paging'
                }
            });
        }

        function load() {
            var filters = currentFilters();
            setStatus('Loading…');
            if (window.history && history.replaceState) {
                history.replaceState(null, '', location.pathname + (Object.keys(filters).length ? '?' + $.param(filters) : ''));
            }
            $.getJSON(cfg.dataUrl, filters)
                .done(function (res) {
                    render(res, filters);
                    setStatus(res.data.length.toLocaleString() + ' rows');
                })
                .fail(function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Request failed (' + xhr.status + ').';
                    setStatus(msg, true);
                });
        }

        $form.on('submit', function (e) {
            e.preventDefault();
            load();
        });

        if (cfg.autoload) { load(); }
    }

    return {init: init};
}(jQuery));
