<style>
*{box-sizing:border-box}
body{font-family:'Inter',-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;background:#f1f5f9;color:#1e293b;margin:0}

/* ── Navbar ── */
.js-nav{background:#fff!important;border-bottom:1px solid #e2e8f0;position:sticky;top:0;z-index:100}
.js-nav .navbar-brand{font-size:.95rem;font-weight:800;color:#1e293b;gap:10px}
.js-nav .navbar-brand img{height:34px;border-radius:8px}
.js-nav .nav-link{font-size:.82rem;color:#64748b;border-radius:8px;padding:7px 14px;transition:all .15s;font-weight:500}
.js-nav .nav-link:hover{color:#1e293b;background:#f1f5f9}
.js-nav .nav-link.active{color:#0d3b66;background:#e8f0f8;font-weight:700}

/* ── Filter Bar ── */
.js-filter{
    font-size:.74rem;font-weight:600;
    border:1.5px solid #e2e8f0;background:#fff;color:#64748b;
    border-radius:20px;padding:5px 14px;transition:all .2s;
    white-space:nowrap;
}
.js-filter:hover{border-color:#f5a623;color:#f5a623;transform:translateY(-1px)}
.js-filter.active{background:linear-gradient(135deg,#f5a623,#e6951a);border-color:#e6951a;color:#fff;box-shadow:0 2px 8px rgba(245,166,35,.25)}

/* ── Table ── */
.js-table{font-size:.8rem;width:100%}
.js-table thead th{
    font-size:.68rem;text-transform:uppercase;letter-spacing:.04em;
    color:#64748b;background:#f8fafc;font-weight:700;
    padding:10px 10px;border-bottom:2px solid #e2e8f0;white-space:nowrap;
}
.js-table tbody td{padding:10px;border-bottom:1px solid #f1f5f9;vertical-align:middle}
.js-table tbody tr{transition:background .12s}
.js-table tbody tr:hover td{background:#f8fafc}

/* ── Action Buttons ── */
.btn-xs{font-size:.7rem;padding:4px 8px;border-radius:6px;line-height:1}

/* ── Job Detail Sections ── */
.jd-section{margin-bottom:1.25rem}
.jd-section-title{
    font-size:.72rem;text-transform:uppercase;letter-spacing:.05em;
    color:#0d3b66;font-weight:700;margin-bottom:.5rem;
    display:flex;align-items:center;gap:6px;
}
.jd-field{margin-bottom:.5rem}
.jd-field-label{font-size:.68rem;color:#94a3b8;margin-bottom:1px;font-weight:500;text-transform:uppercase;letter-spacing:.3px}
.jd-field-value{font-size:.85rem;font-weight:600;color:#1e293b}

/* ── Products ── */
.jd-product{display:flex;gap:10px;align-items:center;padding:10px 0;border-bottom:1px solid #f1f5f9}
.jd-product:last-child{border-bottom:none}
.jd-product-icon{
    width:36px;height:36px;border-radius:10px;
    display:flex;align-items:center;justify-content:center;
    font-size:.85rem;flex-shrink:0;
}

/* ── Documents ── */
.jd-doc{
    display:flex;align-items:center;gap:8px;padding:8px 12px;
    background:#f8fafc;border-radius:8px;margin-bottom:4px;
    font-size:.78rem;transition:background .12s;text-decoration:none;color:#1e293b;
}
.jd-doc:hover{background:#fff7e6;color:#0d3b66}
.jd-doc i{color:#64748b;font-size:.7rem}

/* ── Badges ── */
.badge{font-weight:600;letter-spacing:.02em}
.badge.bg-label-secondary{background:rgba(108,117,125,.1)!important;color:#64748b}

/* ── Cards ── */
.card{border:none;border-radius:14px;box-shadow:0 1px 8px rgba(0,0,0,.04)}

/* ── Modals ── */
.modal-content{border-radius:14px;border:none;box-shadow:0 10px 40px rgba(0,0,0,.12)}
.modal-header{border-bottom:1px solid #f1f5f9;padding:12px 18px}
.modal-title{font-size:.9rem;font-weight:700}
.modal-body{padding:16px 18px}
.modal-footer{border-top:1px solid #f1f5f9;padding:10px 18px}

/* ── Empty State ── */
.js-empty{text-align:center;padding:40px 20px;color:#94a3b8}
.js-empty i{font-size:2.5rem;opacity:.2;display:block;margin-bottom:10px}

/* ── Mobile Cards (used below 768px for table replacement) ── */
.js-mobile-card{
    background:#fff;border-radius:12px;border:1px solid #f1f5f9;
    padding:14px;margin-bottom:8px;
    box-shadow:0 1px 4px rgba(0,0,0,.03);
}
.js-mobile-card .mc-top{display:flex;justify-content:space-between;align-items:start;margin-bottom:8px}
.js-mobile-card .mc-name{font-weight:700;font-size:.88rem;color:#1e293b}
.js-mobile-card .mc-addr{font-size:.72rem;color:#64748b;margin-top:2px}
.js-mobile-card .mc-meta{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:8px}
.js-mobile-card .mc-actions{display:flex;gap:4px;flex-wrap:wrap;padding-top:8px;border-top:1px solid #f1f5f9}

/* ── Responsive ── */
@media(max-width:991.98px){
    .js-filter{font-size:.7rem;padding:4px 10px}
}
@media(max-width:767.98px){
    body{font-size:14px}
    .js-nav .navbar-brand{font-size:.85rem}
    .js-nav .nav-link{font-size:.78rem;padding:6px 10px}
    .js-table{font-size:.72rem}
    .js-table thead th{font-size:.62rem;padding:8px 6px}
    .js-table tbody td{padding:7px 6px}
    .btn-xs{font-size:.65rem;padding:3px 6px}
    .modal-dialog{margin:10px}
}
@media(max-width:575.98px){
    .container-fluid{padding-left:10px!important;padding-right:10px!important}
    .js-filter{font-size:.65rem;padding:3px 8px}
}
</style>
