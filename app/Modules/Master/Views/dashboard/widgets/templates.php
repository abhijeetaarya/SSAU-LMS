<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<?php
$catColors = [
    'leads'        => ['bg' => 'primary',   'hex' => '#696cff'],
    'sales'        => ['bg' => 'success',   'hex' => '#28c76f'],
    'followups'    => ['bg' => 'warning',   'hex' => '#ff9f43'],
    'compliance'   => ['bg' => 'danger',    'hex' => '#ea5455'],
    'productivity' => ['bg' => 'info',      'hex' => '#03c3ec'],
    'vendor'       => ['bg' => 'secondary', 'hex' => '#a8aaae'],
];
$typeLabels = [
    'summary_card'           => 'Number Card',
    'table'                  => 'Data Table',
    'chart'                  => 'Chart',
    'sales_matrix'           => 'Sales Matrix',
    'preapproval_expiry'     => 'Expiry Tracker',
    'stc_expiry'             => 'Expiry Tracker',
    'rebate_expiry'          => 'Expiry Tracker',
    'pending_upload'         => 'Upload Tracker',
    'stale_leads_alert'      => 'Alert Widget',
    'my_wins_month'          => 'Stats Card',
    'my_day_action_queue'    => 'Action Queue',
    'vendor_lead_action_hub' => 'Action Hub',
    'sales_pipeline_card'    => 'Pipeline',
];
$widthLabels = [
    'col-md-3'  => 'Quarter',
    'col-md-4'  => 'One Third',
    'col-md-6'  => 'Half',
    'col-md-8'  => 'Two Thirds',
    'col-md-12' => 'Full Width',
];
?>

