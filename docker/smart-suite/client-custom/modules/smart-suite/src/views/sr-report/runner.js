define('smart-suite:views/sr-report/runner', ['views/main'], function (Dep) {

    var COLORS = ['#0ea5e9', '#8b5cf6', '#f59e0b', '#10b981', '#ef4444', '#6366f1', '#14b8a6', '#ec4899', '#84cc16', '#f97316'];

    function el(tag, className, style) {
        var node = document.createElement(tag);

        if (className) {
            node.className = className;
        }

        if (style) {
            node.setAttribute('style', style);
        }

        return node;
    }

    function formatNumber(value) {
        var num = Number(value);

        if (!isFinite(num)) {
            return String(value === null || value === undefined ? '' : value);
        }

        return num.toLocaleString(undefined, {maximumFractionDigits: 2});
    }

    return Dep.extend({

        template: 'smart-suite:sr-report/runner',

        el: '#main',

        name: 'Runner',

        scope: 'SrReport',

        views: {
            header: {
                el: '#main > .page-header',
                view: 'views/header'
            }
        },

        setup: function () {
            this.reportId = this.options.id || null;
            this.reports = [];
            this.currentResult = null;
        },

        afterRender: function () {
            this.$select = this.$el.find('[data-role="report-select"]');
            this.$result = this.$el.find('[data-role="result"]');
            this.$open = this.$el.find('[data-role="open-report"]');

            this.$el.find('[data-action="run"]').on('click', function () {
                var id = this.$select.val();

                if (id) {
                    this.reportId = id;
                    this.runReport(id);
                }
            }.bind(this));

            this.$select.on('change', function () {
                var id = this.$select.val();

                if (id) {
                    this.reportId = id;
                    this.updateOpenLink(id);
                    this.runReport(id);
                }
            }.bind(this));

            this.loadReports();
        },

        getHeader: function () {
            return this.buildHeaderHtml([
                '<a href="#SrReport">' + this.getLanguage().translate('SrReport', 'scopeNamesPlural') + '</a>',
                this.getLanguage().translate('Report Runner', 'labels', 'SrReport')
            ]);
        },

        updatePageTitle: function () {
            this.setPageTitle(this.getLanguage().translate('Report Runner', 'labels', 'SrReport'));
        },

        updateOpenLink: function (id) {
            if (!this.$open || !this.$open.length) {
                return;
            }

            if (id) {
                this.$open.attr('href', '#SrReport/view/' + id).removeClass('hidden');
            } else {
                this.$open.addClass('hidden');
            }
        },

        loadReports: function () {
            this.showMessage('Loading reports...');

            Espo.Ajax.getRequest('SrReport', {
                maxSize: 200,
                orderBy: 'name',
                order: 'asc',
                select: 'name,reportType,chartType,isActive'
            }).then(function (response) {
                this.reports = Array.isArray(response) ? response : (response.list || response.collection || []);
                this.populateSelect();

                if (!this.reports.length) {
                    this.showEmptyWithLink();
                    return;
                }

                var ids = this.reports.map(function (report) {
                    return report.id;
                });

                if (!this.reportId || ids.indexOf(this.reportId) === -1) {
                    this.reportId = this.reports[0].id;
                }

                this.$select.val(this.reportId);
                this.updateOpenLink(this.reportId);
                this.runReport(this.reportId);
            }.bind(this)).catch(function () {
                this.showMessage('Could not load reports. Please try again.');
            }.bind(this));
        },

        populateSelect: function () {
            var select = this.$select.get(0);

            if (!select) {
                return;
            }

            select.innerHTML = '';

            this.reports.forEach(function (report) {
                var option = document.createElement('option');
                option.value = report.id;
                option.textContent = (report.name || report.id) + (report.reportType ? ' — ' + report.reportType : '');
                select.appendChild(option);
            });
        },

        showMessage: function (text) {
            if (!this.$result) {
                return;
            }

            this.$result.empty();
            var box = el('div', 'ss-empty');
            box.textContent = text;
            this.$result.append(box);
        },

        showEmptyWithLink: function () {
            this.$result.empty();
            var box = el('div', 'ss-empty');
            box.appendChild(document.createTextNode('No reports found. '));
            var link = el('a');
            link.href = '#SrReport/create';
            link.textContent = 'Create a report';
            box.appendChild(link);
            box.appendChild(document.createTextNode(' to get started.'));
            this.$result.append(box);
        },

        errorMessage: function (error, fallback) {
            var reason = null;

            if (error && typeof error.getResponseHeader === 'function') {
                reason = error.getResponseHeader('X-Status-Reason');
            }

            if (reason) {
                try {
                    var parsedReason = JSON.parse(reason);

                    if (parsedReason && typeof parsedReason === 'object' && parsedReason.reason) {
                        reason = parsedReason.reason;
                    } else if (typeof parsedReason === 'string') {
                        reason = parsedReason;
                    }
                } catch (e) {}

                if (typeof reason === 'string' && reason.trim()) {
                    return reason.trim();
                }
            }

            if (error && error.responseJSON && error.responseJSON.message) {
                return error.responseJSON.message;
            }

            if (error && error.responseText) {
                try {
                    var parsed = JSON.parse(error.responseText);

                    if (parsed && parsed.message) {
                        return parsed.message;
                    }
                } catch (e) {}
            }

            if (error && error.message) {
                return error.message;
            }

            return fallback || 'Request failed.';
        },

        runReport: function (id) {
            this.showMessage('Running report...');

            Espo.Ajax.getRequest('SmartSuite/report/' + encodeURIComponent(id) + '/run')
                .then(function (result) {
                    this.currentResult = result;
                    this.renderResult(result);
                }.bind(this))
                .catch(function (error) {
                    this.showMessage(this.errorMessage(error, 'Could not run report.'));
                }.bind(this));
        },

        renderResult: function (data) {
            this.$result.empty();

            var rows = Array.isArray(data.rows) ? data.rows : [];
            var columns = Array.isArray(data.columns) && data.columns.length
                ? data.columns
                : [{key: 'label', label: 'Label'}, {key: 'value', label: 'Count'}];

            var header = el('div', 'ss-report-result-header');
            var title = el('h4', 'ss-report-title');
            title.textContent = data.title || data.type || 'Report';
            header.appendChild(title);

            var meta = el('div', 'ss-report-meta');
            meta.textContent = (data.type || '') + ' · ' + (data.chartType || 'Bar') + ' · ' + rows.length + ' row(s)';
            header.appendChild(meta);
            this.$result.append(header);

            if (!rows.length) {
                var empty = el('div', 'ss-empty');
                empty.textContent = 'No data for this report.';
                this.$result.append(empty);
                return;
            }

            // Chart
            var chart = el('div', 'ss-report-chart');
            var maxValue = 0;

            rows.forEach(function (row) {
                var value = Math.abs(Number(row.value) || 0);

                if (value > maxValue) {
                    maxValue = value;
                }
            });

            if (maxValue <= 0) {
                maxValue = 1;
            }

            rows.forEach(function (row, index) {
                var rowEl = el('div', 'ss-chart-row');
                var labelEl = el('div', 'ss-chart-label');
                labelEl.textContent = row.label !== '' && row.label !== null && row.label !== undefined ? String(row.label) : '(none)';
                labelEl.title = labelEl.textContent;

                var track = el('div', 'ss-chart-track');
                var fill = el('div', 'ss-chart-fill');
                var value = Number(row.value) || 0;
                var width = Math.max(2, Math.round(Math.abs(value) / maxValue * 100));
                fill.style.width = width + '%';
                fill.style.background = COLORS[index % COLORS.length];
                track.appendChild(fill);

                var valueEl = el('div', 'ss-chart-value');
                valueEl.textContent = formatNumber(row.value);

                rowEl.appendChild(labelEl);
                rowEl.appendChild(track);
                rowEl.appendChild(valueEl);
                chart.appendChild(rowEl);
            });

            this.$result.append(chart);

            // Table
            var table = el('table', 'ss-report-table');
            var thead = document.createElement('thead');
            var headRow = document.createElement('tr');

            columns.forEach(function (column) {
                var th = document.createElement('th');
                th.textContent = column.label || column.key;
                headRow.appendChild(th);
            });

            thead.appendChild(headRow);
            table.appendChild(thead);

            var tbody = document.createElement('tbody');

            rows.forEach(function (row) {
                var tr = document.createElement('tr');

                columns.forEach(function (column) {
                    var td = document.createElement('td');
                    var value = row[column.key];

                    if (column.key === 'label') {
                        td.textContent = value !== null && value !== undefined ? String(value) : '';
                    } else {
                        td.className = 'ss-num';
                        td.textContent = formatNumber(value);
                    }

                    tr.appendChild(td);
                });

                tbody.appendChild(tr);
            });

            table.appendChild(tbody);
            this.$result.append(table);
        },
    });
});
