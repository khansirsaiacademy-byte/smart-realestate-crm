<div class="page-header">{{{header}}}</div>
<div class="smart-suite-page ss-gantt">
    <style>
        .ss-gantt { padding: 0 0 24px; }
        .ss-gantt .ss-toolbar { display: flex; align-items: center; flex-wrap: wrap; gap: 10px; padding: 12px 15px; background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; margin-bottom: 14px; }
        .ss-gantt .ss-toolbar-group { display: flex; align-items: center; gap: 8px; }
        .ss-gantt .ss-label { font-size: 12px; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: .04em; margin: 0; }
        .ss-gantt select[data-role="project-filter"] { min-width: 260px; max-width: 360px; }
        .ss-gantt .ss-gantt-legend { margin-left: auto; display: flex; flex-wrap: wrap; gap: 12px; font-size: 12px; color: #64748b; }
        .ss-gantt .ss-legend-item { display: inline-flex; align-items: center; gap: 5px; white-space: nowrap; }
        .ss-gantt .ss-dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; }
        .ss-gantt .ss-gantt-container { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden; }
        .ss-gantt .ss-gantt-scroll { overflow: auto; max-height: calc(100vh - 260px); position: relative; }
        .ss-gantt .ss-gantt-inner { min-width: 100%; }
        .ss-gantt .ss-gantt-row { display: flex; align-items: stretch; border-bottom: 1px solid #f1f5f9; min-height: 34px; background: #fff; }
        .ss-gantt .ss-gantt-row:hover .ss-gantt-label { background: #f8fafc; }
        .ss-gantt .ss-gantt-label { flex: 0 0 auto; width: 240px; padding: 0 12px; display: flex; align-items: center; gap: 7px; font-size: 13px; color: #334155; border-right: 1px solid #e2e8f0; background: #fff; position: sticky; left: 0; z-index: 3; overflow: hidden; }
        .ss-gantt .ss-gantt-label-text { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .ss-gantt .ss-gantt-indent { padding-left: 28px; }
        .ss-gantt .ss-gantt-dot { width: 8px; height: 8px; border-radius: 50%; flex: 0 0 auto; }
        .ss-gantt .ss-gantt-track { flex: 0 0 auto; position: relative; height: 34px; background-image: linear-gradient(to right, #f1f5f9 1px, transparent 1px); background-repeat: repeat-x; }
        .ss-gantt .ss-gantt-header-row { background: #f8fafc; z-index: 2; min-height: 22px; }
        .ss-gantt .ss-gantt-header-row .ss-gantt-label { background: #f8fafc; border-right: 1px solid #e2e8f0; height: 22px; min-height: 22px; }
        .ss-gantt .ss-gantt-header-row .ss-gantt-track { height: 22px; min-height: 22px; display: flex; background-image: none; }
        .ss-gantt .ss-gantt-month { height: 22px; display: inline-flex; flex: 0 0 auto; align-items: center; padding-left: 6px; font-size: 11px; font-weight: 700; color: #475569; border-right: 1px solid #e2e8f0; box-sizing: border-box; overflow: hidden; white-space: nowrap; }
        .ss-gantt .ss-gantt-day { height: 22px; display: inline-flex; flex: 0 0 auto; align-items: center; justify-content: center; font-size: 10px; color: #64748b; box-sizing: border-box; border-right: 1px solid #f1f5f9; }
        .ss-gantt .ss-gantt-day.ss-gantt-weekend { background: rgba(148, 163, 184, .12); }
        .ss-gantt .ss-gantt-bar { position: absolute; top: 7px; height: 20px; border-radius: 5px; color: #fff; font-size: 11px; line-height: 20px; padding: 0 6px; box-sizing: border-box; overflow: hidden; white-space: nowrap; box-shadow: 0 1px 2px rgba(15, 23, 42, .15); z-index: 1; }
        .ss-gantt .ss-gantt-bar-thin { top: 9px; height: 16px; line-height: 16px; border-radius: 4px; }
        .ss-gantt .ss-gantt-bar-label { position: relative; z-index: 1; font-weight: 600; }
        .ss-gantt .ss-gantt-progress { position: absolute; left: 0; top: 0; bottom: 0; background: rgba(15, 23, 42, .22); z-index: 0; }
        .ss-gantt .ss-gantt-milestone { position: absolute; top: 10px; width: 14px; height: 14px; transform: rotate(45deg); border-radius: 2px; box-shadow: 0 1px 2px rgba(15, 23, 42, .2); z-index: 2; }
        .ss-gantt .ss-gantt-today { position: absolute; top: 0; bottom: 0; width: 2px; background: rgba(239, 68, 68, .65); z-index: 2; pointer-events: none; }
        .ss-gantt .ss-empty { padding: 36px 20px; text-align: center; color: #64748b; font-size: 14px; }
        @media (max-width: 700px) {
            .ss-gantt .ss-gantt-legend { margin-left: 0; width: 100%; }
            .ss-gantt select[data-role="project-filter"] { min-width: 160px; width: 100%; }
        }
    </style>
    <div class="ss-toolbar">
        <div class="ss-toolbar-group">
            <label class="ss-label" for="ss-gantt-project-filter">Project</label>
            <select class="form-control input-sm" id="ss-gantt-project-filter" data-role="project-filter"></select>
        </div>
        <button class="btn btn-default btn-sm" type="button" data-action="refresh"><span class="fas fa-sync-alt"></span> Refresh</button>
        <a class="btn btn-default btn-sm" href="#SrProject"><span class="fas fa-list"></span> Projects</a>
        <span class="ss-gantt-legend">
            <span class="ss-legend-item"><span class="ss-dot" style="background:#3b82f6"></span> In Progress</span>
            <span class="ss-legend-item"><span class="ss-dot" style="background:#94a3b8"></span> Not Started</span>
            <span class="ss-legend-item"><span class="ss-dot" style="background:#ef4444"></span> Blocked</span>
            <span class="ss-legend-item"><span class="ss-dot" style="background:#22c55e"></span> Completed</span>
            <span class="ss-legend-item"><span class="ss-dot" style="background:#eab308"></span> Milestone</span>
            <span class="ss-legend-item"><span style="display:inline-block;width:2px;height:12px;background:rgba(239,68,68,.65)"></span> Today</span>
        </span>
    </div>
    <div class="ss-gantt-container" data-role="body">
        <div class="ss-empty">Loading...</div>
    </div>
</div>
