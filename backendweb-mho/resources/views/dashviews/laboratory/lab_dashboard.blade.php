<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/dist/tabler-icons.min.css">
<style>
  #labDb, #labDb * { box-sizing: border-box; font-family: 'Inter', sans-serif; }
  #labDb {
    --ink: #1c2530; --muted: #7b8794; --soft: #a3adb8; --line: #edf0f3;
    --card: #ffffff; --teal: #5f9097; --teal-bg: #d6e6e9; --lav: #c9b6e4; --lav-bg: #ebe3f6;
    --green: #2e8b57; --green-bg: #e3f4ea; --amber: #f2b872;
    color: var(--ink);
  }
  #labDb .card { background: var(--card); border: 1px solid var(--line); border-radius: 18px; }

  #labDb .db-title { font-size: 20px; font-weight: 700; }
  #labDb .db-sub { font-size: 13px; color: var(--muted); margin-top: 2px; font-weight: 400; }

  /* ===== TOP STAT CARDS ===== */
  #labDb .stat-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin: 18px 0 14px; }
  #labDb .stat-c { position: relative; overflow: hidden; padding: 18px 20px 16px; min-height: 150px; }
  #labDb .stat-top { display: flex; align-items: center; justify-content: space-between; }
  #labDb .stat-id { display: flex; align-items: center; gap: 10px; font-size: 14px; font-weight: 600; }
  #labDb .stat-ic { width: 32px; height: 32px; border-radius: 50%; background: #f3f5f7; color: var(--ink); display: flex; align-items: center; justify-content: center; font-size: 16px; }
  #labDb .stat-dots { color: var(--ink); font-size: 18px; }
  #labDb .stat-main { display: flex; align-items: baseline; gap: 10px; margin: 18px 0 8px; }
  #labDb .stat-num { font-size: 28px; font-weight: 600; line-height: 1; letter-spacing: -.01em; }
  #labDb .stat-foot { font-size: 11px; color: var(--muted); line-height: 1.5; max-width: 85%; position: relative; z-index: 1; }
  #labDb .stat-avail { font-size: 11px; color: var(--muted); font-weight: 500; }
  #labDb .skeleton { display: inline-block; background: linear-gradient(90deg,#eef1f4 25%,#e1e6eb 37%,#eef1f4 63%); background-size: 400% 100%; animation: labshimmer 1.4s ease infinite; border-radius: 6px; }
  @keyframes labshimmer { 0% { background-position: 100% 50%; } 100% { background-position: 0 50%; } }

  /* ===== CHART + INVENTORY ROW ===== */
  #labDb .mid-row { display: grid; grid-template-columns: 1.75fr 1.15fr; gap: 14px; margin-bottom: 14px; align-items: stretch; }
  #labDb .chart-card { padding: 20px; display: flex; flex-direction: column; }
  #labDb .panel-hd { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
  #labDb .panel-title { font-size: 14px; font-weight: 600; }
  #labDb .tp-title { font-size: 14px; font-weight: 600; }
  #labDb .tp-sub { font-size: 11.5px; color: var(--muted); margin-top: 3px; }
  #labDb .hd-right { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
  #labDb .legend { display: flex; gap: 14px; font-size: 11.5px; font-weight: 600; }
  #labDb .legend span { display: inline-flex; align-items: center; gap: 6px; }
  #labDb .legend i { width: 7px; height: 7px; border-radius: 50%; display: inline-block; }
  #labDb .selected-day-label { font-size: 11.5px; color: var(--muted); margin: 4px 0 10px; }

  #labDb .dd-wrap { position: relative; }
  #labDb .dd-btn {
    display: inline-flex; align-items: center; gap: 8px; height: 36px;
    background: #fff; border: 1px solid #e3e8ed; border-radius: 10px;
    padding: 0 14px; font-size: 12.5px; font-weight: 600; color: var(--ink);
    cursor: pointer; white-space: nowrap; transition: all .15s;
  }
  #labDb .dd-btn:hover, #labDb .dd-wrap.open .dd-btn { border-color: var(--teal); }
  #labDb .dd-btn .dd-caret { font-size: 14px; color: var(--muted); }
  #labDb .dd-menu { display: none; position: absolute; right: 0; top: calc(100% + 8px); min-width: 185px; background: #fff; border: 1px solid var(--line); border-radius: 12px; padding: 6px; box-shadow: 0 10px 30px rgba(28,37,48,.1); z-index: 25; }
  #labDb .dd-wrap.open .dd-menu { display: block; }
  #labDb .dd-opt { display: flex; align-items: center; justify-content: space-between; width: 100%; text-align: left; border: none; background: transparent; padding: 9px 10px; border-radius: 8px; font-size: 12.5px; font-weight: 500; color: var(--ink); cursor: pointer; }
  #labDb .dd-opt:hover { background: #f4f6f8; }
  #labDb .dd-opt.active { background: var(--lav-bg); font-weight: 600; }
  #labDb .dd-opt.all-opt { border-bottom: 1px solid var(--line); border-radius: 8px 8px 0 0; margin-bottom: 4px; }
  #labDb .dd-opt .dd-check { display: none; font-size: 14px; color: var(--teal); }
  #labDb .dd-opt.active .dd-check { display: inline-block; }

  #labDb .encode-btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 6px;
    height: 36px; padding: 0 14px; border-radius: 10px;
    background: var(--teal-bg); color: #3f6f76;
    font-size: 12.5px; font-weight: 600; text-decoration: none; white-space: nowrap;
    transition: background .15s;
  }
  #labDb .encode-btn:hover { background: #c4dbdf; }

  #labDb .line-chart-area { position: relative; flex: 1; min-height: 280px; }
  #labDb .chart-stats { display: grid; grid-template-columns: repeat(4, 1fr); border-top: 1px solid var(--line); margin-top: 14px; padding-top: 14px; }
  #labDb .cs-item { text-align: center; border-right: 1px solid var(--line); }
  #labDb .cs-item:last-child { border-right: none; }
  #labDb .cs-num { font-size: 18px; font-weight: 600; }
  #labDb .cs-lbl { font-size: 11px; color: var(--muted); margin-top: 2px; }

  /* ===== INVENTORY TRANSACTIONS DOUGHNUT PANEL ===== */
  #labDb .inv-panel { padding: 20px; display: flex; flex-direction: column; }
  #labDb .inv-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
  #labDb .inv-pill-btn {
    display: inline-flex; align-items: center; justify-content: center;
    height: 36px; padding: 0 14px; border-radius: 10px;
    border: 1px solid #e3e8ed; background: #fff; color: var(--ink);
    font-size: 12.5px; font-weight: 600; cursor: pointer; white-space: nowrap;
    transition: all .15s;
  }
  #labDb .inv-pill-btn:hover { border-color: var(--teal); color: #3f6f76; }
  #labDb .inv-pill-btn.active { background: var(--teal-bg); border-color: var(--teal-bg); color: #3f6f76; }

  /* Calendar Icon Button + Popover */
  #labDb .inv-cal-wrap { position: relative; }
  #labDb .inv-cal-btn {
    position: relative; width: 38px; height: 36px;
    display: inline-flex; align-items: center; justify-content: center;
    background: #fff; border: 1px solid #e3e8ed; border-radius: 10px;
    color: var(--ink); font-size: 18px; cursor: pointer; transition: all .15s;
  }
  #labDb .inv-cal-btn:hover,
  #labDb .inv-cal-wrap.open .inv-cal-btn { border-color: #16a34a; color: #16a34a; }
  #labDb .inv-cal-btn.has-range { border-color: #16a34a; background: #f0fdf4; color: #15803d; }
  #labDb .inv-cal-dot {
    display: none; position: absolute; top: -3px; right: -3px;
    width: 9px; height: 9px; border-radius: 50%;
    background: #16a34a; border: 1.5px solid #fff;
  }
  #labDb .inv-cal-btn.has-range .inv-cal-dot { display: block; }

  #labDb .inv-cal-popover {
    display: none; position: absolute; right: 0; top: calc(100% + 8px);
    width: 268px; background: #fff; border: 1px solid #dce3ec;
    border-radius: 18px; padding: 16px;
    box-shadow: 0 12px 32px rgba(28, 37, 48, .12); z-index: 30;
  }
  #labDb .inv-cal-wrap.open .inv-cal-popover { display: block; }
  #labDb .inv-pop-group { margin-bottom: 13px; }
  #labDb .inv-pop-lbl {
    display: block; font-size: 12.5px; font-weight: 600;
    color: #344054; margin-bottom: 6px;
  }
  #labDb .inv-pop-inp {
    width: 100%; height: 42px; padding: 0 12px;
    border: 1px solid #cbd5e1; border-radius: 11px;
    font-size: 13.5px; font-weight: 500; color: var(--ink);
    background: #fff; outline: none; transition: border-color .15s, box-shadow .15s;
  }
  #labDb .inv-pop-inp:focus {
    border-color: #16a34a;
    box-shadow: 0 0 0 3px rgba(22, 163, 74, .12);
  }
  #labDb .inv-pop-foot {
    display: flex; align-items: center; justify-content: flex-end;
    gap: 8px; margin-top: 16px;
  }
  #labDb .inv-pop-clear {
    height: 36px; padding: 0 15px; border-radius: 10px;
    border: 1px solid #cbd5e1; background: #fff; color: var(--ink);
    font-size: 12.5px; font-weight: 600; cursor: pointer; transition: background .15s;
  }
  #labDb .inv-pop-clear:hover { background: #f8fafc; }
  #labDb .inv-pop-apply {
    height: 36px; padding: 0 18px; border-radius: 10px;
    border: none; background: #16a34a; color: #fff;
    font-size: 12.5px; font-weight: 600; cursor: pointer; transition: background .15s;
  }
  #labDb .inv-pop-apply:hover { background: #15803d; }

  #labDb .inv-body {
    flex: 1; display: flex; align-items: center; justify-content: center;
    gap: 22px; padding: 14px 4px 4px; transition: opacity .15s;
  }
  #labDb .inv-body.loading { opacity: 0.55; }
  #labDb .inv-ring-wrap { position: relative; width: 205px; height: 205px; flex-shrink: 0; }
  #labDb .inv-center {
    position: absolute; inset: 0;
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    pointer-events: none; text-align: center; padding: 0 16px;
  }
  #labDb .inv-total { font-size: 28px; font-weight: 700; color: var(--ink); line-height: 1.1; letter-spacing: -.02em; }
  #labDb .inv-sub-lbl { font-size: 10.5px; font-weight: 600; color: var(--muted); text-transform: uppercase; letter-spacing: .06em; margin-top: 4px; }
  #labDb .inv-legend { display: flex; flex-direction: column; gap: 13px; }
  #labDb .inv-leg-item { display: flex; align-items: center; gap: 9px; font-size: 13.5px; color: var(--ink); white-space: nowrap; }
  #labDb .inv-swatch { width: 12px; height: 12px; border-radius: 3px; flex-shrink: 0; }
  #labDb .inv-leg-pct { font-weight: 600; }
  #labDb .inv-leg-name { font-weight: 400; color: #3c4653; }
  #labDb .inv-leg-cnt { font-size: 12px; font-weight: 600; color: var(--muted); margin-left: 2px; }

  /* ===== BARANGAY & RESIDENCY INSIGHTS ROW ===== */
  #labDb .brgy-row { display: grid; grid-template-columns: 1fr 1.55fr; gap: 14px; margin-bottom: 14px; align-items: stretch; }
  #labDb .brgy-card { padding: 20px; display: flex; flex-direction: column; }
  #labDb .brgy-body {
    flex: 1; display: flex; align-items: center; justify-content: center;
    gap: 24px; padding: 16px 4px 6px;
  }
  #labDb .brgy-list-scroll {
    flex: 1; max-height: 245px; overflow-y: auto; padding-right: 4px;
    display: flex; flex-direction: column; gap: 8px;
  }
  #labDb .brgy-list-scroll::-webkit-scrollbar { width: 5px; }
  #labDb .brgy-list-scroll::-webkit-scrollbar-thumb { background: #dde3ea; border-radius: 99px; }
  #labDb .brgy-leg-row {
    display: flex; align-items: center; justify-content: space-between; gap: 10px;
    padding: 7px 11px; border-radius: 10px; background: #f8fafc; border: 1px solid #f1f5f9;
    font-size: 12.5px;
  }
  #labDb .brgy-leg-left { display: flex; align-items: center; gap: 8px; min-width: 0; }
  #labDb .brgy-leg-title { font-weight: 600; color: var(--ink); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  #labDb .brgy-tag-other {
    display: inline-flex; align-items: center; padding: 1px 6px; border-radius: 5px;
    background: #e2e8f0; color: #475569; font-size: 10px; font-weight: 600; flex-shrink: 0;
  }
  #labDb .brgy-leg-right { display: flex; align-items: center; gap: 6px; flex-shrink: 0; font-variant-numeric: tabular-nums; }
  #labDb .brgy-leg-val { font-weight: 700; color: var(--ink); }
  #labDb .brgy-leg-pts { font-weight: 500; color: var(--muted); font-size: 11.5px; }
  #labDb .brgy-leg-share { font-size: 11px; font-weight: 600; color: #3f6f76; background: var(--teal-bg); padding: 1px 6px; border-radius: 5px; }
  #labDb .brgy-foot {
    display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px;
    border-top: 1px solid var(--line); margin-top: 14px; padding-top: 12px;
  }
  #labDb .brgy-pill-stat {
    display: flex; align-items: center; justify-content: space-between;
    padding: 8px 12px; border-radius: 10px; background: #f8fafc; font-size: 12px;
  }
  #labDb .brgy-pill-lbl { color: var(--muted); font-weight: 500; display: inline-flex; align-items: center; gap: 6px; }
  #labDb .brgy-pill-num { font-weight: 700; font-size: 14px; color: var(--ink); font-variant-numeric: tabular-nums; }

  @media (max-width: 1250px) {
    #labDb .stat-row { grid-template-columns: repeat(2, 1fr); }
    #labDb .mid-row, #labDb .brgy-row { grid-template-columns: 1fr; }
  }
  @media (max-width: 700px) {
    #labDb .stat-row { grid-template-columns: 1fr; }
    #labDb .chart-stats { grid-template-columns: repeat(2, 1fr); row-gap: 12px; }
    #labDb .line-chart-area { min-height: 240px; }
    #labDb .inv-body, #labDb .brgy-body { flex-direction: column; gap: 18px; }
    #labDb .brgy-list-scroll { width: 100%; }
  }
