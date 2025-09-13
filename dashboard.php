<?php
declare(strict_types=1);
require_once __DIR__ . '/partials/header.php';
require_once __DIR__ . '/lib/session.php';
require_login();
?>
<style>/* mobile spacing fixes */
@media (max-width: 576px){
  .card .row.g-2 > [class*="col-"] { margin-bottom: .5rem; }
  .d-grid > .btn { min-height: 44px; }            /* click target */
  .table-responsive { overflow-x: auto; }
  .table thead th, .table tbody td { white-space: nowrap; }
  .input-group .btn, .btn { font-size: .95rem; }
  .form-control, .form-select { font-size: .95rem; }
}
/* toast high z-index over modals & sticky */
#toast-container { position: fixed; top: 12px; right: 12px; z-index: 1085; }
</style>
<div class="py-3">
  <div class="d-flex align-items-center justify-content-between mb-2">
    <h4 class="mb-0">Dashboard</h4>
    <div>
      <button class="btn btn-sm btn-outline-primary" id="btn-refresh">Refresh</button>
    </div>
  </div>

  <!-- Top metric cards -->
  <div class="row g-3" id="metric-cards">
    <!-- User Info -->
    <div class="col-12 col-md-4">
      <div class="card h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between">
            <h5 class="card-title mb-1">User Info</h5>
            <a href="signup.php?edit=1" class="small">Edit</a>
          </div>
          <div class="text-muted small" id="user-line"></div>
          <hr>
          <div class="d-flex gap-3 small">
            <div><b>Goal:</b> <span id="user-goal">-</span></div>
            <div><b>Weight:</b> <span id="user-weight">-</span> kg</div>
            <div><b>Age:</b> <span id="user-age">-</span></div>
          </div>
        </div>
      </div>
    </div>

    <!-- BMR / TDEE with tooltips -->
    <div class="col-6 col-md-2">
      <div class="card h-100">
        <div class="card-body">
          <h6 class="card-title mb-1">
            BMR
            <i class="bi bi-info-circle" data-bs-toggle="tooltip" title="Basal Metabolic Rate: body's rest energy need"></i>
          </h6>
          <div class="fs-4" id="bmr">-</div>
          <div class="text-muted small">kcal/day</div>
        </div>
      </div>
    </div>
    <div class="col-6 col-md-2">
      <div class="card h-100">
        <div class="card-body">
          <h6 class="card-title mb-1">
            TDEE
            <i class="bi bi-info-circle" data-bs-toggle="tooltip" title="Total Daily Energy Expenditure: activity-adjusted calories"></i>
          </h6>
          <div class="fs-4" id="tdee">-</div>
          <div class="text-muted small">kcal/day</div>
        </div>
      </div>
    </div>

    <!-- Target / Consumed / Remaining -->
    <div class="col-12 col-md-4">
      <div class="card h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center">
            <h6 class="card-title mb-1">Target vs Today</h6>
            <div class="small text-muted"><b id="target">-</b> kcal</div>
          </div>
          <div class="small">
            Consumed: <b id="consumedCal">-</b> • Remaining: <b id="remainingCal">-</b>
          </div>
          <div class="progress mt-2" style="height:10px;">
            <div id="calProgress" class="progress-bar" role="progressbar" style="width:0%"></div>
          </div>
          <div class="mt-2 small">
            <span id="goalBadge" class="badge bg-secondary">—</span>
            <span class="ms-2 text-muted" id="projDelta">Δkg: —</span>
          </div>
          <div class="mt-2 small text-muted" id="macro-line">P: -g • C: -g • F: -g • Sugar: -g</div>
        </div>
      </div>
    </div>

    <!-- Recommended Protein / Sugar Budget -->
    <div class="col-12 col-md-4">
      <div class="card h-100">
        <div class="card-body">
          <h6 class="card-title mb-2">Daily Recommendations</h6>
          <div class="row g-2 small">
            <div class="col-6">
              <div class="border rounded p-2 h-100">
                <div class="text-muted">Protein</div>
                <div class="fs-5"><span id="recoProtein">-</span> g</div>
              </div>
            </div>
            <div class="col-6">
              <div class="border rounded p-2 h-100">
                <div class="text-muted">
                  Sugar
                  <i class="bi bi-info-circle" data-bs-toggle="tooltip" title="Dynamic sugar limit (~10% of target kcal)"></i>
                </div>
                <div class="fs-5"><span id="sugarBudget">-</span> g</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

  </div>

  <!-- Add Food (AI) -->
  <div class="card mt-3">
    <div class="card-body">
      <h6 class="card-title mb-2">Add Food (AI)</h6>
      <div class="row g-2">
        <div class="col-12 col-md-4">
          <input id="foodItem" class="form-control" placeholder="Item (e.g., Rice, Chicken curry)">
        </div>
        <div class="col-12 col-md-4">
          <input id="foodQty" class="form-control" placeholder="Quantity (e.g., 1 katori, 250ml, 2 small roti)">
        </div>
        <div class="col-12 col-md-3">
          <input id="foodDesc" class="form-control" placeholder="Optional description">
        </div>
        <div class="col-12 col-md-1 d-grid">
          <button class="btn btn-primary" id="btnAddFood">Add</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Bulk Add (AI) -->
  <div class="card mt-3">
    <div class="card-body">
      <h6 class="card-title mb-2">Bulk Add (AI)</h6>
      <div class="input-group">
        <input id="bulkLine" class="form-control" placeholder="e.g., 200g rice + aloo bhurta 1 katori + dal 40ml + 1 small roti">
        <button class="btn btn-outline-secondary" id="btnBulkAdd">Add All</button>
      </div>
      <div class="form-text">One line → multiple items; AI parses & estimates grams.</div>
    </div>
  </div>

  <!-- Ask AI: Can I eat this now? -->
  <div class="card mt-3">
    <div class="card-body">
      <h6 class="card-title mb-2">Ask AI</h6>
      <div class="row g-2">
        <div class="col-12 col-md-6">
          <input id="askItem" class="form-control" placeholder="Item">
        </div>
        <div class="col-12 col-md-4">
          <input id="askQty" class="form-control" placeholder="Quantity (optional)">
        </div>
        <div class="col-12 col-md-2 d-grid">
          <button class="btn btn-outline-primary" id="btnAskAi">Can I eat this now?</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Entries Table -->
  <div class="card mt-3">
    <div class="card-body">
      <div class="d-flex flex-wrap gap-2 align-items-end justify-content-between">
        <div class="d-flex gap-2 align-items-end">
          <div>
            <label class="form-label small mb-1">Search</label>
            <input id="q" class="form-control form-control-sm" placeholder="Search item...">
          </div>
          <div>
            <label class="form-label small mb-1">From</label>
            <input type="date" id="from" class="form-control form-control-sm">
          </div>
          <div>
            <label class="form-label small mb-1">To</label>
            <input type="date" id="to" class="form-control form-control-sm">
          </div>
          <div>
            <button class="btn btn-sm btn-secondary" id="btnFilter">Apply</button>
          </div>
        </div>
        <div>
          <button class="btn btn-sm btn-outline-info" id="btnTodayOnly">Today Only</button>
          <button class="btn btn-sm btn-outline-secondary" id="btnShowAll">Show All</button>
        </div>
      </div>

      <div class="table-responsive mt-3" style="max-height: 420px; overflow:auto;" id="scrollWrap">
        <table class="table table-sm align-middle">
          <thead class="table-light">
            <tr>
              <th>Date</th>
              <th>Time</th>
              <th>Item</th>
              <th class="text-end">Qty(g)</th>
              <th class="text-end">Calories</th>
              <th class="text-end">Protein</th>
              <th class="text-end">Carbs</th>
              <th class="text-end">Fats</th>
              <th class="text-end">Sugar</th>
              <th></th>
            </tr>
          </thead>
          <tbody id="tbRows"></tbody>
        </table>
        <div id="tableLoading" class="text-center py-2 small text-muted d-none">Loading...</div>
      </div>
    </div>
  </div>

