define('smart-suite:views/sr-quote/ai-tools', ['views/main'], function (Dep) {

    var ENTITY_OPTIONS = [
        ['SrQuote', 'Quote'],
        ['SrSalesOrder', 'Sales Order'],
        ['SrInvoice', 'Invoice'],
        ['SrPurchaseOrder', 'Purchase Order'],
        ['SrProject', 'Project'],
        ['SrProjectTask', 'Project Task'],
        ['SrMilestone', 'Milestone'],
        ['SrBooking', 'Booking'],
        ['RealEstateProperty', 'Property'],
        ['Opportunity', 'Opportunity'],
        ['Account', 'Account'],
        ['Contact', 'Contact'],
        ['Lead', 'Lead']
    ];

    return Dep.extend({

        template: 'smart-suite:sr-quote/ai-tools',

        el: '#main',

        name: 'AiTools',

        scope: 'SrQuote',

        views: {
            header: {
                el: '#main > .page-header',
                view: 'views/header'
            }
        },

        setup: function () {
            this.defaultType = this.options.entityType || 'SrQuote';
            this.defaultId = this.options.entityId || this.options.id || '';
        },

        afterRender: function () {
            this.populateEntitySelects();
            this.applyPrefill();
            this.bindEvents();
            this.loadServers();
            this.loadBookingPages();
        },

        getHeader: function () {
            return this.buildHeaderHtml([
                '<a href="#SrQuote">' + this.getLanguage().translate('SrQuote', 'scopeNamesPlural') + '</a>',
                this.getLanguage().translate('AI Tools', 'labels', 'SrQuote')
            ]);
        },

        updatePageTitle: function () {
            this.setPageTitle(this.getLanguage().translate('AI Tools', 'labels', 'SrQuote'));
        },

        populateEntitySelects: function () {
            var self = this;

            this.$el.find('select[data-entity-select]').each(function () {
                var select = this;

                ENTITY_OPTIONS.forEach(function (entry) {
                    var option = document.createElement('option');
                    option.value = entry[0];
                    option.textContent = entry[1];
                    select.appendChild(option);
                });

                var allowed = ENTITY_OPTIONS.map(function (entry) {
                    return entry[0];
                });

                select.value = allowed.indexOf(self.defaultType) !== -1 ? self.defaultType : 'SrQuote';
            });
        },

        applyPrefill: function () {
            var id = this.defaultId || '';
            var salesTypes = ['SrQuote', 'SrSalesOrder', 'SrPurchaseOrder'];

            this.$el.find('[data-role="summary-id"], [data-role="email-id"], [data-role="sales-id"]').val(id);

            if (salesTypes.indexOf(this.defaultType) !== -1) {
                this.$el.find('[data-role="sales-entity"]').val(this.defaultType);
            }

            this.updateRecordLink();
            this.updateSalesButtons();
        },

        bindEvents: function () {
            var self = this;

            this.$el.on('click', '.ss-tab', function () {
                var tab = $(this).data('tab');
                self.$el.find('.ss-tab').removeClass('active');
                $(this).addClass('active');
                self.$el.find('.ss-panel').removeClass('active');
                self.$el.find('.ss-panel[data-panel="' + tab + '"]').addClass('active');
            });

            this.$el.on('click', '[data-action="summary-run"]', function () {
                self.runSummary();
            });

            this.$el.on('click', '[data-action="paste-run"]', function () {
                self.runPaste();
            });

            this.$el.on('click', '[data-action="email-run"]', function () {
                self.runEmail();
            });

            this.$el.on('click', '[data-action="formula-run"]', function () {
                self.runFormula();
            });

            this.$el.on('click', '[data-action="sales-convert-quote"]', function () {
                self.runSalesAction('quote', $(this));
            });

            this.$el.on('click', '[data-action="sales-convert-order"]', function () {
                self.runSalesAction('order', $(this));
            });

            this.$el.on('click', '[data-action="sales-receive-po"]', function () {
                self.runSalesAction('po', $(this));
            });

            this.$el.on('click', '[data-action="copy-summary"]', function () {
                self.copyText(self.$el.find('[data-role="summary-result"]').text());
            });

            this.$el.on('click', '[data-action="copy-paste-raw"]', function () {
                var raw = self.$el.find('[data-role="paste-raw"]').text();

                if (!raw) {
                    raw = self.lastPasteFields ? JSON.stringify(self.lastPasteFields, null, 2) : '';
                }

                self.copyText(raw);
            });

            this.$el.on('click', '[data-action="copy-email-subject"]', function () {
                self.copyText(self.$el.find('[data-role="email-subject"]').val() || '');
            });

            this.$el.on('click', '[data-action="copy-email-body"]', function () {
                self.copyText(self.$el.find('[data-role="email-body"]').val() || '');
            });

            this.$el.on('click', '[data-action="copy-formula"]', function () {
                self.copyText(self.$el.find('[data-role="formula-result"]').text());
            });

            this.$el.on('change', '[data-role="sales-entity"]', function () {
                self.updateSalesButtons();
            });

            this.$el.on('input change', '[data-role="summary-entity"], [data-role="summary-id"]', function () {
                self.updateRecordLink();
            });

            this.$el.on('input', '[data-role="email-subject"], [data-role="email-body"], [data-role="email-recipient-email"]', function () {
                self.updateMailtoLink();
            });

            this.$el.on('change', '[data-role="asterisk-server"]', function () {
                self.updateAsteriskOpen();
            });

            this.$el.on('change', '[data-role="booking-page"]', function () {
                self.updateBookingUrl();
            });

            this.$el.on('click', '[data-action="asterisk-refresh"]', function () {
                self.loadServers();
            });

            this.$el.on('click', '[data-action="asterisk-test"]', function () {
                self.runAsteriskTest($(this));
            });

            this.$el.on('click', '[data-action="asterisk-call"]', function () {
                self.runAsteriskCall($(this));
            });

            this.$el.on('click', '[data-action="booking-refresh"]', function () {
                self.loadBookingPages();
            });

            this.$el.on('click', '[data-action="booking-open"]', function () {
                var url = self.$el.find('[data-role="booking-url"]').val();

                if (!url) {
                    self.showError('booking-error', 'Select an active booking page first.');
                    return;
                }

                window.open(url, '_blank');
            });

            this.$el.on('click', '[data-action="booking-copy"]', function () {
                var url = self.$el.find('[data-role="booking-url"]').val();
                self.copyText(url || '');
            });
        },

        loadServers: function () {
            this.hideError('asterisk-error');

            Espo.Ajax.getRequest('SrAsteriskServer', {
                maxSize: 50,
                orderBy: 'name',
                order: 'asc',
                select: 'name,host,port,status'
            }).then(function (response) {
                var list = Array.isArray(response) ? response : (response.list || response.collection || []);
                var select = this.$el.find('[data-role="asterisk-server"]').get(0);

                if (!select) {
                    return;
                }

                var current = select.value;
                select.innerHTML = '';

                if (!list.length) {
                    var emptyOption = document.createElement('option');
                    emptyOption.value = '';
                    emptyOption.textContent = 'No Asterisk servers configured';
                    select.appendChild(emptyOption);
                }

                list.forEach(function (server) {
                    var option = document.createElement('option');
                    option.value = server.id;
                    option.textContent = (server.name || server.id) + ' (' + (server.host || '') + ':' + (server.port || 5038) + ') — ' + (server.status || 'Unknown');
                    select.appendChild(option);
                });

                if (current && list.some(function (s) { return s.id === current; })) {
                    select.value = current;
                }

                this.updateAsteriskOpen();
            }.bind(this)).catch(function (error) {
                this.showError('asterisk-error', this.errorMessage(error, 'Could not load Asterisk servers.'));
            }.bind(this));
        },

        updateAsteriskOpen: function () {
            var id = this.$el.find('[data-role="asterisk-server"]').val();
            var $link = this.$el.find('[data-role="asterisk-open"]');

            if (id) {
                $link.attr('href', '#SrAsteriskServer/view/' + encodeURIComponent(id)).removeClass('hidden');
            } else {
                $link.addClass('hidden');
            }
        },

        runAsteriskTest: function ($btn) {
            var id = this.$el.find('[data-role="asterisk-server"]').val();

            this.hideError('asterisk-error');

            if (!id) {
                this.showError('asterisk-error', 'Select an Asterisk server first.');
                return;
            }

            this.setBusy($btn, true, 'Testing...');

            Espo.Ajax.postRequest('SmartSuite/asterisk/test', {id: id}).then(function (result) {
                this.setBusy($btn, false);
                this.$el.find('[data-role="asterisk-output"]').show();
                this.$el.find('[data-role="asterisk-result"]').text((result.success ? '✓ ' : '✗ ') + (result.message || ''));
                this.loadServers();
            }.bind(this)).catch(function (error) {
                this.setBusy($btn, false);
                this.showError('asterisk-error', this.errorMessage(error, 'Connection test failed.'));
            }.bind(this));
        },

        runAsteriskCall: function ($btn) {
            var id = this.$el.find('[data-role="asterisk-server"]').val();
            var extension = String(this.$el.find('[data-role="asterisk-extension"]').val() || '').trim();

            this.hideError('asterisk-error');

            if (!id) {
                this.showError('asterisk-error', 'Select an Asterisk server first.');
                return;
            }

            if (!extension) {
                this.showError('asterisk-error', 'Enter an extension or channel to call.');
                return;
            }

            this.setBusy($btn, true, 'Calling...');

            Espo.Ajax.postRequest('SmartSuite/asterisk/call', {id: id, extension: extension}).then(function (result) {
                this.setBusy($btn, false);
                this.$el.find('[data-role="asterisk-output"]').show();
                this.$el.find('[data-role="asterisk-result"]').text((result.success ? '✓ ' : '✗ ') + (result.message || ''));
                this.loadServers();
            }.bind(this)).catch(function (error) {
                this.setBusy($btn, false);
                this.showError('asterisk-error', this.errorMessage(error, 'Call failed.'));
            }.bind(this));
        },

        loadBookingPages: function () {
            this.hideError('booking-error');

            Espo.Ajax.getRequest('SrBookingPage', {
                maxSize: 100,
                orderBy: 'name',
                order: 'asc',
                select: 'name,slug,status'
            }).then(function (response) {
                var list = Array.isArray(response) ? response : (response.list || response.collection || []);
                var select = this.$el.find('[data-role="booking-page"]').get(0);

                if (!select) {
                    return;
                }

                var current = select.value;
                select.innerHTML = '';

                if (!list.length) {
                    var emptyOption = document.createElement('option');
                    emptyOption.value = '';
                    emptyOption.textContent = 'No booking pages configured';
                    select.appendChild(emptyOption);
                }

                list.forEach(function (page) {
                    var option = document.createElement('option');
                    option.value = page.slug || '';
                    option.textContent = (page.name || page.slug || page.id) + ' (/' + (page.slug || '') + ')' + (page.status === 'Inactive' ? ' — Inactive' : '');
                    option.disabled = !page.slug;
                    select.appendChild(option);
                });

                if (current && list.some(function (p) { return p.slug === current; })) {
                    select.value = current;
                }

                this.updateBookingUrl();
            }.bind(this)).catch(function (error) {
                this.showError('booking-error', this.errorMessage(error, 'Could not load booking pages.'));
            }.bind(this));
        },

        updateBookingUrl: function () {
            var slug = this.$el.find('[data-role="booking-page"]').val();
            var $output = this.$el.find('[data-role="booking-output"]');

            if (!slug) {
                $output.hide();
                this.$el.find('[data-role="booking-url"]').val('');
                return;
            }

            var url = window.location.origin + '/api/v1/SmartSuite/booking/public/' + encodeURIComponent(slug);
            this.$el.find('[data-role="booking-url"]').val(url);
            $output.show();
        },

        updateRecordLink: function () {
            var entityType = this.$el.find('[data-role="summary-entity"]').val();
            var id = String(this.$el.find('[data-role="summary-id"]').val() || '').trim();
            var $link = this.$el.find('[data-role="summary-open"]');

            if (entityType && id) {
                $link.attr('href', '#' + entityType + '/view/' + encodeURIComponent(id)).removeClass('hidden');
            } else {
                $link.addClass('hidden');
            }
        },

        updateSalesButtons: function () {
            var type = this.$el.find('[data-role="sales-entity"]').val();

            this.$el.find('[data-sales-action="quote"]').toggleClass('hidden', type !== 'SrQuote');
            this.$el.find('[data-sales-action="order"]').toggleClass('hidden', type !== 'SrSalesOrder');
            this.$el.find('[data-sales-action="po"]').toggleClass('hidden', type !== 'SrPurchaseOrder');
            this.$el.find('[data-role="sales-stock-wrap"]').toggleClass('hidden', type !== 'SrSalesOrder');
        },

        updateMailtoLink: function () {
            var email = String(this.$el.find('[data-role="email-recipient-email"]').val() || '').trim();
            var subject = String(this.$el.find('[data-role="email-subject"]').val() || '');
            var body = String(this.$el.find('[data-role="email-body"]').val() || '');
            var href = 'mailto:' + (email.indexOf('@') !== -1 ? email : '') + '?subject=' + encodeURIComponent(subject) + '&body=' + encodeURIComponent(body);
            this.$el.find('[data-role="email-mailto"]').attr('href', href);
        },

        showError: function (role, message) {
            var $el = this.$el.find('[data-role="' + role + '"]');
            $el.text(message).show();
        },

        hideError: function (role) {
            var $el = this.$el.find('[data-role="' + role + '"]');
            $el.text('').hide();
        },

        setBusy: function ($btn, busy, text) {
            if (busy) {
                if ($btn.data('ss-orig-html') === undefined) {
                    $btn.data('ss-orig-html', $btn.html());
                }

                $btn.prop('disabled', true).html('<span class="fas fa-spinner fa-spin"></span> ' + (text || 'Working...'));
            } else {
                var original = $btn.data('ss-orig-html');

                if (original !== undefined) {
                    $btn.html(original);
                }

                $btn.prop('disabled', false);
            }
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

        notifySuccess: function (message) {
            if (window.Espo && Espo.Ui && typeof Espo.Ui.success === 'function') {
                Espo.Ui.success(message);
            }
        },

        copyText: function (text) {
            if (!text) {
                return;
            }

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(function () {
                    this.notifySuccess('Copied to clipboard.');
                }.bind(this)).catch(function () {
                    this.fallbackCopy(text);
                }.bind(this));
            } else {
                this.fallbackCopy(text);
            }
        },

        fallbackCopy: function (text) {
            var area = document.createElement('textarea');
            area.value = text;
            area.style.position = 'fixed';
            area.style.opacity = '0';
            document.body.appendChild(area);
            area.select();

            try {
                document.execCommand('copy');
                this.notifySuccess('Copied to clipboard.');
            } catch (e) {}

            document.body.removeChild(area);
        },

        runSummary: function () {
            var $btn = this.$el.find('[data-action="summary-run"]');
            var entityType = this.$el.find('[data-role="summary-entity"]').val();
            var entityId = String(this.$el.find('[data-role="summary-id"]').val() || '').trim();
            var text = String(this.$el.find('[data-role="summary-text"]').val() || '').trim();

            this.hideError('summary-error');

            if (!text && (!entityType || !entityId)) {
                this.showError('summary-error', 'Enter a record ID or paste some text to summarize.');
                return;
            }

            this.setBusy($btn, true, 'Summarizing...');

            Espo.Ajax.postRequest('SmartSuite/ai/summary', {
                entityType: entityType || '',
                entityId: entityId || '',
                text: text || ''
            }).then(function (result) {
                this.setBusy($btn, false);
                this.$el.find('[data-role="summary-output"]').show();
                this.$el.find('[data-role="summary-result"]').text(result.summary || '');
                this.updateRecordLink();
            }.bind(this)).catch(function (error) {
                this.setBusy($btn, false);
                this.showError('summary-error', this.errorMessage(error, 'Summary failed.'));
            }.bind(this));
        },

        runPaste: function () {
            var $btn = this.$el.find('[data-action="paste-run"]');
            var text = String(this.$el.find('[data-role="paste-text"]').val() || '').trim();
            var targetType = this.$el.find('[data-role="paste-target"]').val() || '';

            this.hideError('paste-error');

            if (!text) {
                this.showError('paste-error', 'Paste some text to extract fields.');
                return;
            }

            this.setBusy($btn, true, 'Extracting...');

            Espo.Ajax.postRequest('SmartSuite/ai/paste', {
                text: text,
                targetType: targetType
            }).then(function (result) {
                this.setBusy($btn, false);
                this.lastPasteFields = result.fields || null;
                this.$el.find('[data-role="paste-output"]').show();
                this.renderPasteFields(result.fields);
                this.$el.find('[data-role="paste-raw"]').text(result.raw || JSON.stringify(result.fields || {}, null, 2));
            }.bind(this)).catch(function (error) {
                this.setBusy($btn, false);
                this.showError('paste-error', this.errorMessage(error, 'Field extraction failed.'));
            }.bind(this));
        },

        renderPasteFields: function (fields) {
            var $container = this.$el.find('[data-role="paste-fields"]');
            $container.empty();

            if (!fields || typeof fields !== 'object' || Array.isArray(fields) || !Object.keys(fields).length) {
                var empty = document.createElement('div');
                empty.className = 'ss-hint';
                empty.textContent = 'No structured fields found. See the raw response below.';
                $container.append(empty);
                return;
            }

            var table = document.createElement('table');
            table.className = 'ss-fields-table';
            var thead = document.createElement('thead');
            var headRow = document.createElement('tr');
            var thKey = document.createElement('th');
            thKey.textContent = 'Field';
            var thValue = document.createElement('th');
            thValue.textContent = 'Value';
            headRow.appendChild(thKey);
            headRow.appendChild(thValue);
            thead.appendChild(headRow);
            table.appendChild(thead);
            var tbody = document.createElement('tbody');

            Object.keys(fields).forEach(function (key) {
                var value = fields[key];
                var tr = document.createElement('tr');
                var tdKey = document.createElement('td');
                tdKey.textContent = key;
                var tdValue = document.createElement('td');

                if (value !== null && typeof value === 'object') {
                    tdValue.textContent = JSON.stringify(value);
                } else {
                    tdValue.textContent = value === null || value === undefined ? '' : String(value);
                }

                tr.appendChild(tdKey);
                tr.appendChild(tdValue);
                tbody.appendChild(tr);
            });

            table.appendChild(tbody);
            $container.append(table);
        },

        runEmail: function () {
            var $btn = this.$el.find('[data-action="email-run"]');
            var entityType = this.$el.find('[data-role="email-entity"]').val();
            var entityId = String(this.$el.find('[data-role="email-id"]').val() || '').trim();
            var context = String(this.$el.find('[data-role="email-context"]').val() || '').trim();
            var recipientName = String(this.$el.find('[data-role="email-recipient-name"]').val() || '').trim();
            var senderName = String(this.$el.find('[data-role="email-sender-name"]').val() || '').trim();
            var tone = this.$el.find('[data-role="email-tone"]').val() || 'Professional';
            var purpose = String(this.$el.find('[data-role="email-purpose"]').val() || '').trim() || 'Follow up';

            this.hideError('email-error');

            if (!context && (!entityType || !entityId)) {
                this.showError('email-error', 'Enter a record ID or provide context for the email.');
                return;
            }

            this.setBusy($btn, true, 'Drafting...');

            Espo.Ajax.postRequest('SmartSuite/ai/email', {
                entityType: entityType || '',
                entityId: entityId || '',
                context: context,
                recipientName: recipientName,
                senderName: senderName,
                tone: tone,
                purpose: purpose
            }).then(function (result) {
                this.setBusy($btn, false);
                this.$el.find('[data-role="email-output"]').show();
                this.$el.find('[data-role="email-subject"]').val(result.subject || '');
                this.$el.find('[data-role="email-body"]').val(result.body || '');
                this.updateMailtoLink();
            }.bind(this)).catch(function (error) {
                this.setBusy($btn, false);
                this.showError('email-error', this.errorMessage(error, 'Email drafting failed.'));
            }.bind(this));
        },

        runFormula: function () {
            var $btn = this.$el.find('[data-action="formula-run"]');
            var entityType = this.$el.find('[data-role="formula-entity"]').val();
            var prompt = String(this.$el.find('[data-role="formula-prompt"]').val() || '').trim();

            this.hideError('formula-error');

            if (!prompt) {
                this.showError('formula-error', 'Describe the formula you need.');
                return;
            }

            this.setBusy($btn, true, 'Generating...');

            Espo.Ajax.postRequest('SmartSuite/ai/formula', {
                entityType: entityType || '',
                prompt: prompt
            }).then(function (result) {
                this.setBusy($btn, false);
                this.$el.find('[data-role="formula-output"]').show();
                this.$el.find('[data-role="formula-result"]').text(result.formula || '');
            }.bind(this)).catch(function (error) {
                this.setBusy($btn, false);
                this.showError('formula-error', this.errorMessage(error, 'Formula generation failed.'));
            }.bind(this));
        },

        runSalesAction: function (kind, $btn) {
            var entityType = this.$el.find('[data-role="sales-entity"]').val();
            var id = String(this.$el.find('[data-role="sales-id"]').val() || '').trim();
            var expected = kind === 'quote' ? 'SrQuote' : (kind === 'order' ? 'SrSalesOrder' : 'SrPurchaseOrder');

            this.hideError('sales-error');

            if (!id) {
                this.showError('sales-error', 'Paste the record ID first.');
                return;
            }

            if (entityType !== expected) {
                this.showError('sales-error', 'The selected record type does not match this action.');
                return;
            }

            var url;
            var payload = {};

            if (kind === 'quote') {
                url = 'SmartSuite/quote/' + encodeURIComponent(id) + '/convert';
            } else if (kind === 'order') {
                url = 'SmartSuite/salesOrder/' + encodeURIComponent(id) + '/invoice';
                payload.createStockMovements = this.$el.find('[data-role="sales-stock"]').is(':checked');
            } else {
                url = 'SmartSuite/purchaseOrder/' + encodeURIComponent(id) + '/receive';
            }

            this.setBusy($btn, true, 'Processing...');

            Espo.Ajax.postRequest(url, payload).then(function (result) {
                this.setBusy($btn, false);

                var $output = this.$el.find('[data-role="sales-output"]');
                var $result = this.$el.find('[data-role="sales-result"]');
                $result.empty();
                $output.show();

                if (kind === 'po') {
                    var text = document.createElement('div');
                    text.textContent = result.message || 'Purchase order received.';
                    $result.append(text);
                    this.notifySuccess('Purchase order received.');
                } else {
                    var createdType = result.entityType || (kind === 'quote' ? 'SrSalesOrder' : 'SrInvoice');
                    var label = createdType === 'SrInvoice' ? 'Invoice' : 'Sales order';
                    var line = document.createElement('div');
                    line.textContent = label + ' ' + (result.name || result.id) + ' created successfully.';
                    $result.append(line);
                    var link = document.createElement('a');
                    link.href = '#' + createdType + '/view/' + encodeURIComponent(result.id);
                    link.textContent = 'Open ' + label;
                    link.className = 'ss-success-link';
                    $result.append(link);
                    this.notifySuccess(label + ' created.');
                }
            }.bind(this)).catch(function (error) {
                this.setBusy($btn, false);
                this.showError('sales-error', this.errorMessage(error, 'Action failed.'));
            }.bind(this));
        },
    });
});
