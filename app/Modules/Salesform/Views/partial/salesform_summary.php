<?php
$custName      = trim(($arInfo['first_name'] ?? '') . ' ' . ($arInfo['last_name'] ?? ''));
$repName       = $arInfo['sales_rep'] ?? '';
$sysType       = $arInfo['system_type'] ?? '';
$refNo         = $arInfo['ref_no'] ?? '';
$phone         = $arInfo['phone_no'] ?? $arInfo['mobile_no'] ?? '';
$email         = $arInfo['email'] ?? '';
$quotStatus    = $arInfo['quotation_status'] ?? '';
$quoteAccepted = ($quotStatus === 'approved') || !empty($arInfo['quotation_approved']);
$quoteDate     = !empty($arInfo['quotation_approved_date']) ? date_display($arInfo['quotation_approved_date']) : null;
$initials      = strtoupper(substr($arInfo['first_name'] ?? '', 0, 1) . substr($arInfo['last_name'] ?? '', 0, 1));
if(!$initials) $initials = '#';

$quotStatusLabel = match($quotStatus){
    'sent'=>'Sent','viewed'=>'Viewed','approved'=>'Approved','expired'=>'Expired',default=>'Draft',
};
$quotStatusCls = match($quotStatus){
    'sent'=>'sf-st-sent','viewed'=>'sf-st-viewed','approved'=>'sf-st-approved','expired'=>'sf-st-expired',default=>'sf-st-draft',
};

// Headlights data
$hl = [
    ['icon'=>'fa-file-invoice-dollar','label'=>'Quote',     'done'=>($arInfo['quotation_approved'] ?? 'No')==='Yes', 'date'=>$arInfo['quotation_approved_date'] ?? ''],
    ['icon'=>'fa-handshake',          'label'=>'Sale',      'done'=>!empty($arInfo['sale_date']),                    'date'=>$arInfo['sale_date'] ?? ''],
    ['icon'=>'fa-plug',               'label'=>'Grid App',  'done'=>!empty($arInfo['grid_applied_date']),            'date'=>$arInfo['grid_applied_date'] ?? ''],
    ['icon'=>'fa-bolt',               'label'=>'Grid OK',   'done'=>!empty($arInfo['grid_completed_date']),          'date'=>$arInfo['grid_completed_date'] ?? ''],
    ['icon'=>'fa-calendar-check',     'label'=>'Scheduled', 'done'=>!empty($arInfo['scheduled_install_date']),       'date'=>$arInfo['scheduled_install_date'] ?? ''],
    ['icon'=>'fa-solar-panel',        'label'=>'Installed', 'done'=>!empty($arInfo['installed_date']),                'date'=>$arInfo['installed_date'] ?? ''],
    ['icon'=>'fa-certificate',        'label'=>'STC',       'done'=>!empty($arInfo['stc_submitted_date'] ?? $arInfo['install_paper_rec_date'] ?? ''), 'date'=>$arInfo['stc_submitted_date'] ?? $arInfo['install_paper_rec_date'] ?? ''],
    ['icon'=>'fa-money-check-alt',    'label'=>'Paid',      'done'=>!empty($arInfo['thanku_doc_sent_date']),          'date'=>$arInfo['thanku_doc_sent_date'] ?? ''],
];
$hlDone = count(array_filter($hl, fn($h) => $h['done']));
$hlPct  = round(($hlDone / count($hl)) * 100);
$hlActiveIdx = -1;
foreach($hl as $i => $h){ if(!$h['done']){ $hlActiveIdx = $i; break; } }

$navIcons = [
    'customer_detail'             => ['fa-user','Customer'],
    'consent'                     => ['fa-file-signature','Consent'],
    'electricity_detail'          => ['fa-bolt','Electricity'],
    'system_specification'        => ['fa-solar-panel','System'],
    'installation_detail'         => ['fa-wrench','Install'],
    'payment_detail'              => ['fa-credit-card','Payment'],
    'sale_detail'                 => ['fa-handshake','Sale Details'],
    'pre_approval'                => ['fa-clipboard-check','Pre-Approval'],
    'supplier_installer_detail'   => ['fa-truck','Supplier/Installer'],
    'invoice_detail'              => ['fa-file-invoice-dollar','Invoices'],
    'pv_stc_detail'               => ['fa-sun','PV STC'],
    'bty_stc_detail'              => ['fa-battery-three-quarters','BTY STC'],
    'grid_connection'             => ['fa-plug','Grid'],
    'tasks'                       => ['fa-tasks','Tasks'],
    'remarks_for_all'             => ['fa-comments','Remarks'],
    'self_remarks'                => ['fa-comment','Self'],
    'ipp_remarks'                 => ['fa-comment-dots','IPP'],
    'managers_corner'             => ['fa-user-shield','Manager'],
    'document_reposetory'         => ['fa-folder-open','Docs'],
    'customer_complaint'          => ['fa-headset','Complaints'],
];
?>

<!-- Single compact sticky bar -->
<div class="sf-sticky-bar mb-2">

    <!-- Top row: customer + headlights combined -->
    <div class="sf-bar-top">
        <!-- Left: avatar + name -->
        <div class="sf-bar-left">
            <div class="sf-avatar-sm"><?= $initials ?></div>
            <div class="sf-bar-name"><?= esc($custName ?: 'Lead #' . $lead_id) ?></div>
            <span class="sf-bar-id">#<?= esc($refNo ?: $lead_id) ?></span>
            <?php if($quotStatus):?>
            <span class="sf-status-badge <?= $quotStatusCls ?>"><?= $quotStatusLabel ?></span>
            <?php endif;?>
        </div>

        <!-- View toggle + headlight dots -->
        <div class="sf-bar-hl">
            <button type="button" class="sf-view-toggle" id="sfViewToggle" data-bs-toggle="tooltip" data-bs-placement="bottom" title="Switch view mode">
                <i class="fas fa-columns"></i>
            </button>
            <?php foreach($hl as $i => $h):
                $cls = $h['done'] ? 'done' : ($i === $hlActiveIdx ? 'active' : '');
                $dt  = $h['done'] && !empty($h['date']) ? date('d M', strtotime($h['date'])) : '';
            ?>
            <span class="sf-dot <?= $cls ?>" data-bs-toggle="tooltip" data-bs-placement="bottom"
                  title="<?= esc($h['label']) ?><?= $dt ? ' — '.$dt : '' ?>">
                <i class="fas <?= $h['icon'] ?>"></i>
            </span>
            <?php endforeach; ?>
            <span class="sf-dot-pct"><?= $hlDone ?>/<?= count($hl) ?></span>
        </div>
    </div>

    <!-- Bottom row: nav pills -->
    <div class="sf-bar-nav">
        <?php foreach($navIcons as $secKey => $nav):
            if(!in_array($secKey, $sections ?? [], true)) continue;
        ?>
        <button type="button" class="sf-nav-pill" data-section-scroll="<?= $secKey ?>">
            <i class="fas <?= $nav[0] ?>"></i><span><?= $nav[1] ?></span>
        </button>
        <?php endforeach;?>
    </div>

</div>
