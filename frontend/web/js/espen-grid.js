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
            $status.text(msg).toggleClass('text-danger', !!isError).toggleClass('text-body-secondary', !isError);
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

            // 0: expand/collapse control for columns Responsive has hidden
            // 1: row id -> "View" button
            // 2..n: API fields (positional, so odd column names are safe)
            var columns = [{
                data: null,
                defaultContent: '',
                title: '',
                className: 'dtr-control no-export',
                orderable: false,
                searchable: false,
                responsivePriority: 1
            }, {
                title: '',
                data: 0,
                orderable: false,
                searchable: false,
                className: 'no-export text-nowrap',
                responsivePriority: 1,
                render: function (id, type) {
                    if (type !== 'display') { return id; }
                    return $('<a>', {
                        href: viewHref(id, filters),
                        text: 'View',
                        'class': 'btn btn-sm btn-outline-primary'
                    })[0].outerHTML;
                }
            }];
            res.columns.forEach(function (name, i) {
                columns.push({
                    title: $('<div>').text(name).html(),
                    data: i + 1,
                    // lower number = kept visible longer; the first few columns identify the row
                    responsivePriority: i < 4 ? 2 + i : 100,
                    render: DataTable.render.text()
                });
            });

            var ex = {columns: ':not(.no-export)'};
            table = new DataTable(cfg.table, {
                data: res.data,
                columns: columns,
                deferRender: true,
                autoWidth: false,
                pageLength: 25,
                order: [],
                responsive: {details: {type: 'column', target: 0}},
                layout: {
                    topStart: {
                        buttons: [
                            {extend: 'copyHtml5', exportOptions: ex},
                            {extend: 'csvHtml5', exportOptions: ex, filename: exportName},
                            {extend: 'excelHtml5', exportOptions: ex, filename: exportName},
                            {extend: 'pdfHtml5', exportOptions: ex, filename: exportName, orientation: 'landscape', pageSize: 'A3'},
                            {extend: 'print', exportOptions: ex},
                            {extend: 'colvis', columns: ':not(.no-export)'},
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
