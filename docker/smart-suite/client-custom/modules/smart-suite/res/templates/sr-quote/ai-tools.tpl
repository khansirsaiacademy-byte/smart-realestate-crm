<div class="page-header">{{{header}}}</div>
<div class="smart-suite-page ss-ai-tools">
    <style>
        .ss-ai-tools .ss-tabs { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 14px; border-bottom: 1px solid #e2e8f0; padding-bottom: 0; }
        .ss-ai-tools .ss-tab { border: 1px solid transparent; border-bottom: 0; background: transparent; padding: 9px 14px; font-size: 13px; font-weight: 600; color: #64748b; border-radius: 8px 8px 0 0; cursor: pointer; }
        .ss-ai-tools .ss-tab:hover { color: #0f172a; background: #f8fafc; }
        .ss-ai-tools .ss-tab.active { color: #0f766e; background: #fff; border-color: #e2e8f0; margin-bottom: -1px; }
        .ss-ai-tools .ss-panel { display: none; background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 18px; }
        .ss-ai-tools .ss-panel.active { display: block; }
        .ss-ai-tools .ss-panel-title { font-size: 16px; font-weight: 700; color: #0f172a; margin: 0 0 4px; }
        .ss-ai-tools .ss-hint { font-size: 13px; color: #64748b; margin: 0 0 14px; }
        .ss-ai-tools label { display: block; font-size: 12px; font-weight: 600; color: #475569; margin: 12px 0 5px; text-transform: uppercase; letter-spacing: .03em; }
        .ss-ai-tools label.ss-checkbox { display: flex; align-items: center; gap: 7px; text-transform: none; letter-spacing: 0; font-size: 13px; font-weight: 500; color: #334155; margin-top: 10px; }
        .ss-ai-tools label.ss-checkbox input { margin: 0; }
        .ss-ai-tools .ss-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .ss-ai-tools .ss-grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 12px; }
        .ss-ai-tools .ss-actions { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; margin-top: 14px; }
        .ss-ai-tools .ss-output { margin-top: 16px; border: 1px solid #e2e8f0; border-radius: 8px; background: #f8fafc; padding: 12px 14px; }
        .ss-ai-tools .ss-output-title { font-size: 12px; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: .04em; margin-bottom: 8px; display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .ss-ai-tools .ss-output-body { font-size: 14px; color: #0f172a; white-space: pre-wrap; line-height: 1.55; }
        .ss-ai-tools pre.ss-code { margin: 0; padding: 12px; background: #0f172a; color: #e2e8f0; border-radius: 8px; font-size: 12.5px; line-height: 1.5; white-space: pre-wrap; word-break: break-word; max-height: 340px; overflow: auto; }
        .ss-ai-tools .ss-error { margin-top: 12px; padding: 10px 12px; border-radius: 8px; background: #fef2f2; color: #b91c1c; font-size: 13px; display: none; }
        .ss-ai-tools .ss-info { margin-bottom: 14px; padding: 10px 12px; border-radius: 8px; background: #eff6ff; color: #1d4ed8; font-size: 13px; }
        .ss-ai-tools .ss-fields-table { width: 100%; border-collapse: collapse; font-size: 13px; background: #fff; border-radius: 6px; overflow: hidden; margin-bottom: 10px; }
        .ss-ai-tools .ss-fields-table th { text-align: left; padding: 7px 10px; background: #f1f5f9; color: #475569; font-size: 12px; border-bottom: 1px solid #e2e8f0; }
        .ss-ai-tools .ss-fields-table td { padding: 7px 10px; border-bottom: 1px solid #f1f5f9; color: #0f172a; vertical-align: top; }
        .ss-ai-tools .ss-fields-table td:first-child { font-weight: 600; width: 180px; }
        .ss-ai-tools .ss-success-link { display: inline-block; margin-top: 8px; font-weight: 600; }
        .ss-ai-tools textarea.form-control { resize: vertical; }
        @media (max-width: 760px) {
            .ss-ai-tools .ss-grid, .ss-ai-tools .ss-grid-3 { grid-template-columns: 1fr; }
        }
    </style>

    <div class="ss-info">
        <span class="fas fa-robot"></span>
        AI features use the active <a href="#SrAiConfig">AI Configuration</a> record or the server <code>OPENAI_API_KEY</code> environment variable. Configure an API key if requests are not set up yet.
    </div>

    <div class="ss-tabs" data-role="tabs">
        <button type="button" class="ss-tab active" data-tab="summary"><span class="fas fa-align-left"></span> Summary</button>
        <button type="button" class="ss-tab" data-tab="paste"><span class="fas fa-paste"></span> Smart Paste</button>
        <button type="button" class="ss-tab" data-tab="email"><span class="fas fa-envelope"></span> Email Composer</button>
        <button type="button" class="ss-tab" data-tab="formula"><span class="fas fa-code"></span> Formula</button>
        <button type="button" class="ss-tab" data-tab="sales"><span class="fas fa-file-invoice-dollar"></span> Sales Actions</button>
        <button type="button" class="ss-tab" data-tab="asterisk"><span class="fas fa-phone-alt"></span> Asterisk</button>
        <button type="button" class="ss-tab" data-tab="booking"><span class="fas fa-calendar-check"></span> Booking</button>
    </div>

    <!-- Summary -->
    <div class="ss-panel active" data-panel="summary">
        <div class="ss-panel-title">AI Record Summary</div>
        <p class="ss-hint">Summarize a CRM record by type + ID, or paste any text (notes, emails, property details).</p>
        <div class="ss-error" data-role="summary-error"></div>
        <div class="ss-grid">
            <div>
                <label>Record type</label>
                <select class="form-control input-sm" data-entity-select data-role="summary-entity"></select>
            </div>
            <div>
                <label>Record ID</label>
                <input type="text" class="form-control input-sm" data-role="summary-id" placeholder="Record ID (optional if text is provided)">
            </div>
        </div>
        <label>Or text to summarize</label>
        <textarea class="form-control" rows="4" data-role="summary-text" placeholder="Paste notes, email thread, property details or meeting notes..."></textarea>
        <div class="ss-actions">
            <button type="button" class="btn btn-primary btn-sm" data-action="summary-run"><span class="fas fa-magic"></span> Summarize</button>
            <a class="btn btn-default btn-sm hidden" data-role="summary-open" href="#"><span class="fas fa-external-link-alt"></span> Open record</a>
        </div>
        <div class="ss-output" data-role="summary-output" style="display:none">
            <div class="ss-output-title">
                <span>Summary</span>
                <button type="button" class="btn btn-default btn-xs" data-action="copy-summary"><span class="far fa-copy"></span> Copy</button>
            </div>
            <div class="ss-output-body" data-role="summary-result"></div>
        </div>
    </div>

    <!-- Smart Paste -->
    <div class="ss-panel" data-panel="paste">
        <div class="ss-panel-title">Smart Paste</div>
        <p class="ss-hint">Paste unstructured text and let AI extract CRM fields as JSON.</p>
        <div class="ss-error" data-role="paste-error"></div>
        <label>Extract fields for</label>
        <select class="form-control input-sm" data-entity-select data-role="paste-target"></select>
        <label>Pasted text</label>
        <textarea class="form-control" rows="5" data-role="paste-text" placeholder="Paste an email signature, enquiry, listing details or call notes..."></textarea>
        <div class="ss-actions">
            <button type="button" class="btn btn-primary btn-sm" data-action="paste-run"><span class="fas fa-paste"></span> Extract Fields</button>
        </div>
        <div class="ss-output" data-role="paste-output" style="display:none">
            <div class="ss-output-title">
                <span>Extracted fields</span>
                <button type="button" class="btn btn-default btn-xs" data-action="copy-paste-raw"><span class="far fa-copy"></span> Copy JSON</button>
            </div>
            <div data-role="paste-fields"></div>
            <div class="ss-output-title" style="margin-top:8px">Raw response</div>
            <pre class="ss-code" data-role="paste-raw"></pre>
        </div>
    </div>

    <!-- Email Composer -->
    <div class="ss-panel" data-panel="email">
        <div class="ss-panel-title">AI Email Composer</div>
        <p class="ss-hint">Generate a subject and email body from a record or pasted context.</p>
        <div class="ss-error" data-role="email-error"></div>
        <div class="ss-grid">
            <div>
                <label>Record type</label>
                <select class="form-control input-sm" data-entity-select data-role="email-entity"></select>
            </div>
            <div>
                <label>Record ID</label>
                <input type="text" class="form-control input-sm" data-role="email-id" placeholder="Record ID (optional if context is provided)">
            </div>
        </div>
        <label>Or context</label>
        <textarea class="form-control" rows="3" data-role="email-context" placeholder="Additional context if no record is selected..."></textarea>
        <div class="ss-grid-3">
            <div>
                <label>Recipient name</label>
                <input type="text" class="form-control input-sm" data-role="email-recipient-name" placeholder="e.g. Rahul Sharma">
            </div>
            <div>
                <label>Recipient email</label>
                <input type="email" class="form-control input-sm" data-role="email-recipient-email" placeholder="Optional, for mailto">
            </div>
            <div>
                <label>Sender name</label>
                <input type="text" class="form-control input-sm" data-role="email-sender-name" placeholder="Your name">
            </div>
        </div>
        <div class="ss-grid">
            <div>
                <label>Tone</label>
                <select class="form-control input-sm" data-role="email-tone">
                    <option value="Professional">Professional</option>
                    <option value="Friendly">Friendly</option>
                    <option value="Formal">Formal</option>
                    <option value="Persuasive">Persuasive</option>
                    <option value="Apologetic">Apologetic</option>
                    <option value="Follow-up">Follow-up</option>
                </select>
            </div>
            <div>
                <label>Purpose</label>
                <input type="text" class="form-control input-sm" data-role="email-purpose" value="Follow up">
            </div>
        </div>
        <div class="ss-actions">
            <button type="button" class="btn btn-primary btn-sm" data-action="email-run"><span class="fas fa-envelope-open-text"></span> Draft Email</button>
        </div>
        <div class="ss-output" data-role="email-output" style="display:none">
            <div class="ss-output-title">
                <span>Subject</span>
                <button type="button" class="btn btn-default btn-xs" data-action="copy-email-subject"><span class="far fa-copy"></span> Copy</button>
            </div>
            <input type="text" class="form-control input-sm" data-role="email-subject">
            <div class="ss-output-title" style="margin-top:12px">
                <span>Body</span>
                <button type="button" class="btn btn-default btn-xs" data-action="copy-email-body"><span class="far fa-copy"></span> Copy</button>
            </div>
            <textarea class="form-control" rows="9" data-role="email-body"></textarea>
            <div class="ss-actions">
                <a class="btn btn-default btn-sm" data-role="email-mailto" href="#"><span class="fas fa-paper-plane"></span> Open in Email App</a>
            </div>
        </div>
    </div>

    <!-- Formula -->
    <div class="ss-panel" data-panel="formula">
        <div class="ss-panel-title">AI Formula Generator</div>
        <p class="ss-hint">Describe the logic you need and get an EspoCRM formula script to paste into Entity Manager &gt; Formula.</p>
        <div class="ss-error" data-role="formula-error"></div>
        <div class="ss-grid">
            <div>
                <label>Target entity</label>
                <select class="form-control input-sm" data-entity-select data-role="formula-entity"></select>
            </div>
            <div></div>
        </div>
        <label>Describe the formula</label>
        <textarea class="form-control" rows="4" data-role="formula-prompt" placeholder="e.g. When status becomes Completed, set completed date to today and create a note."></textarea>
        <div class="ss-actions">
            <button type="button" class="btn btn-primary btn-sm" data-action="formula-run"><span class="fas fa-code"></span> Generate Formula</button>
        </div>
        <div class="ss-output" data-role="formula-output" style="display:none">
            <div class="ss-output-title">
                <span>Generated formula</span>
                <button type="button" class="btn btn-default btn-xs" data-action="copy-formula"><span class="far fa-copy"></span> Copy</button>
            </div>
            <pre class="ss-code" data-role="formula-result"></pre>
        </div>
    </div>

    <!-- Sales Actions -->
    <div class="ss-panel" data-panel="sales">
        <div class="ss-panel-title">Sales Actions</div>
        <p class="ss-hint">Convert quotes to sales orders, create invoices from orders (with optional stock-out movements), and receive purchase orders into stock.</p>
        <div class="ss-error" data-role="sales-error"></div>
        <div class="ss-grid">
            <div>
                <label>Record type</label>
                <select class="form-control input-sm" data-role="sales-entity">
                    <option value="SrQuote">Quote</option>
                    <option value="SrSalesOrder">Sales Order</option>
                    <option value="SrPurchaseOrder">Purchase Order</option>
                </select>
            </div>
            <div>
                <label>Record ID</label>
                <input type="text" class="form-control input-sm" data-role="sales-id" placeholder="Paste the record ID">
            </div>
        </div>
        <label class="ss-checkbox" data-role="sales-stock-wrap">
            <input type="checkbox" data-role="sales-stock" checked>
            Create stock Out movements when creating an invoice from a sales order
        </label>
        <div class="ss-actions">
            <button type="button" class="btn btn-primary btn-sm" data-action="sales-convert-quote" data-sales-action="quote"><span class="fas fa-file-signature"></span> Convert Quote to Sales Order</button>
            <button type="button" class="btn btn-primary btn-sm" data-action="sales-convert-order" data-sales-action="order"><span class="fas fa-file-invoice"></span> Create Invoice from Sales Order</button>
            <button type="button" class="btn btn-primary btn-sm" data-action="sales-receive-po" data-sales-action="po"><span class="fas fa-shipping-fast"></span> Receive Purchase Order</button>
            <a class="btn btn-default btn-sm" href="#SrQuote/aiTools"><span class="fas fa-robot"></span> AI Tools Home</a>
        </div>
        <div class="ss-output" data-role="sales-output" style="display:none">
            <div class="ss-output-title"><span>Result</span></div>
            <div class="ss-output-body" data-role="sales-result"></div>
        </div>
    </div>

    <!-- Asterisk / VoIP -->
    <div class="ss-panel" data-panel="asterisk">
        <div class="ss-panel-title">Asterisk / VoIP</div>
        <p class="ss-hint">Test AMI connectivity and originate a call. Configure servers under <a href="#SrAsteriskServer">Asterisk / VoIP</a>.</p>
        <div class="ss-error" data-role="asterisk-error"></div>
        <div class="ss-grid">
            <div>
                <label>Asterisk server</label>
                <select class="form-control input-sm" data-role="asterisk-server"></select>
            </div>
            <div>
                <label>Extension / Channel</label>
                <input type="text" class="form-control input-sm" data-role="asterisk-extension" placeholder="e.g. 101 or PJSIP/101">
            </div>
        </div>
        <div class="ss-actions">
            <button type="button" class="btn btn-default btn-sm" data-action="asterisk-refresh"><span class="fas fa-sync-alt"></span> Refresh Servers</button>
            <button type="button" class="btn btn-primary btn-sm" data-action="asterisk-test"><span class="fas fa-plug"></span> Test Connection</button>
            <button type="button" class="btn btn-primary btn-sm" data-action="asterisk-call"><span class="fas fa-phone"></span> Originate Call</button>
            <a class="btn btn-default btn-sm" data-role="asterisk-open" href="#SrAsteriskServer"><span class="fas fa-server"></span> Open Server</a>
            <a class="btn btn-default btn-sm" href="#SrAsteriskServer/create"><span class="fas fa-plus"></span> New Server</a>
        </div>
        <div class="ss-output" data-role="asterisk-output" style="display:none">
            <div class="ss-output-title"><span>Result</span></div>
            <div class="ss-output-body" data-role="asterisk-result"></div>
        </div>
    </div>

    <!-- Booking Pages -->
    <div class="ss-panel" data-panel="booking">
        <div class="ss-panel-title">Online Booking Pages</div>
        <p class="ss-hint">Open or copy the public booking page link to share with clients. Manage pages under <a href="#SrBookingPage">Booking Pages</a>.</p>
        <div class="ss-error" data-role="booking-error"></div>
        <label>Booking page</label>
        <select class="form-control input-sm" data-role="booking-page"></select>
        <div class="ss-actions">
            <button type="button" class="btn btn-default btn-sm" data-action="booking-refresh"><span class="fas fa-sync-alt"></span> Refresh Pages</button>
            <button type="button" class="btn btn-primary btn-sm" data-action="booking-open"><span class="fas fa-external-link-alt"></span> Open Public Page</button>
            <button type="button" class="btn btn-default btn-sm" data-action="booking-copy"><span class="far fa-copy"></span> Copy Link</button>
            <a class="btn btn-default btn-sm" href="#SrBookingPage/create"><span class="fas fa-plus"></span> New Booking Page</a>
        </div>
        <div class="ss-output" data-role="booking-output" style="display:none">
            <div class="ss-output-title"><span>Public link</span></div>
            <input type="text" class="form-control input-sm" data-role="booking-url" readonly>
        </div>
    </div>
</div>