</style>

<div id="labDb">
    <div>
        <div class="db-title">Laboratory workspace</div>
        <div class="db-sub">Manage laboratory, ultrasound, and x-ray records and results at a glance.</div>
    </div>

    {{-- ===== STAT CARDS ===== --}}
    <div class="stat-row">
        <div class="card stat-c">
            <div class="stat-top">
                <div class="stat-id"><div class="stat-ic"><i class="ti ti-file-text"></i></div>Total Records</div>
                <i class="ti ti-dots stat-dots"></i>
            </div>
            <div class="stat-main">
                <div class="stat-num" id="labMetricTotal"><span class="skeleton" style="width:56px;height:28px;"></span></div>
            </div>
            <div class="stat-foot">All laboratory, ultrasound and x-ray records across every department.</div>
        </div>

        <div class="card stat-c">
            <div class="stat-top">
                <div class="stat-id"><div class="stat-ic"><i class="ti ti-clock"></i></div>Awaiting Results</div>
                <i class="ti ti-dots stat-dots"></i>
            </div>
            <div class="stat-main">
                <div class="stat-num" id="labMetricPending"><span class="skeleton" style="width:56px;height:28px;"></span></div>
            </div>
            <div class="stat-foot">Pending encoding. Open the results section to enter the results.</div>
        </div>

        <div class="card stat-c">
            <div class="stat-top">
                <div class="stat-id"><div class="stat-ic"><i class="ti ti-circle-check"></i></div>Completed</div>
                <i class="ti ti-dots stat-dots"></i>
            </div>
            <div class="stat-main">
                <div class="stat-num" id="labMetricCompleted"><span class="skeleton" style="width:56px;height:28px;"></span></div>
            </div>
            <div class="stat-foot">Results that are encoded and released to patients.</div>
        </div>

        <div class="card stat-c">
            <div class="stat-top">
                <div class="stat-id"><div class="stat-ic"><i class="ti ti-microscope"></i></div>Departments</div>
                <i class="ti ti-dots stat-dots"></i>
            </div>
            <div class="stat-main">
                <div class="stat-num" id="labMetricDepartments"><span class="skeleton" style="width:56px;height:28px;"></span></div>
                <span class="stat-avail">Active</span>
            </div>
            <div class="stat-foot">Laboratory, ultrasound and x-ray departments currently handling records.</div>
        </div>
    </div>

    {{-- ===== CHART + INVENTORY TRANSACTIONS DOUGHNUT ===== --}}
    <div class="mid-row">
        <div class="card chart-card">
            <div class="panel-hd">
                <div class="panel-title">Records Overview</div>
                <div class="hd-right">
                    <div class="legend">
                        <span><i style="background:#17b26a"></i>Total Records</span>
                    </div>
                    <div class="dd-wrap" id="labDayDropdownWrap">
                        <button type="button" class="dd-btn" id="labDayDropdownBtn">
                            <i class="ti ti-calendar-week"></i>
                            <span id="labDayDropdownLabel">All Days</span>
                            <i class="ti ti-chevron-down dd-caret"></i>
                        </button>
                        <div class="dd-menu" id="labDayDropdownMenu">
                            <button type="button" class="dd-opt all-opt active" data-day="ALL">All Days</button>
                            <button type="button" class="dd-opt" data-day="Mon">Monday</button>
                            <button type="button" class="dd-opt" data-day="Tue">Tuesday</button>
                            <button type="button" class="dd-opt" data-day="Wed">Wednesday</button>
                            <button type="button" class="dd-opt" data-day="Thu">Thursday</button>
                            <button type="button" class="dd-opt" data-day="Fri">Friday</button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="selected-day-label" id="labSelectedDayLabel">Showing: All Days</div>
            <div class="line-chart-area"><canvas id="labLineChart"></canvas></div>
            <div class="chart-stats">
                <div class="cs-item"><div class="cs-num" id="cs-count">-</div><div class="cs-lbl">Total Records</div></div>
                <div class="cs-item"><div class="cs-num" id="cs-xray">-</div><div class="cs-lbl">X-Ray</div></div>
                <div class="cs-item"><div class="cs-num" id="cs-ultrasound">-</div><div class="cs-lbl">Ultrasound</div></div>
                <div class="cs-item"><div class="cs-num" id="cs-laboratory">-</div><div class="cs-lbl">Laboratory</div></div>
            </div>
        </div>

        <div class="card inv-panel">
            <div class="panel-hd">
                <div>
                    <div class="tp-title">Inventory Transactions</div>
                    <div class="tp-sub" id="invRangeLabel">Showing: All dates</div>
                </div>

                <div class="inv-actions">
                    <button type="button" id="invBtnToday" class="inv-pill-btn">Today</button>
                    <button type="button" id="invBtnAll" class="inv-pill-btn active">All</button>

                    {{-- Calendar Icon + Date Range Popover --}}
                    <div class="inv-cal-wrap" id="invDateWrap">
                        <button type="button" class="inv-cal-btn" id="invDateBtn" title="Filter by date range" aria-label="Filter by date range">
                            <i class="ti ti-calendar"></i>
                            <span class="inv-cal-dot"></span>
                        </button>
                        <div class="inv-cal-popover" id="invDateMenu">
                            <div class="inv-pop-group">
                                <label for="invDateFrom" class="inv-pop-lbl">From</label>
                                <input type="date" id="invDateFrom" class="inv-pop-inp">
                            </div>
                            <div class="inv-pop-group">
                                <label for="invDateTo" class="inv-pop-lbl">To</label>
                                <input type="date" id="invDateTo" class="inv-pop-inp">
                            </div>
                            <div class="inv-pop-foot">
                                <button type="button" id="invDateClear" class="inv-pop-clear">Clear</button>
                                <button type="button" id="invDateApply" class="inv-pop-apply">Apply</button>
                            </div>
                        </div>
                    </div>

                    <a href="{{ url('/dashboard/laboratory?role=laboratory&section=inventory-transactions') }}" data-spa-nav="1" class="encode-btn">View <i class="ti ti-arrow-right"></i></a>
                </div>
            </div>

            <div class="inv-body" id="invChartBody">
                <div class="inv-ring-wrap">
                    <canvas id="labInventoryChart"></canvas>
                    <div class="inv-center">
                        <div class="inv-total" id="invTotalCount">0</div>
                        <div class="inv-sub-lbl">TRANSACTIONS</div>
                    </div>
                </div>
                <div class="inv-legend" id="labInventoryLegend">
                    <div class="inv-leg-item">
                        <span class="inv-swatch" style="background:#24a148;"></span>
                        <span><strong class="inv-leg-pct">0%</strong> <span class="inv-leg-name">Stock in</span> <span class="inv-leg-cnt">(0)</span></span>
                    </div>
                    <div class="inv-leg-item">
                        <span class="inv-swatch" style="background:#ef5b3c;"></span>
                        <span><strong class="inv-leg-pct">0%</strong> <span class="inv-leg-name">Stock out</span> <span class="inv-leg-cnt">(0)</span></span>
                    </div>
                    <div class="inv-leg-item">
                        <span class="inv-swatch" style="background:#f59e0b;"></span>
                        <span><strong class="inv-leg-pct">0%</strong> <span class="inv-leg-name">Adjustment</span> <span class="inv-leg-cnt">(0)</span></span>
                    </div>
                    <div class="inv-leg-item">
                        <span class="inv-swatch" style="background:#dc2626;"></span>
                        <span><strong class="inv-leg-pct">0%</strong> <span class="inv-leg-name">Damage</span> <span class="inv-leg-cnt">(0)</span></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== BARANGAY & RESIDENCY INSIGHTS ===== --}}
    <div class="brgy-row">
        {{-- Card 1: Opol vs Outside Opol Pie Chart --}}
        <div class="card brgy-card">
            <div class="panel-hd">
                <div>
                    <div class="tp-title">Patient Residency</div>
                    <div class="tp-sub">Opol residents vs outside Opol</div>
                </div>
                <span class="encode-btn" style="cursor:default;"><i class="ti ti-map-pin"></i> Residency</span>
            </div>

            <div class="brgy-body">
                <div class="inv-ring-wrap">
                    <canvas id="labResidencyChart"></canvas>
                    <div class="inv-center">
                        <div class="inv-total" id="residencyTotalCount">0</div>
                        <div class="inv-sub-lbl">PATIENTS</div>
                    </div>
                </div>
                <div class="inv-legend" id="labResidencyLegend">
                    <div class="inv-leg-item">
                        <span class="inv-swatch" style="background:#16a34a;"></span>
                        <span><strong class="inv-leg-pct">0%</strong> <span class="inv-leg-name">In Opol</span> <span class="inv-leg-cnt">(0)</span></span>
                    </div>
                    <div class="inv-leg-item">
                        <span class="inv-swatch" style="background:#3b82f6;"></span>
                        <span><strong class="inv-leg-pct">0%</strong> <span class="inv-leg-name">Outside Opol</span> <span class="inv-leg-cnt">(0)</span></span>
                    </div>
                </div>
            </div>

            <div class="brgy-foot">
                <div class="brgy-pill-stat">
                    <span class="brgy-pill-lbl"><i class="ti ti-home" style="color:#16a34a;"></i> In Opol</span>
                    <span class="brgy-pill-num" id="residencyOpolNum">0</span>
                </div>
                <div class="brgy-pill-stat">
                    <span class="brgy-pill-lbl"><i class="ti ti-compass" style="color:#3b82f6;"></i> Outside Opol</span>
                    <span class="brgy-pill-num" id="residencyOutsideNum">0</span>
                </div>
            </div>
        </div>

        {{-- Card 2: Patients by Barangay (Official + Other) Pie Chart --}}
        <div class="card brgy-card">
            <div class="panel-hd">
                <div>
                    <div class="tp-title">Patients by Barangay</div>
                    <div class="tp-sub" id="brgyInsightSub">Residents who visited the clinic per barangay</div>
                </div>
                <div class="inv-actions">
                    <button type="button" id="brgyFilterAll" class="inv-pill-btn active">All</button>
                    <button type="button" id="brgyFilterOfficial" class="inv-pill-btn">Opol (14)</button>
                    <button type="button" id="brgyFilterOther" class="inv-pill-btn">Other</button>
                </div>
            </div>

            <div class="brgy-body">
                <div class="inv-ring-wrap">
                    <canvas id="labBarangayChart"></canvas>
                    <div class="inv-center">
                        <div class="inv-total" id="brgyTotalCount">0</div>
                        <div class="inv-sub-lbl">PATIENTS</div>
                    </div>
                </div>
                <div class="brgy-list-scroll" id="labBarangayLegend">
                    <div style="text-align:center;color:var(--soft);font-size:12.5px;padding:30px 0;">Loading barangay data…</div>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