<style>
.tpl-page{max-width:1100px;margin:0 auto;}
.tpl-hero{text-align:center;padding:1.5rem 0 .5rem;margin-bottom:1rem;}
.tpl-hero h4{font-weight:700;margin-bottom:.25rem}
.tpl-hero p{color:var(--bs-secondary-color,#667085);font-size:.85rem;margin:0}

.tpl-cats{display:flex;flex-wrap:wrap;gap:6px;justify-content:center;margin-bottom:1.5rem;}
.tpl-cat-btn{
    font-size:.75rem;font-weight:600;padding:.3rem .75rem;border-radius:20px;
    border:1px solid var(--bs-border-color,#e5e7eb);background:var(--bs-card-bg,#fff);
    color:var(--bs-body-color);cursor:pointer;transition:all .2s;
}
.tpl-cat-btn:hover,.tpl-cat-btn.active{
    background:var(--bs-primary,#8c57ff);border-color:var(--bs-primary,#8c57ff);color:#fff;
    box-shadow:0 2px 8px rgba(var(--bs-primary-rgb,140,87,255),.25);
}

.tpl-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:14px;}

.tpl-card{
    background:var(--bs-card-bg,#fff);border:1px solid var(--bs-border-color,#e5e7eb);
    border-radius:12px;padding:1rem;cursor:pointer;transition:all .2s;position:relative;overflow:hidden;
}
.tpl-card:hover{
    border-color:var(--bs-primary,#8c57ff);
    box-shadow:0 6px 20px rgba(var(--bs-primary-rgb,140,87,255),.12);
    transform:translateY(-2px);
}
.tpl-card.adding{opacity:.5;pointer-events:none;}
.tpl-card.tpl-added{
    border-color:rgba(40,199,111,.7);
    box-shadow:0 0 0 1px rgba(40,199,111,.18), 0 8px 24px rgba(40,199,111,.10);
    background:linear-gradient(180deg, rgba(40,199,111,.05) 0%, var(--bs-card-bg,#fff) 38%);
}
.tpl-card.tpl-added:hover{
    border-color:rgba(40,199,111,.9);
    box-shadow:0 0 0 1px rgba(40,199,111,.22), 0 10px 28px rgba(40,199,111,.14);
}

.tpl-card-head{display:flex;align-items:flex-start;gap:.75rem;margin-bottom:.6rem;}
.tpl-ic{
    width:42px;height:42px;border-radius:10px;display:flex;align-items:center;justify-content:center;
    font-size:1rem;flex-shrink:0;
}
.tpl-title{font-size:.88rem;font-weight:700;margin:0;line-height:1.3;color:var(--bs-heading-color)}
.tpl-desc{font-size:.72rem;color:var(--bs-secondary-color,#667085);margin-top:2px;line-height:1.35;}

.tpl-meta{display:flex;gap:6px;flex-wrap:wrap;}
.tpl-tag{
    font-size:.62rem;font-weight:600;padding:2px 8px;border-radius:5px;
    text-transform:uppercase;letter-spacing:.3px;
}

.tpl-add-icon{
    position:absolute;right:12px;top:50%;transform:translateY(-50%);
    font-size:1.2rem;color:var(--bs-primary,#8c57ff);opacity:0;transition:opacity .2s;
}
.tpl-card:hover .tpl-add-icon{opacity:.7;}
.tpl-card.tpl-added .tpl-add-icon{opacity:.95;color:var(--bs-success,#28c76f);}

.tpl-added-badge{
    position:absolute;top:10px;right:10px;display:none;
    align-items:center;gap:6px;padding:4px 8px;border-radius:999px;
    font-size:.64rem;font-weight:700;letter-spacing:.2px;text-transform:uppercase;
    background:rgba(40,199,111,.12);color:#1f7a46;border:1px solid rgba(40,199,111,.28);
}
.tpl-card.tpl-added .tpl-added-badge{display:inline-flex;}

.tpl-empty{text-align:center;padding:3rem 1rem;color:var(--bs-secondary-color,#667085);}

.tpl-dash-select{max-width:280px;}

.tpl-or-divider{text-align:center;padding:1rem 0;position:relative;}
.tpl-or-divider::before{content:'';position:absolute;left:0;right:0;top:50%;height:1px;background:var(--bs-border-color,#e5e7eb);}
.tpl-or-divider span{background:var(--bs-body-bg,#f5f5f9);position:relative;padding:0 1rem;font-size:.78rem;color:var(--bs-secondary-color,#667085);font-weight:600;}

[data-bs-theme=dark] .tpl-card{background:var(--bs-body-bg,#28243d);border-color:var(--bs-gray-300,#686480);}
[data-bs-theme=dark] .tpl-cat-btn{background:var(--bs-body-bg,#28243d);border-color:var(--bs-gray-300,#686480);color:var(--bs-body-color);}
[data-bs-theme=dark] .tpl-or-divider span{background:var(--bs-body-bg,#2f2b43);}
</style>

<div class="container-xxl flex-grow-1 container-p-y">
<div class="tpl-page">

    <div id="templateToastWrap" class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1080;"></div>

    <div class="d-flex align-items-center justify-content-between mb-3">
        <a href="<?= site_url("master/dashboard-widgets?dashboard_id={$dashboardId}") ?>" class="btn btn-sm btn-outline-secondary waves-effect">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Widgets
        </a>
        <div class="d-flex align-items-center gap-2">
            <label class="form-label mb-0 fw-medium" style="font-size:.78rem;white-space:nowrap">Add to:</label>
            <select id="tplDashboard" class="form-select form-select-sm tpl-dash-select">
                <?php foreach ($dashboards as $d): ?>
                <option value="<?= $d['id'] ?>" <?= $d['id'] == $dashboardId ? 'selected' : '' ?>><?= esc($d['title']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <!-- Hero -->
    <div class="tpl-hero">
        <h4><i class="fa-solid fa-wand-magic-sparkles me-2 text-primary"></i>Widget Templates</h4>
        <p>Pick a ready-made widget and add it to your dashboard as a draft. This is the easiest path for non-technical admins.</p>
    </div>

    <!-- Category filter -->
    <div class="tpl-cats">
        <button class="tpl-cat-btn active" data-cat="all">All</button>
        <?php foreach ($categories as $catKey => $cat): ?>
        <button class="tpl-cat-btn" data-cat="<?= $catKey ?>">
            <i class="<?= esc($cat['icon']) ?> me-1"></i><?= esc($cat['label']) ?>
        </button>
        <?php endforeach; ?>
    </div>

    <!-- Template Grid -->
    <div class="tpl-grid" id="tplGrid">
        <?php foreach ($templates as $key => $tpl): ?>
        <?php
            $cat = $tpl['category'] ?? 'leads';
            $cc  = $catColors[$cat] ?? $catColors['leads'];
            $normalizedTitle = strtolower(trim((string) ($tpl['title'] ?? '')));
            $isAdded = !empty($dashboardTemplateStates[$dashboardId][$normalizedTitle]);
        ?>
        <div class="tpl-card<?= $isAdded ? ' tpl-added' : '' ?>" data-key="<?= $key ?>" data-cat="<?= esc($cat) ?>" data-title="<?= esc($normalizedTitle) ?>">
            <span class="tpl-added-badge"><i class="fa-solid fa-circle-check"></i> Already Added</span>
            <div class="tpl-card-head">
                <div class="tpl-ic bg-label-<?= $cc['bg'] ?>" style="color:<?= $cc['hex'] ?>">
                    <i class="<?= esc($tpl['icon'] ?? 'fa-solid fa-chart-bar') ?>"></i>
                </div>
                <div>
                    <p class="tpl-title"><?= esc($tpl['title']) ?></p>
                    <p class="tpl-desc"><?= esc($tpl['description'] ?? '') ?></p>
                </div>
            </div>
            <div class="tpl-meta">
                <span class="tpl-tag bg-label-<?= $cc['bg'] ?>"><?= esc($categories[$cat]['label'] ?? $cat) ?></span>
                <span class="tpl-tag bg-label-secondary"><?= esc($typeLabels[$tpl['widget_type']] ?? $tpl['widget_type']) ?></span>
                <span class="tpl-tag bg-label-dark"><?= esc($widthLabels[$tpl['width'] ?? 'col-md-4'] ?? $tpl['width']) ?></span>
            </div>
            <i class="fa-solid fa-circle-plus tpl-add-icon"></i>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if (empty($templates)): ?>
    <div class="tpl-empty">
        <i class="fa-solid fa-box-open fa-2x d-block mb-2 opacity-50"></i>
        <p class="small mb-0">No templates available.</p>
    </div>
    <?php endif; ?>

    <!-- Or build custom -->
    <div class="tpl-or-divider">
        <span>OR BUILD YOUR OWN</span>
    </div>
    <div class="text-center pb-3">
        <a href="<?= site_url("master/dashboard-widgets/create?dashboard_id={$dashboardId}") ?>" class="btn btn-outline-primary waves-effect">
            <i class="fa-solid fa-wrench me-1"></i> Use Advanced Builder
        </a>
    </div>

</div>
</div>

<script>
$(function(){
    const dashboardTemplateStates = <?= json_encode($dashboardTemplateStates ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    function showToast(message, type){
        const tone = type || 'success';
        const icon = tone === 'danger' ? 'triangle-exclamation' : 'circle-check';
        const toastId = 'toast_' + Date.now();
        $('#templateToastWrap').append(`
            <div id="${toastId}" class="toast align-items-center text-bg-${tone} border-0" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body"><i class="fa-solid fa-${icon} me-2"></i>${message}</div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>
        `);
        const toastEl = document.getElementById(toastId);
        const toast = bootstrap.Toast.getOrCreateInstance(toastEl, { delay: 2400 });
        toast.show();
        toastEl.addEventListener('hidden.bs.toast', function(){ $(toastEl).remove(); });
    }

    function updateAddedStates() {
        var dashId = String($('#tplDashboard').val() || '');
        var activeTitles = dashboardTemplateStates[dashId] || {};

        $('.tpl-card').each(function(){
            var $card = $(this);
            var title = String($card.data('title') || '');
            var isAdded = !!activeTitles[title];

            $card.toggleClass('tpl-added', isAdded);
            $card.attr('aria-disabled', isAdded ? 'true' : 'false');
            $card.find('.tpl-add-icon')
                .toggleClass('fa-circle-check text-success', isAdded)
                .toggleClass('fa-circle-plus text-primary', !isAdded);
        });
    }

    // Category filter
    $('.tpl-cat-btn').on('click', function(){
        $('.tpl-cat-btn').removeClass('active');
        $(this).addClass('active');
        var cat = $(this).data('cat');
        if(cat === 'all'){
            $('.tpl-card').show();
        } else {
            $('.tpl-card').hide();
            $(`.tpl-card[data-cat="${cat}"]`).show();
        }
    });

    $('#tplDashboard').on('change', function(){
        updateAddedStates();
    });

    // Add template
    $('.tpl-card').on('click', function(){
        var $card = $(this);
        if($card.hasClass('adding')) return;
        if($card.hasClass('tpl-added')){
            showToast('This widget is already active on the selected dashboard.', 'danger');
            return;
        }

        var key = $card.data('key');
        var dashId = $('#tplDashboard').val();

        $card.addClass('adding');

        $.ajax({
            url: '<?= site_url("master/dashboard-widgets/create-from-template") ?>',
            type: 'POST',
            data: { template_key: key, dashboard_id: dashId, [csrfName]: csrfHash },
            dataType: 'json',
            success: function(res){
                csrfHash = res.csrf_token_value;
                if(res.error === 'No'){
                    // Show success feedback
                    $card.css('borderColor','var(--bs-success)');
                    $card.find('.tpl-add-icon').removeClass('fa-circle-plus text-primary').addClass('fa-circle-check text-success').css('opacity','1');
                    showToast(res.message || 'Template widget created.');

                    setTimeout(function(){
                        $card.removeClass('adding');
                        $card.css('borderColor','');
                        $card.find('.tpl-add-icon').removeClass('fa-circle-check text-success').addClass('fa-circle-plus text-primary').css('opacity','');
                    }, 2000);
                } else {
                    $card.removeClass('adding');
                    showToast(res.message || 'Failed to create widget', 'danger');
                }
            },
            error: function(){
                $card.removeClass('adding');
                showToast('Network error', 'danger');
            }
        });
    });

    updateAddedStates();
});
</script>

<?php echo $this->endSection();?>
