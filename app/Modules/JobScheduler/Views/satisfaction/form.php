<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Customer Satisfaction</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body{font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;background:#eee;margin:0;padding:20px 0}
        .wrap{width:780px;margin:0 auto;max-width:95%}
        .pageinside{padding:0.5cm;border:5px #405473 double;box-sizing:border-box;height:auto;background:#fff}
        .pageinside>div{border:none!important}
        .card{box-shadow:0 0 0.3cm rgba(0,0,0,0.2);border:none;border-radius:0}
        .nowrap thead,.nowrap tbody,.nowrap tfoot,.nowrap tr,.nowrap td,.nowrap th{white-space:normal}
        .form-tbl{font-size:13px;color:#444;width:100%;border-collapse:collapse;border:1px solid #666;margin:0}
        .form-tbl td{padding:10px 5px;vertical-align:top;border-bottom:1px solid #666;line-height:20px;font-size:13px}
        .form-tbl ol,.form-tbl ul{margin-bottom:0;padding-left:20px}
        .form-tbl li{margin-bottom:4px}
        .inner-tbl{width:100%;border-collapse:collapse}
        .inner-tbl td{border:1px solid #666;padding:8px;text-align:center;vertical-align:top}
        textarea{width:100%;border:1px solid #ccc;border-radius:4px;padding:6px;font-size:13px;resize:vertical}
        .submit-bar{background:#f5f5f5;padding:12px;box-shadow:0 0 15px rgba(0,0,0,0.15);text-align:center;margin-top:0}
        .img-preview{max-width:100%;max-height:200px;display:block;margin:4px auto}
        .sig-preview{max-height:60px}

        /* Loading overlay */
        .loading-overlay{
            display:none;position:fixed;top:0;left:0;right:0;bottom:0;z-index:9999;
            background:rgba(255,255,255,.85);
            justify-content:center;align-items:center;flex-direction:column;gap:12px;
        }
        .loading-overlay.active{display:flex}
        .loading-overlay .spinner-border{width:3rem;height:3rem;color:#0d3b66}
        .loading-overlay p{font-size:.9rem;color:#475569;font-weight:600;margin:0}

        /* Responsive */
        @media(max-width:600px){
            body{padding:10px 0}
            .wrap{max-width:100%}
            .pageinside{padding:0.3cm}
            .form-tbl td{padding:8px 4px;font-size:12px;line-height:18px}
            .form-tbl ol,.form-tbl ul{padding-left:16px}
            .inner-tbl td{padding:6px 4px}
            .sig-row td{display:block!important;width:100%!important;padding:6px 4px!important}
            .header-strip{width:200px!important;height:auto!important}
            .header-logo{width:120px!important;height:auto!important}
        }
        @media(max-width:400px){
            .form-tbl td{font-size:11px}
            .inner-tbl td{font-size:11px}
        }
    </style>
</head>
<body>

<?php
$leadId      = (int)($lead['lead_id'] ?? 0);
$custName    = esc($lead['customer_name'] ?? '');
$address     = esc($lead['full_address'] ?? '');
$companyName = esc($appConfig->company_name ?? 'Start Solar Pty Ltd');
$companyAddr = esc(($appConfig->address ?? '7/21 Huntingdale Road') . ' ' . ($appConfig->suburb ?? 'BURWOOD') . ' ' . ($appConfig->state ?? 'VIC') . ' ' . ($appConfig->postcode ?? '3125'));
$companyPhone = esc($appConfig->phone_no ?? '1300 369 110');
$companyEmail = esc($appConfig->email ?? 'info@startsolar.com.au');
$companyWeb   = esc($appConfig->website ?? 'www.startsolar.com.au');
$baseUrl      = rtrim(site_url(), '/');
?>

<!-- Loading overlay -->
<div class="loading-overlay" id="loadingOverlay">
    <div class="spinner-border" role="status"></div>
    <p>Submitting your form...</p>
</div>

<div class="row">
    <div class="col-md-12 col-lg-12">
        <form id="customer_satisfaction_form" method="post">
        <input type="hidden" name="lead_id" value="<?= $leadId ?>">
        <div class="card wrap">
            <div class="card-body p-0">
                <div class="pageinside" style="overflow-x:auto;padding-top:30px">
                <div style="display:block;margin:auto;border:1px solid #666;">
                <table cellpadding="0" cellspacing="0" class="form-tbl nowrap">
                    <tbody>
                        <!-- Header: Strip + Logo -->
                        <tr>
                            <td style="padding:0;border-bottom:none">
                                <table style="width:100%">
                                    <tr>
                                        <td style="vertical-align:top"><img src="<?= base_url('public/assets/images/strip.png') ?>" class="header-strip" style="width:300px;height:89px"></td>
                                        <td style="vertical-align:top"><img src="<?= base_url('public/assets/images/logo.png') ?>" class="header-logo" style="display:block;margin:0 auto 15px;width:175px;height:60px"></td>
                                    </tr>
                                </table>
                            </td>
                        </tr>

                        <!-- Dear Customer -->
                        <tr>
                            <td style="color:#333">
                                <strong>Dear <?= $custName ?>,</strong><br><br>
                                We at <?= $companyName ?> hope you are satisfied with the solar system installation at your property <?= $address ?>. Our team has taken due care to complete the work in accordance with your signed contract and relevant compliance standards.<br>
                                By signing this form, you confirm that you have received system training and are satisfied with the installation.
                            </td>
                        </tr>

                        <!-- Handover Confirmation -->
                        <tr>
                            <td>
                                <strong>Handover Confirmation</strong><br>
                                I confirm that the installer has:
                                <ol>
                                    <li>Provided training on the operation and isolation of the solar system.</li>
                                    <li>Reviewed control setup, programming, alarms, and basic troubleshooting.</li>
                                    <li>Explained measures to optimise system efficiency.</li>
                                    <li>Confirmed that the system is connected to stable internet, and I understand my responsibility to ensure the inverter remains online for monitoring (not applicable if there is no internet at the property).</li>
                                    <li>Provided a demonstration of the monitoring app and how to check system performance.</li>
                                </ol>
                            </td>
                        </tr>

                        <!-- Customer Declaration -->
                        <tr>
                            <td>
                                <strong>Customer Declaration</strong><br>
                                By signing below, I confirm that:
                                <ul>
                                    <li>I am the owner (or authorised representative) of the property where the system has been installed.</li>
                                    <li>The installation has been completed to my satisfaction and in accordance with the agreed contract.</li>
                                    <li>I am happy to settle any outstanding balance payable to <?= $companyName ?>.</li>
                                    <li>I accept the installer's recommendations for system placement and configuration.</li>
                                </ul>
                            </td>
                        </tr>

                        <!-- Installation Details -->
                        <tr>
                            <td style="border-bottom:none">
                                <strong>Installation Details:</strong><br>
                                &bull; Inverter/Battery location: <textarea name="inverter_location" rows="3" class="cs-field" data-field="inverter_location"><?= esc($sat['inverter_location'] ?? '') ?></textarea>
                            </td>
                        </tr>

                        <!-- Panel Layout -->
                        <tr>
                            <td>
                                <table class="inner-tbl">
                                    <tr>
                                        <td style="width:50%;font-weight:600">Proposed panel layout</td>
                                        <td style="width:50%;font-weight:600">Revised panel layout</td>
                                    </tr>
                                    <tr>
                                        <td style="min-height:120px">
                                            <?php if ($panelLayout): ?>
                                            <img src="<?= esc($panelLayout) ?>" class="img-preview" alt="Panel Layout">
                                            <?php else: ?>
                                            <span class="text-muted" style="font-size:12px">No panel layout</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="min-height:120px" id="revisedLayoutCell">
                                            <?php if (!empty($sat['revised_panel_layout_url'])): ?>
                                            <img src="<?= esc($sat['revised_panel_layout_url']) ?>" class="img-preview" alt="Revised Layout">
                                            <?php endif; ?>
                                            <br>
                                            <a href="<?= site_url('customer-satisfaction/' . $encId . '/draw-panel') ?>" class="btn btn-sm btn-primary cs-link">Draw revised panel layout</a>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>

                        <!-- Signature -->
                        <tr>
                            <td>
                                <table style="width:100%">
                                    <tr class="sig-row">
                                        <td>Name: <?= $custName ?></td>
                                        <td>
                                            Signature:
                                            <?php if (!empty($sat['signature_url'])): ?>
                                            <br><img src="<?= esc($sat['signature_url']) ?>" class="sig-preview" alt="Signature">
                                            <?php endif; ?>
                                            <br><a href="<?= site_url('customer-satisfaction/' . $encId . '/signature') ?>" class="btn btn-sm btn-primary cs-link">Click to Sign</a>
                                        </td>
                                        <td>Date: <?= !empty($sat['signed_at']) ? date('d-M-Y', strtotime($sat['signed_at'])) : '' ?></td>
                                    </tr>
                                </table>
                            </td>
                        </tr>

                        <!-- Company Footer -->
                        <tr>
                            <td style="text-align:right;border-bottom:none">
                                <p style="font-size:13px;margin:0;color:#333;line-height:20px">
                                    <?= $companyName ?><br>
                                    <?= $companyAddr ?><br>
                                    <?= $companyPhone ?> | <a href="mailto:<?= $companyEmail ?>" style="color:#333"><?= $companyEmail ?></a> | <a href="https://<?= $companyWeb ?>" style="color:#333" target="_blank"><?= $companyWeb ?></a>
                                </p>
                            </td>
                        </tr>
                    </tbody>
                </table>
                </div>
                </div>

                <!-- Submit Bar -->
                <div class="submit-bar">
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane me-1"></i>Submit</button>
                </div>
            </div>
        </div>
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
var SITE = '<?= $baseUrl ?>';
var LEAD_ID = <?= $leadId ?>;

$(function(){
    // Save inverter_location before navigating to draw/sign pages
    $(document).on('click', '.cs-link', function(e){
        e.preventDefault();
        var url = $(this).attr('href');
        var loc = $('[name="inverter_location"]').val();
        if(loc !== ''){
            $.post(SITE+'/customer-satisfaction/save-field', {
                lead_id: LEAD_ID, field: 'inverter_location', value: loc
            }, function(){ window.location.href = url; });
        } else {
            window.location.href = url;
        }
    });

    // Submit form
    $('#customer_satisfaction_form').on('submit', function(e){
        e.preventDefault();
        var $btn = $(this).find('[type="submit"]');
        $btn.prop('disabled', true);
        $('#loadingOverlay').addClass('active');

        // Save field first
        var loc = $('[name="inverter_location"]').val();
        $.post(SITE+'/customer-satisfaction/save-field', {
            lead_id: LEAD_ID, field: 'inverter_location', value: loc
        }, function(){
            $.post(SITE+'/customer-satisfaction/submit', {lead_id: LEAD_ID}, function(r){
                if(r.error === 'No'){
                    window.location.href = SITE+'/customer-satisfaction/thanks';
                } else {
                    $('#loadingOverlay').removeClass('active');
                    $btn.prop('disabled', false);
                    alert(r.message || 'Error submitting form.');
                }
            }, 'json').fail(function(){
                $('#loadingOverlay').removeClass('active');
                $btn.prop('disabled', false);
                alert('Network error. Please try again.');
            });
        });
    });
});
</script>
</body>
</html>