</div>

<script>
/* =========================================================
   SweetAlert2 Toast + Request Guard + safeFetch (global)
   ========================================================= */
(function(){
  const ToastBase = (window.Swal ? window.Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 2600,
    timerProgressBar: true,
  }) : null);

  // Minimal toast API with console fallbacks
  window.Toast = {
    success: (msg)=> ToastBase ? ToastBase.fire({icon:'success', title: msg}) : console.log('✅', msg),
    error:   (msg)=> ToastBase ? ToastBase.fire({icon:'error',   title: msg}) : console.error('⛔', msg),
    warn:    (msg)=> ToastBase ? ToastBase.fire({icon:'warning', title: msg}) : console.warn('⚠️', msg),
    info:    (msg)=> ToastBase ? ToastBase.fire({icon:'info',    title: msg}) : console.log('ℹ️', msg),
  };

  // Prevent duplicate requests while in-flight
  window.withRequestGuard = async function(btn, fn){
    const target = btn || document.body;
    if (target.dataset.busy === '1') return; // ignore double click
    target.dataset.busy = '1';
    if (btn){
      btn.disabled = true;
      btn.setAttribute('aria-busy','true');
    }
    try{
      return await fn();
    } finally {
      target.dataset.busy = '0';
      if (btn){
        btn.disabled = false;
        btn.removeAttribute('aria-busy');
      }
    }
  };

  // Fetch with timeout to prevent stuck UI
  window.safeFetch = function(url, opts={}, ms=15000){
    const ctl = new AbortController();
    const t = setTimeout(()=>ctl.abort(), ms);
    const merged = Object.assign({}, opts, { signal: ctl.signal });
    return fetch(url, merged).finally(()=>clearTimeout(t));
  };
})();
</script>

