define('smart-suite:views/sr-project/gantt', ['views/main'], function (Dep) {

    var DAY_MS = 86400000;
    var LABEL_WIDTH = 240;

    var STATUS_COLORS = {
        Planning: '#6366f1',
        'In Progress': '#3b82f6',
        'On Hold': '#f59e0b',
        Completed: '#22c55e',
        Canceled: '#94a3b8',
        'Not Started': '#94a3b8',
        Blocked: '#ef4444',
        Pending: '#f59e0b'
    };

    function parseDate(value) {
        if (!value) {
            return null;
        }

        var match = String(value).match(/^(\d{4})-(\d{2})-(\d{2})/);

        if (!match) {
            return null;
        }

        return new Date(Date.UTC(Number(match[1]), Number(match[2]) - 1, Number(match[3])));
    }

    function addDays(date, days) {
        var result = new Date(date.getTime());
        result.setUTCDate(result.getUTCDate() + days);

        return result;
    }

    function diffDays(a, b) {
        return Math.round((b.getTime() - a.getTime()) / DAY_MS);
    }

    function formatDate(date) {
        if (!date) {
            return '';
        }

        var y = date.getUTCFullYear();
        var m = String(date.getUTCMonth() + 1).padStart(2, '0');
        var d = String(date.getUTCDate()).padStart(2, '0');

        return y + '-' + m + '-' + d;
    }

    function todayUtc() {
        var now = new Date();

        return new Date(Date.UTC(now.getFullYear(), now.getMonth(), now.getDate()));
    }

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

    function colorFor(status) {
        return STATUS_COLORS[status] || '#64748b';
    }

    return Dep.extend({

        template: 'smart-suite:sr-project/gantt',

        el: '#main',

        name: 'Gantt',

        scope: 'SrProject',

        views: {
            header: {
                el: '#main > .page-header',
                view: 'views/header'
            }
        },

        setup: function () {
            this.projectId = this.options.id || null;
            this.projects = [];
            this.tasks = [];
            this.milestones = [];
            this.loaded = false;
        },

        afterRender: function () {
            this.$body = this.$el.find('[data-role="body"]');
            this.$filter = this.$el.find('[data-role="project-filter"]');

            this.$el.find('[data-action="refresh"]').on('click', function () {
                this.loadData();
            }.bind(this));

            this.$filter.on('change', function () {
                var value = this.$filter.val();
                this.projectId = value || null;
                this.renderGantt();
            }.bind(this));

            this.loadData();
        },

        getHeader: function () {
            return this.buildHeaderHtml([
                '<a href="#SrProject">' + this.getLanguage().translate('SrProject', 'scopeNamesPlural') + '</a>',
                this.getLanguage().translate('Gantt', 'labels', 'SrProject')
            ]);
        },

        updatePageTitle: function () {
            this.setPageTitle(this.getLanguage().translate('Gantt', 'labels', 'SrProject'));
        },

        loadData: function () {
            this.renderMessage('Loading projects...');

            var projectRequest = this.fetchAll('SrProject', {
                orderBy: 'startDate',
                order: 'asc',
                select: 'name,status,startDate,endDate,progress,priority'
            }, 2000);

            var taskRequest = this.fetchAll('SrProjectTask', {
                orderBy: 'dueDate',
                order: 'asc',
                select: 'name,status,startDate,dueDate,progress,projectId,projectName,milestoneId,milestoneName'
            }, 4000);

            var milestoneRequest = this.fetchAll('SrMilestone', {
                orderBy: 'dueDate',
                order: 'asc',
                select: 'name,status,dueDate,projectId,projectName'
            }, 2000);

            Promise.all([projectRequest, taskRequest, milestoneRequest]).then(function (responses) {
                this.projects = responses[0];
                this.tasks = responses[1];
                this.milestones = responses[2];
                this.loaded = true;

                if (this.projectId && !this.projects.some(function (project) {
                    return project.id === this.projectId;
                }.bind(this))) {
                    this.projectId = null;
                }

                this.populateFilter();
                this.renderGantt();
            }.bind(this)).catch(function (error) {
                var message = 'Could not load project data. Please try again.';

                if (error && typeof error.getResponseHeader === 'function') {
                    var reason = error.getResponseHeader('X-Status-Reason');

                    if (reason) {
                        message = reason;
                    }
                }

                this.renderMessage(message);
            }.bind(this));
        },

        fetchAll: function (entityType, params, cap) {
            var pageSize = 200;
            var all = [];
            var self = this;

            function requestPage(offset) {
                var requestParams = {
                    maxSize: pageSize,
                    offset: offset
                };

                Object.keys(params).forEach(function (key) {
                    requestParams[key] = params[key];
                });

                return Espo.Ajax.getRequest(entityType, requestParams).then(function (response) {
                    var list = self.extractList(response);
                    all = all.concat(list);

                    var total = response && !Array.isArray(response) && typeof response.total === 'number'
                        ? response.total
                        : null;
                    var done = list.length < pageSize
                        || (total !== null && all.length >= total)
                        || all.length >= cap;

                    if (done) {
                        return all.slice(0, cap);
                    }

                    return requestPage(offset + list.length);
                });
            }

            return requestPage(0);
        },

        extractList: function (response) {
            if (Array.isArray(response)) {
                return response;
            }

            if (response && Array.isArray(response.list)) {
                return response.list;
            }

            if (response && Array.isArray(response.collection)) {
                return response.collection;
            }

            return [];
        },

        populateFilter: function () {
            var select = this.$filter.get(0);

            if (!select) {
                return;
            }

            select.innerHTML = '';
            var all = document.createElement('option');
            all.value = '';
            all.textContent = 'All projects';
            select.appendChild(all);

            var self = this;

            this.projects.forEach(function (project) {
                var option = document.createElement('option');
                option.value = project.id;
                option.textContent = project.name || project.id;

                if (self.projectId === project.id) {
                    option.selected = true;
                }

                select.appendChild(option);
            });
        },

        renderMessage: function (text) {
            if (!this.$body) {
                return;
            }

            this.$body.empty();
            var message = el('div', 'ss-empty');
            message.textContent = text;
            this.$body.append(message);
        },

        renderGantt: function () {
            if (!this.$body) {
                return;
            }

            this.$body.empty();

            var projects = this.projects.filter(function (project) {
                return !this.projectId || project.id === this.projectId;
            }.bind(this));

            if (!projects.length) {
                this.renderMessage('No projects found. Create a project to see it on the Gantt chart.');
                return;
            }

            var projectIds = {};
            projects.forEach(function (project) {
                projectIds[project.id] = true;
            });

            var tasks = this.tasks.filter(function (task) {
                return task.projectId && projectIds[task.projectId];
            });

            var milestones = this.milestones.filter(function (milestone) {
                return milestone.projectId && projectIds[milestone.projectId];
            });

            var rows = [];
            var minDate = null;
            var maxDate = null;

            function extendRange(date) {
                if (!date) {
                    return;
                }

                if (!minDate || date < minDate) {
                    minDate = date;
                }

                if (!maxDate || date > maxDate) {
                    maxDate = date;
                }
            }

            projects.forEach(function (project) {
                var projectStart = parseDate(project.startDate);
                var projectEnd = parseDate(project.endDate) || projectStart;

                if (projectStart && projectEnd && projectEnd < projectStart) {
                    var temp = projectStart;
                    projectStart = projectEnd;
                    projectEnd = temp;
                }

                if (projectStart && projectEnd) {
                    extendRange(projectStart);
                    extendRange(projectEnd);
                }
            });

            tasks.forEach(function (task) {
                var start = parseDate(task.startDate) || parseDate(task.dueDate);
                var end = parseDate(task.dueDate) || parseDate(task.startDate);

                if (start && end) {
                    if (end < start) {
                        var temp = start;
                        start = end;
                        end = temp;
                    }

                    extendRange(start);
                    extendRange(end);
                }
            });

            milestones.forEach(function (milestone) {
                extendRange(parseDate(milestone.dueDate));
            });

            if (!minDate || !maxDate) {
                this.renderMessage('Projects have no start/due dates yet. Set dates on projects or tasks to see them on the Gantt chart.');
                return;
            }

            var rangeStart = addDays(minDate, -2);
            var rangeEnd = addDays(maxDate, 2);
            var totalDays = diffDays(rangeStart, rangeEnd) + 1;

            if (totalDays > 1100) {
                rangeEnd = addDays(rangeStart, 1099);
                totalDays = 1100;
            }

            var dayWidth = 34;

            if (totalDays > 90) {
                dayWidth = 22;
            }

            if (totalDays > 240) {
                dayWidth = 14;
            }

            if (totalDays > 500) {
                dayWidth = 9;
            }

            var self = this;
            var scroll = el('div', 'ss-gantt-scroll');
            var inner = el('div', 'ss-gantt-inner');
            inner.style.width = (LABEL_WIDTH + totalDays * dayWidth) + 'px';

            function makeRow(labelText, opts) {
                opts = opts || {};
                var row = el('div', 'ss-gantt-row' + (opts.header ? ' ss-gantt-header-row' : ''));
                var label = el('div', 'ss-gantt-label' + (opts.indent ? ' ss-gantt-indent' : ''));
                label.style.width = LABEL_WIDTH + 'px';

                if (opts.color) {
                    var dot = el('span', 'ss-gantt-dot');
                    dot.style.background = opts.color;
                    label.appendChild(dot);
                }

                var text = el('span', 'ss-gantt-label-text');
                text.textContent = labelText;
                label.appendChild(text);

                if (opts.title) {
                    label.title = opts.title;
                }

                if (opts.onClick) {
                    label.style.cursor = 'pointer';
                    label.addEventListener('click', opts.onClick);
                }

                var track = el('div', 'ss-gantt-track');
                track.style.width = (totalDays * dayWidth) + 'px';

                if (!opts.header) {
                    track.style.backgroundSize = dayWidth + 'px 100%';
                }

                row.appendChild(label);
                row.appendChild(track);

                return { row: row, track: track, label: label };
            }

            // Header row: months.
            var monthRow = makeRow('', {header: true});
            monthRow.track.style.position = 'relative';
            monthRow.track.style.height = '22px';
            var monthGroups = [];
            var cursor = new Date(rangeStart.getTime());

            for (var i = 0; i < totalDays; i++) {
                var key = cursor.getUTCFullYear() + '-' + cursor.getUTCMonth();

                if (!monthGroups.length || monthGroups[monthGroups.length - 1].key !== key) {
                    monthGroups.push({
                        key: key,
                        label: cursor.toLocaleString('en-US', {month: 'short', year: 'numeric', timeZone: 'UTC'}),
                        days: 0
                    });
                }

                monthGroups[monthGroups.length - 1].days++;
                cursor = addDays(cursor, 1);
            }

            monthGroups.forEach(function (group) {
                var cell = el('div', 'ss-gantt-month');
                cell.style.width = (group.days * dayWidth) + 'px';
                cell.textContent = dayWidth >= 14 || group.days > 4 ? group.label : '';
                cell.title = group.label;
                monthRow.track.appendChild(cell);
            });

            inner.appendChild(monthRow.row);

            // Header row: days.
            var dayRow = makeRow('', {header: true});
            dayRow.track.style.position = 'relative';

            for (var d = 0; d < totalDays; d++) {
                var date = addDays(rangeStart, d);
                var dayCell = el('div', 'ss-gantt-day' + (date.getUTCDay() === 0 || date.getUTCDay() === 6 ? ' ss-gantt-weekend' : ''));
                dayCell.style.width = dayWidth + 'px';
                dayCell.textContent = totalDays <= 400 || dayWidth >= 22 ? String(date.getUTCDate()) : '';
                dayRow.track.appendChild(dayCell);
            }

            inner.appendChild(dayRow.row);

            var today = todayUtc();
            var todayOffset = diffDays(rangeStart, today);

            function addTodayMarker(track) {
                if (todayOffset < 0 || todayOffset >= totalDays) {
                    return;
                }

                var marker = el('div', 'ss-gantt-today');
                marker.style.left = (todayOffset * dayWidth + Math.floor(dayWidth / 2)) + 'px';
                marker.title = 'Today: ' + formatDate(today);
                track.appendChild(marker);
            }

            function addBar(track, start, end, color, label, tooltip, onClick, options) {
                options = options || {};
                var left = diffDays(rangeStart, start) * dayWidth;
                var span = Math.max(1, diffDays(start, end) + 1);
                var bar = el('div', 'ss-gantt-bar' + (options.thin ? ' ss-gantt-bar-thin' : ''));
                bar.style.left = left + 'px';
                bar.style.width = Math.max(dayWidth - 2, span * dayWidth - 2) + 'px';
                bar.style.background = color;
                bar.title = tooltip;

                if (options.progress) {
                    var progress = Math.max(0, Math.min(100, Number(options.progress) || 0));
                    var fill = el('div', 'ss-gantt-progress');
                    fill.style.width = progress + '%';
                    bar.appendChild(fill);
                }

                if (label && span * dayWidth > 46) {
                    var caption = el('span', 'ss-gantt-bar-label');
                    caption.textContent = label;
                    bar.appendChild(caption);
                }

                if (onClick) {
                    bar.style.cursor = 'pointer';
                    bar.addEventListener('click', onClick);
                }

                track.appendChild(bar);
            }

            function addMilestone(track, date, color, name, onClick) {
                var left = diffDays(rangeStart, date) * dayWidth + Math.floor(dayWidth / 2) - 7;
                var diamond = el('div', 'ss-gantt-milestone');
                diamond.style.left = left + 'px';
                diamond.style.background = color;
                diamond.title = name + ' — ' + formatDate(date);

                if (onClick) {
                    diamond.style.cursor = 'pointer';
                    diamond.addEventListener('click', onClick);
                }

                track.appendChild(diamond);
            }

            var sortedProjects = projects.slice().sort(function (a, b) {
                var aStart = parseDate(a.startDate);
                var bStart = parseDate(b.startDate);

                if (aStart && bStart) {
                    return aStart - bStart;
                }

                if (aStart) {
                    return -1;
                }

                if (bStart) {
                    return 1;
                }

                return String(a.name || '').localeCompare(String(b.name || ''));
            });

            sortedProjects.forEach(function (project) {
                var projectTasks = tasks.filter(function (task) {
                    return task.projectId === project.id;
                });

                var projectMilestones = milestones.filter(function (milestone) {
                    return milestone.projectId === project.id;
                });

                var projectStart = parseDate(project.startDate);
                var projectEnd = parseDate(project.endDate) || projectStart;

                if (projectStart && projectEnd && projectEnd < projectStart) {
                    var temp = projectStart;
                    projectStart = projectEnd;
                    projectEnd = temp;
                }

                var hasChildren = projectTasks.length || projectMilestones.length;

                if (!projectStart && !hasChildren) {
                    return;
                }

                var projectRow = makeRow(project.name || project.id, {
                    color: colorFor(project.status),
                    title: (project.status || '') + (projectStart ? ' · ' + formatDate(projectStart) + ' → ' + formatDate(projectEnd) : ''),
                    onClick: function () {
                        window.location.hash = '#SrProject/view/' + project.id;
                    }
                });

                if (projectStart && projectEnd) {
                    addBar(
                        projectRow.track,
                        projectStart,
                        projectEnd,
                        colorFor(project.status),
                        project.name || '',
                        (project.name || '') + '\n' + (project.status || '') + '\n' + formatDate(projectStart) + ' → ' + formatDate(projectEnd) + (project.progress !== undefined && project.progress !== null ? '\nProgress: ' + project.progress + '%' : ''),
                        function () {
                            window.location.hash = '#SrProject/view/' + project.id;
                        },
                        {progress: project.progress}
                    );
                }

                addTodayMarker(projectRow.track);
                inner.appendChild(projectRow.row);

                projectMilestones.forEach(function (milestone) {
                    var due = parseDate(milestone.dueDate);

                    if (!due) {
                        return;
                    }

                    var row = makeRow(milestone.name || 'Milestone', {
                        indent: true,
                        color: '#eab308',
                        title: 'Milestone · ' + (milestone.status || '') + ' · ' + formatDate(due),
                        onClick: function () {
                            window.location.hash = '#SrMilestone/view/' + milestone.id;
                        }
                    });
                    addMilestone(row.track, due, '#eab308', milestone.name || 'Milestone', function () {
                        window.location.hash = '#SrMilestone/view/' + milestone.id;
                    });
                    addTodayMarker(row.track);
                    inner.appendChild(row.row);
                });

                projectTasks.forEach(function (task) {
                    var start = parseDate(task.startDate) || parseDate(task.dueDate);
                    var end = parseDate(task.dueDate) || parseDate(task.startDate);

                    if (!start || !end) {
                        return;
                    }

                    if (end < start) {
                        var temp = start;
                        start = end;
                        end = temp;
                    }

                    var row = makeRow(task.name || 'Task', {
                        indent: true,
                        color: colorFor(task.status),
                        title: 'Task · ' + (task.status || '') + ' · ' + formatDate(start) + ' → ' + formatDate(end),
                        onClick: function () {
                            window.location.hash = '#SrProjectTask/view/' + task.id;
                        }
                    });
                    addBar(
                        row.track,
                        start,
                        end,
                        colorFor(task.status),
                        task.name || '',
                        (task.name || '') + '\n' + (task.status || '') + '\n' + formatDate(start) + ' → ' + formatDate(end) + (task.progress !== undefined && task.progress !== null ? '\nProgress: ' + task.progress + '%' : ''),
                        function () {
                            window.location.hash = '#SrProjectTask/view/' + task.id;
                        },
                        {progress: task.progress, thin: true}
                    );
                    addTodayMarker(row.track);
                    inner.appendChild(row.row);
                });
            });

            scroll.appendChild(inner);
            this.$body.append(scroll);

            // Scroll to today (or to the start) after attaching to DOM.
            var trackWidth = totalDays * dayWidth;
            var focusOffset = todayOffset >= 0 && todayOffset < totalDays ? todayOffset * dayWidth : 0;
            scroll.scrollLeft = Math.max(0, focusOffset - Math.floor(trackWidth / 3));
        },
    });
});
