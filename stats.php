<?php
declare(strict_types=1);
require_once __DIR__ . '/partials/header.php';
require_once __DIR__ . '/lib/session.php';
require_login();
?>

<div class="py-3">
  <div class="d-flex align-items-center justify-content-between mb-3">
    <h4 class="mb-0">Stats Dashboard</h4>
    <button class="btn btn-sm btn-outline-primary" onclick="location.reload()">Refresh</button>
  </div>

  <!-- Updated Summary Cards -->
  <div class="row g-3" id="summaryCards">
    <div class="col-6 col-md-3">
      <div class="card h-100">
        <div class="card-body">
          <div class="text-muted small" id="weeklyLabel">Weekly weight change</div>
          <div class="fs-4"><span id="weekKg">Loading...</span> kg</div>
          <div class="small text-muted">7-day period</div>
        </div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card h-100">
        <div class="card-body">
          <div class="text-muted small" id="todayLabel">Today projected change</div>
          <div class="fs-4"><span id="todayKg">Loading...</span> kg</div>
          <div class="small text-muted">From net calories</div>
        </div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card h-100">
        <div class="card-body">
          <div class="text-muted small" id="monthlyLabel">Monthly weight change</div>
          <div class="fs-4"><span id="monthlyKg">Loading...</span> kg</div>
          <div class="small text-muted">30-day projection</div>
        </div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card h-100">
        <div class="card-body">
          <div class="text-muted small">Avg calories/day</div>
          <div class="fs-4"><span id="avgCal">Loading...</span> kcal</div>
          <div class="small text-muted">Recent average</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Daily Summary Table -->
  <div class="card mt-3">
    <div class="card-body">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="mb-0">Daily Summary</h6>
        <div>
          <button class="btn btn-sm btn-outline-info" id="btnTodayOnly">Today Only</button>
          <button class="btn btn-sm btn-outline-secondary" id="btnShowAll">Show All</button>
        </div>
      </div>

      <div class="table-responsive" style="max-height: 460px; overflow:auto;" id="wrap">
        <table class="table table-sm align-middle">
          <thead class="table-light">
            <tr>
              <th>Date</th>
              <th class="text-end">Total Qty(g)</th>
              <th class="text-end">Consumed</th>
              <th class="text-end">Burned</th>
              <th class="text-end">Net</th>
              <th class="text-end">Δkg</th>
              <th class="text-end">Protein</th>
              <th class="text-end">Carbs</th>
              <th class="text-end">Fats</th>
              <th class="text-end">Sugar</th>
              <th class="text-end">Items</th>
            </tr>
          </thead>
          <tbody id="tb"></tbody>
        </table>
        <div id="loading" class="text-center py-2 small text-muted d-none">Loading...</div>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
  "use strict";

  // ---------- DOM helpers ----------
  const $  = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

  // Value <span> nodes inside the fs-4 line
  const weekKg      = $('#weekKg');
  const todayKg     = $('#todayKg');
  const monthlyKg   = $('#monthlyKg');
  const avgCal      = $('#avgCal');

  // Label lines above values
  const weeklyLabel = $('#weeklyLabel');
  const todayLabel  = $('#todayLabel');
  const monthlyLabel= $('#monthlyLabel');

  // Table/infinite-scroll elements
  const tb      = $('#tb');
  const wrap    = $('#wrap');
  const loading = $('#loading');

  // Filter buttons
  const btnTodayOnly = $('#btnTodayOnly');
  const btnShowAll   = $('#btnShowAll');

  // ---------- State ----------
  let page = 1;
  let hasMore = true;
  let busy = false;
  let showTodayOnly = true;

  // ---------- Utils ----------
  // Subline helper: the descriptive small line is the *next sibling* after the fs-4 wrapper.
  function setSublineFromValueEl(valueEl, text) {
    const sub = valueEl?.parentElement?.nextElementSibling;
    if (sub) sub.textContent = text;
  }

  function isoDateOnly(d = new Date()) {
    return new Date(d.getTime() - d.getTimezoneOffset() * 60000)
      .toISOString()
      .split('T')[0];
  }

  function daysAgoIso(n) {
    const d = new Date(Date.now() - n * 24 * 60 * 60 * 1000);
    return isoDateOnly(d);
  }

  function formatDeltaKg(deltaKg) {
    const n = Number(deltaKg) || 0;
    return (n >= 0 ? '+' : '') + n;
  }

  function getNetClass(net) {
    const n = Number(net) || 0;
    if (Math.abs(n) <= 100) return 'text-success';
    if (Math.abs(n) <= 300) return 'text-warning';
    return n > 0 ? 'text-danger' : 'text-info';
  }

  function getDeltaClass(dkg) {
    const n = Math.abs(Number(dkg) || 0);
    if (n <= 0.05) return 'text-success';
    if (n <= 0.15) return 'text-warning';
    return 'text-danger';
  }

  function row(r) {
    const netClass   = getNetClass(r.net_calories);
    const deltaClass = getDeltaClass(r.projected_delta_kg);

    // Ensure safe fallback values
    const safe = (v, f='') => (v ?? f);

    return `
      <tr>
        <td><strong>${safe(r.entry_date, '')}</strong></td>
        <td class="text-end">${safe(r.total_grams, 0)}</td>
        <td class="text-end"><strong>${safe(r.total_calories, 0)}</strong></td>
        <td class="text-end text-muted">${safe(r.daily_burn, 0)}</td>
        <td class="text-end ${netClass}"><strong>${(Number(r.net_calories)||0) >= 0 ? '+' : ''}${safe(r.net_calories, 0)}</strong></td>
        <td class="text-end ${deltaClass}"><strong>${formatDeltaKg(r.projected_delta_kg)}</strong></td>
        <td class="text-end">${safe(r.total_protein, 0)}g</td>
        <td class="text-end">${safe(r.total_carbs, 0)}g</td>
        <td class="text-end">${safe(r.total_fats, 0)}g</td>
        <td class="text-end">${safe(r.total_sugar, 0)}g</td>
        <td class="text-end"><span class="badge bg-secondary">${safe(r.entry_count, 0)}</span></td>
      </tr>
    `;
  }

  async function fetchJson(url, opts = {}) {
    const ctrl = new AbortController();
    const t = setTimeout(() => ctrl.abort(), 15000); // 15s timeout
    try {
      const res = await fetch(url, { signal: ctrl.signal, ...opts });
      if (!res.ok) {
        throw new Error(`HTTP ${res.status}`);
      }
      return await res.json();
    } finally {
      clearTimeout(t);
    }
  }

  // ---------- Summary loader ----------
  async function loadSummary() {
    const today = isoDateOnly();
    const weekAgo = daysAgoIso(6);

    try {
      const j = await fetchJson(`api/stats_summary.php?day=${today}&from=${weekAgo}&to=${today}`);

      if (j?.error) {
        console.error('Auth/API error:', j.error);
        setErrorOnSummary();
        return;
      }

      // Labels
      if (weeklyLabel && j?.weekly?.label) weeklyLabel.textContent = j.weekly.label;
      if (todayLabel  && j?.today?.label)  todayLabel.textContent  = j.today.label;
      if (monthlyLabel&& j?.monthly?.label)monthlyLabel.textContent= j.monthly.label;

      // Weekly card
      if (weekKg) {
        const weeklyText = j?.weekly?.estimated_delta_kg ?? '0';
        const weeklyDays = j?.weekly?.period_days ?? 0;
        weekKg.textContent = weeklyText;
        setSublineFromValueEl(weekKg, `${weeklyDays}-day period`);
      }

      // Today card
      if (todayKg) {
        const todayText = j?.today?.projected_delta_kg ?? '0';
        const todayNet  = j?.today?.net_calories ?? 0;
        todayKg.textContent = todayText;
        setSublineFromValueEl(todayKg, `Net: ${todayNet} kcal`);
      }

      // Monthly card
      if (monthlyKg) {
        const monthlyText = j?.monthly?.estimated_delta_kg ?? '0';
        const monthlyDays = j?.monthly?.period_days ?? 0;
        monthlyKg.textContent = monthlyText;
        setSublineFromValueEl(monthlyKg, `${monthlyDays}-day projection`);
      }

      // Avg cal card
      if (avgCal) {
        const avgText   = j?.averages?.avg_calories_per_day ?? '0';
        const totalDays = j?.averages?.total_days_tracked ?? 0;
        avgCal.textContent = avgText;
        setSublineFromValueEl(avgCal, `${totalDays} days tracked`);
      }
    } catch (e) {
      console.error('Failed to load summary:', e);
      setErrorOnSummary();
    }
  }

  function setErrorOnSummary() {
    if (weekKg)    weekKg.textContent    = 'Error';
    if (todayKg)   todayKg.textContent   = 'Error';
    if (monthlyKg) monthlyKg.textContent = 'Error';
    if (avgCal)    avgCal.textContent    = 'Error';
  }

  // ---------- Daily table loader ----------
  async function loadPage() {
    if (!hasMore || busy) return;
    busy = true;
    loading?.classList.remove('d-none');

    try {
      const params = new URLSearchParams();
      params.set('page', String(page));

      const today = isoDateOnly();
      if (showTodayOnly) {
        params.set('from', today);
        params.set('to', today);
      } else {
        const monthAgo = daysAgoIso(29);
        params.set('from', monthAgo);
        params.set('to', today);
      }

      const j = await fetchJson('api/stats_daily_summary.php?' + params.toString());

      if (j?.error) {
        console.error('API Error:', j.error);
        return;
      }

      const data = Array.isArray(j?.data) ? j.data : [];
      for (const dayData of data) {
        tb?.insertAdjacentHTML('beforeend', row(dayData));
      }

      hasMore = Boolean(j?.has_more);
      page++;
    } catch (e) {
      console.error('Failed to load daily summaries:', e);
    } finally {
      loading?.classList.add('d-none');
      busy = false;
    }
  }

  function resetTable() {
    page = 1;
    hasMore = true;
    busy = false;
    if (tb) tb.innerHTML = '';
  }

  // ---------- Button handlers ----------
  btnTodayOnly?.addEventListener('click', async () => {
    showTodayOnly = true;
    btnTodayOnly.classList.add('active');
    btnShowAll?.classList.remove('active');
    resetTable();
    await loadPage();
  });

  btnShowAll?.addEventListener('click', async () => {
    showTodayOnly = false;
    btnShowAll.classList.add('active');
    btnTodayOnly?.classList.remove('active');
    resetTable();
    await loadPage();
  });

  // ---------- Infinite scroll ----------
  wrap?.addEventListener('scroll', () => {
    // Only auto-paginate in "Show All" mode
    if (!showTodayOnly && (wrap.scrollTop + wrap.clientHeight >= wrap.scrollHeight - 40)) {
      loadPage();
    }
  });

  // ---------- Init ----------
  // Default state: Today Only active
  btnTodayOnly?.classList.add('active');

  // Kick-off
  loadSummary();
  resetTable();
  loadPage();
})();
</script>
<style>
.btn.active {
  background-color: var(--bs-primary);
  border-color: var(--bs-primary);
  color: white;
}
</style>

<?php require_once __DIR__ . '/partials/footer.php'; ?>