<script>
(function(){
  // ===== Bootstrap tooltips =====
  var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
  tooltipTriggerList.map(function (tooltipTriggerEl) { return new bootstrap.Tooltip(tooltipTriggerEl) });

  // ===== Shorthand query =====
  const $ = s=>document.querySelector(s);

  // ===== Elements =====
  const userLine       = $('#user-line');
  const goalEl         = $('#user-goal');
  const weightEl       = $('#user-weight');
  const ageEl          = $('#user-age');
  const bmrEl          = $('#bmr');
  const tdeeEl         = $('#tdee');
  const targetEl       = $('#target');
  const consumedCalEl  = $('#consumedCal');
  const remainingCalEl = $('#remainingCal');
  const progressEl     = $('#calProgress');
  const macroLine      = $('#macro-line');
  const recoProteinEl  = $('#recoProtein');
  const sugarBudgetEl  = $('#sugarBudget');

  const goalBadge      = document.querySelector('#goalBadge');
  const projDeltaEl    = document.querySelector('#projDelta');

  // ===== Summary loader =====
  async function loadSummary(){
    try{
      const r = await safeFetch('api/dashboard_summary.php', { method:'GET' });
      const j = await r.json();
      if(j.error){ Toast.error('Auth error'); return; }

      // Δkg projection & goal color
      const net = (j.consumed?.calories ?? 0) - (j.target_calories ?? 0); // kcal
      const deltaKg = (net / 7700);
      const deltaStr = (deltaKg >= 0 ? '+' : '') + deltaKg.toFixed(3) + ' kg';
      if (projDeltaEl) projDeltaEl.textContent = 'Δkg: ' + deltaStr;

      const goal = (j.user?.goal || 'maintenance').toLowerCase();
      let color = 'bg-secondary', text = '—';
      const near = Math.abs(net) <= 100;

      if (goal === 'fat loss') {
        if (net > 0) { color='bg-danger';  text='Over target; expect gain ' + deltaStr; }
        else if (net < 0){ color='bg-success'; text='On track ' + deltaStr; }
        else { color='bg-success'; text='On plan ~0kg'; }
      }
      else if (goal === 'weight gain') {
        if (net > 0) { color='bg-success'; text='On track ' + deltaStr; }
        else if (net < 0){ color='bg-danger';  text='Under target ' + deltaStr; }
        else { color='bg-success'; text='On plan ~0kg'; }
      }
      else { // recomposition/maintenance/default
        if (near) { color='bg-success'; text='On plan ~0kg'; }
        else if (Math.abs(net) <= 250) { color='bg-warning'; text='Slight deviation ' + deltaStr; }
        else { color='bg-danger'; text = (net>0?'High surplus ':'High deficit ') + deltaStr; }
      }
      if (goalBadge){
        goalBadge.className = 'badge ' + color;
        goalBadge.textContent = text;
      }

      // Populate cards
      userLine.textContent       = (j.user?.full_name || '-') ;
      goalEl.textContent         = j.user?.goal || '-';
      weightEl.textContent       = j.user?.weight_kg ?? '-';
      ageEl.textContent          = j.user?.age ?? '-';

      bmrEl.textContent          = j.bmr ?? '-';
      tdeeEl.textContent         = j.tdee ?? '-';
      targetEl.textContent       = j.target_calories ?? '-';

      consumedCalEl.textContent  = j.consumed?.calories ?? 0;
      remainingCalEl.textContent = j.remaining_calories ?? 0;

      const pct = Math.min(100, Math.round(((j.consumed?.calories ?? 0) / Math.max(1,(j.target_calories ?? 1)))*100));
      progressEl.style.width = pct + '%';
      progressEl.className = 'progress-bar ' + (pct < 80 ? 'bg-success' : pct < 100 ? 'bg-warning' : 'bg-danger');

      macroLine.textContent     = `P: ${j.consumed?.protein_g ?? 0}g • C: ${j.consumed?.carbs_g ?? 0}g • F: ${j.consumed?.fats_g ?? 0}g • Sugar: ${j.consumed?.sugar_g ?? 0}g`;
      recoProteinEl.textContent = j.recommended_protein_g_per_day ?? '-';
      sugarBudgetEl.textContent = j.sugar_budget_g_per_day ?? '-';
    }catch(e){
      Toast.error('Failed to load summary');
    }
  }

  // ===== Add Food (guarded) =====
  $('#btnAddFood')?.addEventListener('click', (ev)=>{
    const btn = ev.currentTarget;
    withRequestGuard(btn, async ()=>{
      const item = $('#foodItem').value.trim();
      const quantity = $('#foodQty').value.trim();
      const description = $('#foodDesc').value.trim();
      if(!item){ Toast.warn('Enter item'); return; }

      try{
        const r = await safeFetch('api/add_entry_ai.php', {
          method:'POST',
          headers:{'Content-Type':'application/json'},
          body: JSON.stringify({ item, quantity, description })
        });
        const j = await r.json();
        if(j.ok){
          Toast.success('Saved');
          $('#foodItem').value=''; $('#foodQty').value=''; $('#foodDesc').value='';
          resetTable(); loadSummary();
        } else {
          Toast.error(j.error || 'Failed to add');
        }
      }catch(e){
        Toast.error('Network error');
      }
    });
  });

  // ===== Bulk Add (guarded) =====
  $('#btnBulkAdd')?.addEventListener('click', (ev)=>{
    const btn = ev.currentTarget;
    withRequestGuard(btn, async ()=>{
      const line = $('#bulkLine').value.trim();
      if(!line){ Toast.warn('Enter line'); return; }
      try{
        const r = await safeFetch('api/bulk_add_ai.php', {
          method:'POST',
          headers:{'Content-Type':'application/json'},
          body: JSON.stringify({ line })
        });
        const j = await r.json();
        if(j.ok){
          Toast.success(`Added ${j.count} item(s)`);
          $('#bulkLine').value='';
          resetTable(); loadSummary();
        } else {
          Toast.error(j.error || 'Bulk add failed');
        }
      }catch(e){
        Toast.error('Network error');
      }
    });
  });

  // ===== Ask AI (guarded) =====
  let askAiLoading=false;
  $('#btnAskAi')?.addEventListener('click', (ev)=>{
    const btn = ev.currentTarget;
    withRequestGuard(btn, async ()=>{
      askAiLoading = true;
      try{
        const item = $('#askItem').value.trim();
        const quantity = $('#askQty').value.trim();
        const r = await safeFetch('api/ai_advice.php', {
          method:'POST',
          headers:{'Content-Type':'application/json'},
          body: JSON.stringify({ item, quantity })
        });
        const j = await r.json();

        const title = j.recommendation==='yes' ? '✅ Yes'
                  : j.recommendation==='no' ? '⛔ No'
                  : '⚠️ Limit';

        Swal.fire({
          icon:'info', title,
          html:`<pre class="text-start mb-0" style="white-space:pre-wrap;">${JSON.stringify({
            recommendation: j.recommendation,
            reason: j.reason,
            suggested_amount: j.suggested_amount
          }, null, 2)}</pre>`
        });
      }catch(e){
        Swal.fire({icon:'error', title:'Error', text:'Network error'});
      } finally {
        askAiLoading=false;
      }
    });
  });

  // ===== Table / list with infinite scroll =====
  const tb    = $('#tbRows');
  const wrap  = $('#scrollWrap');
  const loader= $('#tableLoading');
  let page=1, hasMore=true, loading=false;
  let showTodayOnly = true; // Default to today only

  function rowHtml(r){
    return `
      <tr data-id="${r.id}">
        <td>${r.entry_date}</td>
        <td>${r.entry_time || '-'}</td>
        <td>${r.item}</td>
        <td class="text-end">${r.grams ?? 0}</td>
        <td class="text-end">${r.calories ?? 0}</td>
        <td class="text-end">${r.protein_g ?? 0}</td>
        <td class="text-end">${r.carbs_g ?? 0}</td>
        <td class="text-end">${r.fats_g ?? 0}</td>
        <td class="text-end">${r.sugar_g ?? 0}</td>
        <td class="text-end">
          <button class="btn btn-sm btn-outline-danger" data-del="${r.id}" title="Delete">&times;</button>
        </td>
      </tr>
    `;
  }

  async function loadPage(){
    if(!hasMore||loading) return;
    loading=true; loader?.classList.remove('d-none');

    try{
      const params = new URLSearchParams();
      params.set('page', page.toString());
      const q = $('#q')?.value.trim(); if(q) params.set('q', q);
      
      // If showing today only, set both from and to to today
      if(showTodayOnly) {
        const today = new Date().toISOString().split('T')[0];
        params.set('from', today);
        params.set('to', today);
      } else {
        const from = $('#from')?.value;   if(from) params.set('from', from);
        const to   = $('#to')?.value;     if(to) params.set('to', to);
      }

      const r = await safeFetch('api/list_entries.php?' + params.toString(), { method:'GET' });
      const j = await r.json();
      (j.data||[]).forEach(row=>{ tb.insertAdjacentHTML('beforeend', rowHtml(row)); });
      hasMore = !!j.has_more;
      page++;
    }catch(e){
      Toast.error('Failed to load entries');
    }finally{
      loader?.classList.add('d-none');
      loading=false;
    }
  }

  function resetTable(){
    page=1; hasMore=true; loading=false;
    if (tb) tb.innerHTML='';
  }

  // ===== Today Only / Show All buttons =====
  $('#btnTodayOnly')?.addEventListener('click', (ev)=>{
    const btn = ev.currentTarget;
    showTodayOnly = true;
    $('#btnTodayOnly').classList.add('active');
    $('#btnShowAll').classList.remove('active');
    withRequestGuard(btn, async ()=>{
      resetTable(); 
      await loadPage();
    });
  });

  $('#btnShowAll')?.addEventListener('click', (ev)=>{
    const btn = ev.currentTarget;
    showTodayOnly = false;
    $('#btnShowAll').classList.add('active');
    $('#btnTodayOnly').classList.remove('active');
    withRequestGuard(btn, async ()=>{
      resetTable(); 
      await loadPage();
    });
  });

  // ===== Filters & refresh (guarded) =====
  $('#btnFilter')?.addEventListener('click', (ev)=>{
    const btn = ev.currentTarget;
    showTodayOnly = false; // Custom filter means show all mode
    $('#btnShowAll').classList.add('active');
    $('#btnTodayOnly').classList.remove('active');
    withRequestGuard(btn, async ()=>{
      resetTable(); await loadPage();
    });
  });

  $('#btn-refresh')?.addEventListener('click', (ev)=>{
    const btn = ev.currentTarget;
    withRequestGuard(btn, async ()=>{
      await loadSummary(); resetTable(); await loadPage();
    });
  });

  // ===== Delete with SweetAlert2 confirmation + toast + guard =====
  tb?.addEventListener('click', async (e)=>{
    const id = e.target?.getAttribute?.('data-del');
    if(!id) return;

    const resp = await Swal.fire({
      title: 'Delete this entry?',
      text: 'This action cannot be undone.',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Yes, delete',
      cancelButtonText: 'Cancel',
      reverseButtons: true,
      focusCancel: true,
    });
    if(!resp.isConfirmed) return;

    await withRequestGuard(e.target, async ()=>{
      try{
        const r = await safeFetch('api/delete_entry.php?id='+encodeURIComponent(id), { method:'GET' });
        const j = await r.json();
        if(j.ok){
          e.target.closest('tr')?.remove();
          loadSummary();
          Toast.success('Deleted');
        } else {
          Toast.error(j.error || 'Delete failed');
        }
      }catch(err){
        Toast.error('Network error');
      }
    });
  });

  // ===== Infinite scroll =====
  wrap?.addEventListener('scroll', ()=>{
    const near = wrap.scrollTop + wrap.clientHeight >= wrap.scrollHeight - 40;
    if(near && !showTodayOnly) loadPage(); // Only infinite scroll in show all mode
  });

  // ===== Initial boot - Default to Today Only =====
  $('#btnTodayOnly').classList.add('active');
  loadSummary();
  loadPage();
})();
</script>

<style>
/* Optional: subtle busy indicator for buttons using aria-busy */
button[aria-busy="true"] {
  position: relative;
  pointer-events: none;
  opacity: .75;
}
button[aria-busy="true"]::after {
  content: '';
  position: absolute;
  right: .6rem;
  top: 50%;
  width: .9rem;
  height: .9rem;
  margin-top: -.45rem;
  border-radius: 50%;
  border: 2px solid currentColor;
  border-top-color: transparent;
  animation: spin .8s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }

/* Button active state styling */
.btn.active {
  background-color: var(--bs-primary);
  border-color: var(--bs-primary);
  color: white;
}
</style>

<?php require_once __DIR__ . '/partials/footer.php'; ?>