(function () {
    if (typeof window.apiFetch !== 'function' || typeof window.fetchDashboardData !== 'function') return;

    var INV_TX_API_URL = "{{ url('/laboratory/inventory-transactions') }}";
    var settled = false;
    var invSeq = 0;
    var WEEKDAY_OPTS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'];

    var rawRows = [];
    var rowsByDate = {};
    var rowsByWeekday = {};
    var chartInstance = null;
    var invChartInstance = null;
    var residencyChartInstance = null;
    var barangayChartInstance = null;

    var invSlices = buildInvSlices({});
    var invTotal = 0;

    var residencyData = { opol: 0, outside: 0 };
    var allBarangays = [];
    var brgyScope = 'all'; // 'all' | 'official' | 'other'

    var BRGY_PALETTE = [
        '#16a34a', '#2563eb', '#f59e0b', '#ef5b3c', '#8b5cf6',
        '#0d9488', '#ec4899', '#6366f1', '#84cc16', '#f97316',
        '#06b6d4', '#a855f7', '#10b981', '#e11d48', '#64748b'
    ];

    var selectedIdx = -1;
    var currentSelection = 'ALL';

    var METRICS = [
        { key: 'count',      label: 'Total Records' },
        { key: 'xray',       label: 'X-Ray' },
        { key: 'ultrasound', label: 'Ultrasound' },
        { key: 'laboratory', label: 'Laboratory' }
    ];

    function setText(id, value) {
        var el = document.getElementById(id);
        if (el) el.textContent = String(value == null ? '0' : value);
    }
    function escapeHtml(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
    }
    function pad2(n) { return n < 10 ? '0' + n : '' + n; }
    function toIsoDate(d) { return d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate()); }
    function fullDayName(short) {
        return ({ Mon: 'Monday', Tue: 'Tuesday', Wed: 'Wednesday', Thu: 'Thursday', Fri: 'Friday', Sat: 'Saturday', Sun: 'Sunday' })[short] || short;
    }
    function formatPrettyIso(iso) {
        var p = String(iso || '').split('-').map(Number);
        if (p.length !== 3 || isNaN(p[0])) return String(iso || '');
        return new Date(p[0], p[1] - 1, p[2]).toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
    }

    function loadScript(src) {
        return new Promise(function (resolve, reject) {
            var s = document.createElement('script');
            s.src = src; s.onload = resolve; s.onerror = reject;
            document.head.appendChild(s);
        });
    }
    function loadChartJs() {
        if (window.Chart) return Promise.resolve();
        return loadScript('https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.js');
    }

    // ---------- totals helpers ----------
    function emptyTotals() { var o = {}; METRICS.forEach(function (m) { o[m.key] = 0; }); return o; }
    function rowToTotals(row) { var o = emptyTotals(); METRICS.forEach(function (m) { o[m.key] = Number(row[m.key]) || 0; }); return o; }
    function allDaysTotals() {
        var o = emptyTotals();
        rawRows.forEach(function (r) { METRICS.forEach(function (m) { o[m.key] += Number(r[m.key]) || 0; }); });
        return o;
    }

    // ---------- bar chart ----------
    var GREEN = '#17b26a';

    var trackPlugin = {
        id: 'labBarTrack',
        beforeDatasetsDraw: function (chart) {
            var a = chart.chartArea, meta = chart.getDatasetMeta(0);
            if (!a || !meta) return;
            var ctx = chart.ctx;
            ctx.save();
            ctx.fillStyle = '#f3f5f7';
            meta.data.forEach(function (bar) {
                var x = bar.x, w = bar.width;
                ctx.beginPath();
                if (ctx.roundRect) ctx.roundRect(x - w / 2, a.top, w, a.bottom - a.top, 10); else ctx.rect(x - w / 2, a.top, w, a.bottom - a.top);
                ctx.fill();
            });
            ctx.restore();
        }
    };

    function rowTotal(r) {
        var c = Number(r.count);
        return c || ((Number(r.xray) || 0) + (Number(r.ultrasound) || 0) + (Number(r.laboratory) || 0));
    }
    function niceDate(iso) {
        var p = String(iso || '').split('-').map(Number);
        if (p.length !== 3 || isNaN(p[0])) return String(iso || '');
        return new Date(p[0], p[1] - 1, p[2]).toLocaleDateString(undefined, { weekday: 'long', month: 'short', day: 'numeric' });
    }

    function buildTrendChart(canvas) {
        var labels = rawRows.map(function (r) { return r.label || r.date; });
        return new Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: { labels: labels, datasets: [{
                label: 'Total Records',
                data: rawRows.map(rowTotal),
                backgroundColor: function (c) {
                    return (selectedIdx >= 0 && c.dataIndex !== selectedIdx) ? 'rgba(23,178,106,.35)' : GREEN;
                },
                hoverBackgroundColor: '#c9f0dc',
                hoverBorderColor: GREEN,
                hoverBorderWidth: 2,
                borderRadius: 10, borderSkipped: false,
                maxBarThickness: 46, categoryPercentage: 0.8, barPercentage: 0.85
            }] },
            options: {
                responsive: true, maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#fff', titleColor: '#1c2530', bodyColor: '#1c2530',
                        borderColor: '#e5e9ee', borderWidth: 1, padding: 12, cornerRadius: 10,
                        usePointStyle: true, boxPadding: 5,
                        titleFont: { family: 'Inter', weight: '600' }, bodyFont: { family: 'Inter', weight: '600' },
                        footerFont: { family: 'Inter', weight: '400' },
                        callbacks: {
                            title: function (items) { var r = rawRows[items[0].dataIndex]; return r ? niceDate(r.date) : items[0].label; },
                            label: function (c) { return ' ' + c.parsed.y.toLocaleString() + ' total records'; },
                            labelColor: function () { return { borderColor: GREEN, backgroundColor: GREEN, borderRadius: 6 }; },
                            labelPointStyle: function () { return { pointStyle: 'circle', rotation: 0 }; },
                            afterBody: function (items) {
                                var r = rawRows[items[0].dataIndex] || {};
                                return [
                                    'Laboratory: ' + (Number(r.laboratory) || 0),
                                    'Ultrasound: ' + (Number(r.ultrasound) || 0),
                                    'X-Ray: ' + (Number(r.xray) || 0)
                                ];
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true, grace: '20%',
                        ticks: { color: '#a3adb8', font: { size: 11, family: 'Inter' }, precision: 0, padding: 8 },
                        grid: { color: '#eef1f4', drawTicks: false }, border: { display: false }
                    },
                    x: {
                        ticks: { color: '#7b8794', font: { size: 11, family: 'Inter' }, padding: 8 },
                        grid: { display: false }, border: { display: false }
                    }
                }
            },
            plugins: [trackPlugin]
        });
    }

    // ---------- inventory transactions doughnut chart ----------
    var invTodayBtn = document.getElementById('invBtnToday');
    var invAllBtn = document.getElementById('invBtnAll');
    var invDateWrap = document.getElementById('invDateWrap');
    var invDateBtn = document.getElementById('invDateBtn');
    var invDateMenu = document.getElementById('invDateMenu');
    var invFromEl = document.getElementById('invDateFrom');
    var invToEl = document.getElementById('invDateTo');
    var invClearBtn = document.getElementById('invDateClear');
    var invApplyBtn = document.getElementById('invDateApply');
    var invChartBody = document.getElementById('invChartBody');

    function buildInvSlices(summary) {
        var s = summary || {};
        return [
            { label: 'Stock in',   count: Number(s.stock_in) || 0,    color: '#24a148' },
            { label: 'Stock out',  count: Number(s.stock_out) || 0,   color: '#ef5b3c' },
            { label: 'Adjustment', count: Number(s.adjustments) || 0, color: '#f59e0b' },
            { label: 'Damage',     count: Number(s.damages) || 0,     color: '#dc2626' }
        ];
    }

    function renderInventoryLegend() {
        var sliceSum = invSlices.reduce(function (acc, s) { return acc + s.count; }, 0);
        var centerNum = invTotal > 0 ? invTotal : sliceSum;
        setText('invTotalCount', centerNum.toLocaleString('en-US'));

        var legEl = document.getElementById('labInventoryLegend');
        if (!legEl) return;

        legEl.innerHTML = invSlices.map(function (s) {
            var pct = sliceSum > 0 ? Math.round((s.count / sliceSum) * 100) : 0;
            return '<div class="inv-leg-item">' +
                '<span class="inv-swatch" style="background:' + escapeHtml(s.color) + ';"></span>' +
                '<span><strong class="inv-leg-pct">' + pct + '%</strong> <span class="inv-leg-name">' + escapeHtml(s.label) + '</span> <span class="inv-leg-cnt">(' + s.count.toLocaleString('en-US') + ')</span></span>' +
            '</div>';
        }).join('');
    }

    function buildDoughnutChart(canvas, slices, unitText) {
        var sliceSum = slices.reduce(function (acc, s) { return acc + s.count; }, 0);
        var hasData = sliceSum > 0;

        return new Chart(canvas.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: slices.map(function (s) { return s.label; }),
                datasets: [{
                    data: hasData ? slices.map(function (s) { return s.count; }) : [1],
                    backgroundColor: hasData ? slices.map(function (s) { return s.color; }) : ['#edf0f3'],
                    borderColor: '#ffffff',
                    borderWidth: hasData ? 3 : 0,
                    hoverOffset: hasData ? 4 : 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '66%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        enabled: hasData,
                        backgroundColor: '#fff', titleColor: '#1c2530', bodyColor: '#1c2530',
                        borderColor: '#e5e9ee', borderWidth: 1, padding: 10, cornerRadius: 10,
                        callbacks: {
                            label: function (ctx) {
                                var ds = ctx.dataset.data || [];
                                var currentSum = ds.reduce(function (acc, v) { return acc + (Number(v) || 0); }, 0);
                                var val = Number(ctx.parsed) || 0;
                                var pct = currentSum > 0 ? Math.round((val / currentSum) * 100) : 0;
                                return ' ' + ctx.label + ': ' + val.toLocaleString('en-US') + ' ' + unitText + ' (' + pct + '%)';
                            }
                        }
                    }
                }
            }
        });
    }

    function updateDoughnutInstance(instance, slices) {
        if (!instance) return;
        var sliceSum = slices.reduce(function (acc, item) { return acc + item.count; }, 0);
        var hasData = sliceSum > 0;
        instance.data.labels = slices.map(function (item) { return item.label; });
        instance.data.datasets[0].data = hasData ? slices.map(function (item) { return item.count; }) : [1];
        instance.data.datasets[0].backgroundColor = hasData ? slices.map(function (item) { return item.color; }) : ['#edf0f3'];
        instance.data.datasets[0].borderWidth = hasData ? 3 : 0;
        instance.options.plugins.tooltip.enabled = hasData;
        try { instance.update(); } catch (e) { /* ignore */ }
    }

    function applyInventorySummary(summary) {
        var s = summary || {};
        invSlices = buildInvSlices(s);
        invTotal = Number(s.total) || 0;
        renderInventoryLegend();
        updateDoughnutInstance(invChartInstance, invSlices);
    }

    function updateInvRangeUi() {
        var from = invFromEl ? invFromEl.value : '';
        var to = invToEl ? invToEl.value : '';
        var today = toIsoDate(new Date());
        var isToday = (from === today && to === today);
        var isAll = (!from && !to);
        var isCustomRange = !isToday && !isAll;

        if (invTodayBtn) invTodayBtn.classList.toggle('active', isToday);
        if (invAllBtn) invAllBtn.classList.toggle('active', isAll);
        if (invDateBtn) invDateBtn.classList.toggle('has-range', isCustomRange);

        var labelText = 'Showing: All dates';
        if (isToday) {
            labelText = 'Showing: Today (' + formatPrettyIso(today) + ')';
        } else if (from && to) {
            labelText = (from === to)
                ? 'Showing: ' + formatPrettyIso(from)
                : 'Showing: ' + formatPrettyIso(from) + ' – ' + formatPrettyIso(to);
        } else if (from) {
            labelText = 'Showing: From ' + formatPrettyIso(from);
        } else if (to) {
            labelText = 'Showing: Until ' + formatPrettyIso(to);
        }
        setText('invRangeLabel', labelText);
    }

    function loadInventoryBreakdown() {
        var seq = ++invSeq;
        var params = ['page=1'];
        var from = invFromEl ? invFromEl.value : '';
        var to = invToEl ? invToEl.value : '';
        if (from) params.push('from=' + encodeURIComponent(from));
        if (to) params.push('to=' + encodeURIComponent(to));

        updateInvRangeUi();
        if (invChartBody) invChartBody.classList.add('loading');

        window.apiFetch(INV_TX_API_URL + '?' + params.join('&'), { method: 'GET' })
            .then(function (res) { return res.json(); })
            .then(function (json) {
                if (seq !== invSeq) return;
                if (json && json.summary) {
                    applyInventorySummary(json.summary);
                }
            })
            .catch(function () { /* keep current state */ })
            .finally(function () {
                if (seq === invSeq && invChartBody) invChartBody.classList.remove('loading');
            });
    }

    // ---------- Residency & Barangay Pie Charts ----------
    function getResidencySlices() {
        return [
            { label: 'In Opol',      count: Number(residencyData.opol) || 0,    color: '#16a34a' },
            { label: 'Outside Opol', count: Number(residencyData.outside) || 0, color: '#3b82f6' }
        ];
    }

    function renderResidencyInsights() {
        var slices = getResidencySlices();
        var total = slices[0].count + slices[1].count;

        setText('residencyTotalCount', total.toLocaleString('en-US'));
        setText('residencyOpolNum', slices[0].count.toLocaleString('en-US'));
        setText('residencyOutsideNum', slices[1].count.toLocaleString('en-US'));

        var legEl = document.getElementById('labResidencyLegend');
        if (legEl) {
            legEl.innerHTML = slices.map(function (s) {
                var pct = total > 0 ? Math.round((s.count / total) * 100) : 0;
                return '<div class="inv-leg-item">' +
                    '<span class="inv-swatch" style="background:' + escapeHtml(s.color) + ';"></span>' +
                    '<span><strong class="inv-leg-pct">' + pct + '%</strong> <span class="inv-leg-name">' + escapeHtml(s.label) + '</span> <span class="inv-leg-cnt">(' + s.count.toLocaleString('en-US') + ')</span></span>' +
                '</div>';
            }).join('');
        }

        updateDoughnutInstance(residencyChartInstance, slices);
    }

    function getFilteredBarangays() {
        var list;
        if (brgyScope === 'official') {
            list = allBarangays.filter(function (b) { return b.official; });
        } else if (brgyScope === 'other') {
            list = allBarangays.filter(function (b) { return !b.official; });
        } else {
            list = allBarangays.slice();
        }
        return list.sort(function (a, b) {
            if (b.count !== a.count) return b.count - a.count;
            return String(a.name).localeCompare(String(b.name));
        });
    }

    function getBarangaySlices() {
        var list = getFilteredBarangays();
        return list.map(function (b, idx) {
            return {
                label: b.name,
                count: b.count,
                color: b.isOtherAggregate ? '#64748b' : BRGY_PALETTE[idx % BRGY_PALETTE.length]
            };
        });
    }

    function renderBarangayInsights() {
        var list = getFilteredBarangays();
        var total = list.reduce(function (acc, b) { return acc + b.count; }, 0);
        setText('brgyTotalCount', total.toLocaleString('en-US'));

        var scopeLabel = brgyScope === 'official'
            ? list.length + ' official Opol barangays'
            : (brgyScope === 'other' ? list.length + ' outside / other barangays' : list.length + ' barangays (Opol & Other)');
        setText('brgyInsightSub', 'Across ' + scopeLabel);

        var legEl = document.getElementById('labBarangayLegend');
        if (legEl) {
            if (!list.length) {
                legEl.innerHTML = '<div style="text-align:center;color:var(--soft);font-size:12.5px;padding:30px 0;">No barangays found for this filter.</div>';
            } else {
                legEl.innerHTML = list.map(function (b, idx) {
                    var color = b.isOtherAggregate ? '#64748b' : BRGY_PALETTE[idx % BRGY_PALETTE.length];
                    var pct = total > 0 ? Math.round((b.count / total) * 100) : 0;
                    var otherBadge = !b.official ? '<span class="brgy-tag-other">Other</span>' : '';
                    var unitWord = b.count === 1 ? 'patient' : 'patients';
                    return '<div class="brgy-leg-row">' +
                        '<div class="brgy-leg-left">' +
                            '<span class="inv-swatch" style="background:' + escapeHtml(color) + ';"></span>' +
                            '<span class="brgy-leg-title" title="' + escapeHtml(b.name) + '">#' + (idx + 1) + ' ' + escapeHtml(b.name) + '</span>' +
                            otherBadge +
                        '</div>' +
                        '<div class="brgy-leg-right">' +
                            '<span class="brgy-leg-val">' + b.count.toLocaleString('en-US') + '</span>' +
                            '<span class="brgy-leg-pts">' + unitWord + '</span>' +
                            '<span class="brgy-leg-share">' + pct + '%</span>' +
                        '</div>' +
                    '</div>';
                }).join('');
            }
        }

        updateDoughnutInstance(barangayChartInstance, getBarangaySlices());
    }

    var brgyAllBtn = document.getElementById('brgyFilterAll');
    var brgyOfficialBtn = document.getElementById('brgyFilterOfficial');
    var brgyOtherBtn = document.getElementById('brgyFilterOther');

    function setBrgyScope(scope) {
        brgyScope = scope;
        if (brgyAllBtn) brgyAllBtn.classList.toggle('active', scope === 'all');
        if (brgyOfficialBtn) brgyOfficialBtn.classList.toggle('active', scope === 'official');
        if (brgyOtherBtn) brgyOtherBtn.classList.toggle('active', scope === 'other');
        renderBarangayInsights();
    }

    if (brgyAllBtn) brgyAllBtn.addEventListener('click', function () { setBrgyScope('all'); });
    if (brgyOfficialBtn) brgyOfficialBtn.addEventListener('click', function () { setBrgyScope('official'); });
    if (brgyOtherBtn) brgyOtherBtn.addEventListener('click', function () { setBrgyScope('other'); });

    function loadBarangayAndResidencyData() {
        var adminStatsReq = window.apiFetch("{{ url('/dashboard/data') }}?role=admin&section=statistics", { method: 'GET' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .catch(function () { return null; });

        var defaultStatsReq = window.fetchDashboardData('statistics')
            .catch(function () { return null; });

        var manageBrgyReq = window.apiFetch("{{ url('/api/barangays/manage') }}?per_page=200&page=1", { method: 'GET' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .catch(function () { return null; });

        var publicBrgyReq = window.apiFetch("{{ url('/api/barangays') }}", { method: 'GET' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .catch(function () { return null; });

        Promise.all([adminStatsReq, defaultStatsReq, manageBrgyReq, publicBrgyReq])
            .then(function (results) {
                var adminStats = results[0];
                var defaultStats = results[1];
                var manageBrgy = results[2];
                var publicBrgy = results[3];

                var statsData = (adminStats && adminStats.data)
                    ? adminStats.data
                    : ((defaultStats && defaultStats.data) ? defaultStats.data : {});

                var distList = Array.isArray(statsData.barangayDistribution) ? statsData.barangayDistribution : [];
                var countById = {};
                var countByName = {};
                distList.forEach(function (r) {
                    if (!r) return;
                    var cnt = Number(r.patient_count) || 0;
                    if (r.barangay_id != null) countById[String(r.barangay_id)] = cnt;
                    if (r.barangay_name) countByName[String(r.barangay_name).trim().toLowerCase()] = cnt;
                });

                var rawBrgyList = [];
                if (manageBrgy && Array.isArray(manageBrgy.data)) {
                    rawBrgyList = manageBrgy.data;
                } else if (publicBrgy && Array.isArray(publicBrgy.data)) {
                    rawBrgyList = publicBrgy.data;
                } else if (Array.isArray(publicBrgy)) {
                    rawBrgyList = publicBrgy;
                }

                var merged = [];
                var seenIds = {};

                rawBrgyList.forEach(function (b) {
                    if (!b) return;
                    var idStr = b.barangay_id != null ? String(b.barangay_id) : (b.id != null ? String(b.id) : '');
                    var nameStr = String(b.barangay_name || b.name || 'Unknown').trim();
                    var keyName = nameStr.toLowerCase();
                    var cnt = (idStr && countById[idStr] !== undefined)
                        ? countById[idStr]
                        : (countByName[keyName] !== undefined ? countByName[keyName] : (Number(b.patient_count) || 0));

                    if (idStr) seenIds[idStr] = true;
                    merged.push({
                        id: idStr || nameStr,
                        name: nameStr,
                        count: cnt,
                        official: b.is_official !== undefined ? !!b.is_official : true,
                        isOtherAggregate: false
                    });
                });

                distList.forEach(function (r) {
                    if (!r) return;
                    var idStr = r.barangay_id != null ? String(r.barangay_id) : '';
                    if (idStr && seenIds[idStr]) return;
                    var nameStr = String(r.barangay_name || 'Unknown').trim();
                    if (!idStr && merged.some(function (m) { return m.name.toLowerCase() === nameStr.toLowerCase(); })) return;
                    merged.push({
                        id: idStr || nameStr,
                        name: nameStr,
                        count: Number(r.patient_count) || 0,
                        official: !!r.is_official,
                        isOtherAggregate: false
                    });
                });

                var res = (statsData.residency && typeof statsData.residency === 'object') ? statsData.residency : {};
                var opolCount = Number(res.opol) || 0;
                var outsideCount = Number(res.outside) || 0;

                if (opolCount === 0 && outsideCount === 0 && merged.length > 0) {
                    merged.forEach(function (m) {
                        if (m.official) opolCount += m.count;
                        else outsideCount += m.count;
                    });
                }

                var listedOutsideSum = merged
                    .filter(function (m) { return !m.official; })
                    .reduce(function (acc, m) { return acc + m.count; }, 0);

                if (outsideCount > listedOutsideSum) {
                    merged.push({
                        id: 'other-outside-opol',
                        name: 'Other / Outside Opol',
                        count: outsideCount - listedOutsideSum,
                        official: false,
                        isOtherAggregate: true
                    });
                }

                allBarangays = merged;
                residencyData = { opol: opolCount, outside: outsideCount };

                renderResidencyInsights();
                renderBarangayInsights();
            })
            .catch(function () {
                renderResidencyInsights();
                renderBarangayInsights();
            });
    }

    function renderSelection() {
        var row, displayLabel, dropdownLabel, idx = -1;

        if (currentSelection === 'ALL') {
            row = allDaysTotals(); displayLabel = 'All Days (last 7 days)'; dropdownLabel = 'All Days';
        } else if (WEEKDAY_OPTS.indexOf(currentSelection) !== -1) {
            var wRow = rowsByWeekday[currentSelection];
            row = wRow ? rowToTotals(wRow) : emptyTotals();
            displayLabel = fullDayName(currentSelection) + (wRow ? ' (' + wRow.date + ')' : ' - no data in the last 7 days');
            dropdownLabel = fullDayName(currentSelection);
            if (wRow) idx = rawRows.indexOf(wRow);
        } else {
            var dRow = rowsByDate[currentSelection];
            row = dRow ? rowToTotals(dRow) : emptyTotals();
            var p = currentSelection.split('-').map(Number);
            displayLabel = new Date(p[0], p[1] - 1, p[2]).toLocaleDateString(undefined, { weekday: 'long', month: 'short', day: 'numeric' });
            dropdownLabel = 'Custom date';
            if (dRow) idx = rawRows.indexOf(dRow);
        }
        selectedIdx = idx;

        if (chartInstance) { try { chartInstance.update(); } catch (e) { /* ignore */ } }

        setText('labSelectedDayLabel', 'Showing: ' + displayLabel);
        METRICS.forEach(function (m) { setText('cs-' + m.key, row[m.key]); });
        setText('labDayDropdownLabel', dropdownLabel);

        document.querySelectorAll('#labDayDropdownMenu .dd-opt').forEach(function (b) {
            b.classList.toggle('active', b.getAttribute('data-day') === currentSelection);
        });
    }

    // ---------- dropdowns & popovers (day + inventory calendar) ----------
    var ddWrap = document.getElementById('labDayDropdownWrap');
    var ddBtn = document.getElementById('labDayDropdownBtn');

    function closePopovers() {
        if (ddWrap) ddWrap.classList.remove('open');
        if (invDateWrap) invDateWrap.classList.remove('open');
    }
    document.addEventListener('click', closePopovers);

    if (invTodayBtn) {
        invTodayBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            var today = toIsoDate(new Date());
            if (invFromEl) invFromEl.value = today;
            if (invToEl) invToEl.value = today;
            if (invDateWrap) invDateWrap.classList.remove('open');
            loadInventoryBreakdown();
        });
    }
    if (invAllBtn) {
        invAllBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            if (invFromEl) invFromEl.value = '';
            if (invToEl) invToEl.value = '';
            if (invDateWrap) invDateWrap.classList.remove('open');
            loadInventoryBreakdown();
        });
    }
    if (invDateWrap && invDateBtn) {
        invDateBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            var opening = !invDateWrap.classList.contains('open');
            closePopovers();
            invDateWrap.classList.toggle('open', opening);
        });
    }
    if (invDateMenu) {
        invDateMenu.addEventListener('click', function (e) {
            e.stopPropagation();
        });
    }
    if (invApplyBtn) {
        invApplyBtn.addEventListener('click', function () {
            loadInventoryBreakdown();
            if (invDateWrap) invDateWrap.classList.remove('open');
        });
    }
    if (invClearBtn) {
        invClearBtn.addEventListener('click', function () {
            if (invFromEl) invFromEl.value = '';
            if (invToEl) invToEl.value = '';
            loadInventoryBreakdown();
            if (invDateWrap) invDateWrap.classList.remove('open');
        });
    }

    if (ddWrap && ddBtn) {
        ddBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            var opening = !ddWrap.classList.contains('open');
            closePopovers();
            ddWrap.classList.toggle('open', opening);
        });
        ddWrap.querySelectorAll('.dd-opt').forEach(function (opt) {
            opt.addEventListener('click', function (e) {
                e.stopPropagation();
                currentSelection = opt.getAttribute('data-day');
                renderSelection();
                ddWrap.classList.remove('open');
            });
        });
    }

    // ---------- load data ----------
    loadInventoryBreakdown();
    loadBarangayAndResidencyData();

    // Fetch Laboratory Overview
    window.fetchDashboardData('overview')
        .then(function (payload) {
            settled = true;
            var data = payload && payload.data ? payload.data : {};
            var total = Number(data.total_records) || 0;
            var pending = Number(data.pending_results) || 0;
            var completed = Number(data.completed_results) || 0;

            setText('labMetricTotal', total);
            setText('labMetricPending', pending);
            setText('labMetricCompleted', completed);
            setText('labMetricDepartments', data.departments || 0);

            rawRows = Array.isArray(data.weekly_records) ? data.weekly_records : [];
            rowsByDate = {}; rowsByWeekday = {};
            rawRows.forEach(function (r) {
                if (!r || !r.date) return;
                rowsByDate[r.date] = r;
                var lbl = String(r.label || '').trim().toLowerCase();
                WEEKDAY_OPTS.forEach(function (w) { if (lbl.indexOf(w.toLowerCase()) === 0) rowsByWeekday[w] = r; });
            });

            renderSelection();

            loadChartJs().then(function () {
                var canvas = document.getElementById('labLineChart');
                if (canvas) {
                    try { chartInstance = buildTrendChart(canvas); } catch (e) { console.error('labDb: chart render failed', e); }
                }
                var invCanvas = document.getElementById('labInventoryChart');
                if (invCanvas) {
                    try { invChartInstance = buildDoughnutChart(invCanvas, invSlices, 'records'); } catch (e) { console.error('labDb: inventory chart failed', e); }
                }
                var resCanvas = document.getElementById('labResidencyChart');
                if (resCanvas) {
                    try { residencyChartInstance = buildDoughnutChart(resCanvas, getResidencySlices(), 'patients'); } catch (e) { console.error('labDb: residency chart failed', e); }
                }
                var brgyCanvas = document.getElementById('labBarangayChart');
                if (brgyCanvas) {
                    try { barangayChartInstance = buildDoughnutChart(brgyCanvas, getBarangaySlices(), 'patients'); } catch (e) { console.error('labDb: barangay chart failed', e); }
                }
                renderSelection();
            }).catch(function () { /* chart unavailable, numbers already rendered */ });
        })
        .catch(function () {
            settled = true;
            ['labMetricTotal', 'labMetricPending', 'labMetricCompleted'].forEach(function (id) { setText(id, 0); });
            setText('labMetricDepartments', 3);
            METRICS.forEach(function (m) { setText('cs-' + m.key, 0); });
        });

    setTimeout(function () {
        if (!settled) {
            ['labMetricTotal', 'labMetricPending', 'labMetricCompleted'].forEach(function (id) { setText(id, 0); });
            setText('labMetricDepartments', 3);
            METRICS.forEach(function (m) { setText('cs-' + m.key, 0); });
        }
    }, 8000);
})();
</script>