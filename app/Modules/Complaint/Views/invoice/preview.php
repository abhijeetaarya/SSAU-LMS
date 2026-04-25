<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<?php $inv = $invoice; ?>

<div class="container-xxl flex-grow-1 container-p-y">
<div style="max-width:700px;margin:0 auto;">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0" style="font-size:1.05rem"><?= esc($title) ?></h5>
        <div class="d-flex gap-2">
            <a href="<?= site_url("complaint/invoice/download/{$inv['id']}") ?>" class="btn btn-sm btn-primary" style="border-radius:8px"><i class="fas fa-download me-1"></i>PDF</a>
            <button class="btn btn-sm btn-outline-primary" style="border-radius:8px" id="emailInvBtn"><i class="fas fa-envelope me-1"></i>Email</button>
            <a href="<?= site_url("complaint/warranty/{$inv['wid']}") ?>" class="btn btn-sm btn-outline-secondary" style="border-radius:8px"><i class="fas fa-arrow-left me-1"></i>Back</a>
        </div>
    </div>

    <div style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:32px;box-shadow:0 2px 12px rgba(0,0,0,.04)">
        <div class="d-flex justify-content-between mb-4">
            <div>
                <div style="font-size:1.3rem;font-weight:800;color:#1e293b">INVOICE</div>
                <div style="font-size:.84rem;color:#64748b">#<?= esc($inv['invoice_no'] ?? '') ?></div>
            </div>
            <div class="text-end">
                <div style="font-weight:600;font-size:.88rem"><?= esc($appConfig->company_name ?? '') ?></div>
                <div style="font-size:.76rem;color:#64748b"><?= esc($appConfig->address ?? '') ?></div>
                <div style="font-size:.76rem;color:#64748b"><?= esc($appConfig->email ?? '') ?></div>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-6">
                <div style="font-size:.7rem;font-weight:600;color:#94a3b8;text-transform:uppercase">Bill To</div>
                <div style="font-weight:600"><?= esc($inv['customer_name'] ?? '') ?></div>
                <div style="font-size:.82rem;color:#64748b"><?= esc(trim(($inv['address'] ?? '').' '.($inv['suburb'] ?? '').' '.($inv['state'] ?? '').' '.($inv['postcode'] ?? ''))) ?></div>
            </div>
            <div class="col-6 text-end">
                <div style="font-size:.7rem;font-weight:600;color:#94a3b8;text-transform:uppercase">Invoice Date</div>
                <div style="font-weight:600"><?= !empty($inv['invoice_date']) ? date('d M Y', strtotime($inv['invoice_date'])) : '-' ?></div>
                <div style="font-size:.78rem;color:#64748b;margin-top:4px">Ticket: <?= esc($inv['ticket_no'] ?? '') ?></div>
                <div style="font-size:.78rem;color:#64748b">Ref: <?= esc($inv['warranty_claim_ref_no'] ?? '-') ?></div>
            </div>
        </div>

        <table style="width:100%;border-collapse:collapse;margin-bottom:20px">
            <thead><tr style="border-bottom:2px solid #e5e7eb">
                <th style="text-align:left;padding:8px;font-size:.76rem;font-weight:700;color:#64748b;text-transform:uppercase">Description</th>
                <th style="text-align:right;padding:8px;font-size:.76rem;font-weight:700;color:#64748b;text-transform:uppercase">Amount</th>
            </tr></thead>
            <tbody>
                <tr style="border-bottom:1px solid #f1f5f9">
                    <td style="padding:10px 8px;font-size:.88rem">Warranty claim — <?= esc($inv['product_have_issue'] ?? 'Product issue') ?></td>
                    <td style="padding:10px 8px;text-align:right;font-size:.88rem">$<?= number_format((float)($inv['invoice_amount'] ?? 0), 2) ?></td>
                </tr>
                <tr style="border-bottom:1px solid #f1f5f9">
                    <td style="padding:8px;font-size:.84rem;color:#64748b">GST</td>
                    <td style="padding:8px;text-align:right;font-size:.84rem;color:#64748b">$<?= number_format((float)($inv['gst_amount'] ?? 0), 2) ?></td>
                </tr>
            </tbody>
            <tfoot><tr style="border-top:2px solid #1e293b">
                <td style="padding:10px 8px;font-weight:800;font-size:1rem">Total</td>
                <td style="padding:10px 8px;text-align:right;font-weight:800;font-size:1rem;color:var(--bs-primary,#8c57ff)">$<?= number_format((float)($inv['total_amount'] ?? 0), 2) ?></td>
            </tr></tfoot>
        </table>
    </div>

</div>
</div>

<script>
$('#emailInvBtn').on('click',function(){
    $.confirm({
        title:'Email Invoice',
        content:'<input type="email" name="to" class="form-control" placeholder="Recipient email">',
        buttons:{
            send:{text:'<i class="fas fa-paper-plane me-1"></i>Send',btnClass:'btn-primary',
                action:function(){
                    var to=this.$content.find('[name=to]').val().trim();
                    if(!to){$.alert('Email is required.');return false;}
                    appAjax({url:'<?= site_url("complaint/invoice/send-email") ?>',data:{invoice_id:<?= $inv['id'] ?>,to:to},
                        onSuccess:function(r){if(r.error==='No')show_success_alert('Sent',r.message);else showAjaxError('Error',r.message);}});
                }
            },cancel:{}
        }
    });
});
</script>

<?= $this->endSection() ?>
