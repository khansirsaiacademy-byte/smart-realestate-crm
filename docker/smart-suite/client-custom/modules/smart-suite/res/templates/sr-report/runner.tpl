<div class="page-header">{{{header}}}</div>
<div class="smart-suite-page ss-report-runner">
    <style>
        .ss-report-runner .ss-toolbar { display: flex; align-items: center; flex-wrap: wrap; gap: 10px; padding: 12px 15px; background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; margin-bottom: 14px; }
        .ss-report-runner .ss-toolbar label { margin: 0; font-size: 12px; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: .04em; }
        .ss-report-runner select[data-role="report-select"] { min-width: 300px; max-width: 480px; }
        .ss-report-runner .ss-result { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 18px; min-height: 200px; }
        .ss-report-runner .ss-empty { padding: 40px 16px; text-align: center; color: #64748b; font-size: 14px; }
        .ss-report-runner .ss-report-result-header { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 16px; border-bottom: 1px solid #f1f5f9; padding-bottom: 10px; }
        .ss-report-runner .ss-report-title { margin: 0; font-size: 18px; font-weight: 700; color: #0f172a; }
        .ss-report-runner .ss-report-meta { font-size: 12px; color: #64748b; }
        .ss-report-runner .ss-report-chart { margin-bottom: 22px; }
        .ss-report-runner .ss-chart-row { display: flex; align-items: center; gap: 10px; margin-bottom: 8px; font-size: 13px; }
        .ss-report-runner .ss-chart-label { flex: 0 0 200px; width: 200px; text-align: right; color: #334155; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .ss-report-runner .ss-chart-track { flex: 1 1 auto; height: 20px; background: #f1f5f9; border-radius: 5px; overflow: hidden; }
        .ss-report-runner .ss-chart-fill { height: 100%; border-radius: 5px; transition: width .25s ease; }
        .ss-report-runner .ss-chart-value { flex: 0 0 90px; width: 90px; text-align: right; font-weight: 600; color: #0f172a; }
        .ss-report-runner .ss-report-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .ss-report-runner .ss-report-table th { text-align: left; padding: 8px 10px; background: #f8fafc; color: #475569; font-weight: 600; border-bottom: 1px solid #e2e8f0; font-size: 12px; text-transform: uppercase; letter-spacing: .03em; }
        .ss-report-runner .ss-report-table td { padding: 8px 10px; border-bottom: 1px solid #f1f5f9; color: #334155; }
        .ss-report-runner .ss-report-table td.ss-num, .ss-report-runner .ss-report-table th:not(:first-child) { text-align: right; }
        @media (max-width: 700px) {
            .ss-report-runner select[data-role="report-select"] { min-width: 0; width: 100%; }
            .ss-report-runner .ss-chart-label { flex-basis: 110px; width: 110px; }
            .ss-report-runner .ss-chart-value { flex-basis: 60px; width: 60px; }
        }
    </style>
    <div class="ss-toolbar">
        <label for="ss-report-select">Report</label>
        <select class="form-control input-sm" id="ss-report-select" data-role="report-select"></select>
        <button class="btn btn-primary btn-sm" type="button" data-action="run"><span class="fas fa-play"></span> Run Report</button>
        <a class="btn btn-default btn-sm hidden" data-role="open-report" href="#SrReport"><span class="fas fa-external-link-alt"></span> Open Report</a>
        <a class="btn btn-default btn-sm" href="#SrReport"><span class="fas fa-list"></span> All Reports</a>
        <a class="btn btn-default btn-sm" href="#SrReport/create"><span class="fas fa-plus"></span> New Report</a>
    </div>
    <div class="ss-result" data-role="result">
        <div class="ss-empty">Loading reports...</div>
    </div>
</div>
