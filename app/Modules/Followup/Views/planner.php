<?= $this->extend('template/index'); ?>
<?= $this->section('content'); ?>

<div class="container-xxl py-3">
  <div class="card">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
      <div class="fw-semibold">Weekly Planner</div>
      <div class="d-flex gap-2">
        <button class="btn btn-sm btn-outline-secondary" id="prevWeek">← Prev</button>
        <button class="btn btn-sm btn-outline-secondary" id="thisWeek">This Week</button>
        <button class="btn btn-sm btn-outline-secondary" id="nextWeek">Next →</button>
      </div>
    </div>
    <div class="card-body" id="plannerWrap">
      <div class="text-muted small">Loading...</div>
    </div>
  </div>
</div>

<script>
(function(){
  const urlData = "<?= site_url('followup/planner/data'); ?>";

  let start = getWeekStart(new Date());

  function getWeekStart(d){
    const x = new Date(d);
    const day = x.getDay(); // 0 Sun..6 Sat
    const diff = (day === 0 ? -6 : 1 - day); // Monday start
    x.setDate(x.getDate() + diff);
    x.setHours(0,0,0,0);
    return x;
  }

  function fmtDate(d){
    return d.toISOString().slice(0,10);
  }

  function addDays(d, n){
    const x = new Date(d);
    x.setDate(x.getDate() + n);
    return x;
  }

  async function load(){
    const from = fmtDate(start);
    const to   = fmtDate(addDays(start, 6));

    const res = await fetch(urlData + `?from=${from}&to=${to}`).then(r=>r.json());
    const wrap = document.getElementById('plannerWrap');

    if(!res.ok){
      wrap.innerHTML = `<div class="text-danger">Failed</div>`;
      return;
    }

    const rows = res.rows || [];
    const byDay = {};
    rows.forEach(r=>{
      const d = r.next_action_date;
      if(!byDay[d]) byDay[d] = [];
      byDay[d].push(r);
    });

    // Desktop grid, mobile stacks
    const days = [...Array(7)].map((_,i)=>addDays(start,i));
    wrap.innerHTML = `
      <div class="row g-2">
        ${days.map(d=>{
          const k = fmtDate(d);
          const items = (byDay[k]||[]);
          return `
            <div class="col-12 col-md-6 col-lg-3">
              <div class="border rounded-3 p-2 h-100">
                <div class="fw-semibold mb-2">${k}</div>
                ${items.length ? items.map(it=>card(it)).join('') : `<div class="text-muted small">No tasks</div>`}
              </div>
            </div>
          `;
        }).join('')}
      </div>
    `;
  }

  function card(r){
    const name = r.company_name || r.customer_name || ('Lead #'+r.lead_id);
    const phone = r.mobile_no || r.phone_no || '';
    const t = r.next_action_time || '';
    const pr = parseInt(r.priority||2,10);
    const prTag = pr===1 ? 'bg-danger' : (pr===2 ? 'bg-secondary' : 'bg-light text-dark');
    return `
      <div class="border rounded-3 p-2 mb-2">
        <div class="d-flex justify-content-between">
          <div class="fw-semibold">${esc(name)}</div>
          <span class="badge ${prTag}">${pr===1?'High':(pr===2?'Normal':'Low')}</span>
        </div>
        <div class="text-muted small">${esc(phone)} • ${esc(t)}</div>
        <div class="small mt-1">${esc((r.remarks||'').slice(0,90))}</div>
      </div>
    `;
  }

  function esc(s){ return (s??'').toString().replace(/[&<>"']/g,m=>({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;' }[m])); }

  document.getElementById('prevWeek').addEventListener('click', ()=>{ start = addDays(start,-7); load(); });
  document.getElementById('nextWeek').addEventListener('click', ()=>{ start = addDays(start, 7); load(); });
  document.getElementById('thisWeek').addEventListener('click', ()=>{ start = getWeekStart(new Date()); load(); });

  load();
})();
</script>

<?= $this->endSection(); ?>
