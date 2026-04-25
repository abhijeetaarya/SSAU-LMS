<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<title>Quotation Expired</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<style>body{background:#f1f5f9;font-family:'Inter',-apple-system,sans-serif;}</style>
</head>
<body>
<div style="max-width:480px;margin:60px auto;padding:16px;text-align:center;">
    <div style="background:#fff;border-radius:16px;box-shadow:0 2px 12px rgba(0,0,0,.08);padding:40px 32px;">
        <div style="width:64px;height:64px;border-radius:50%;background:#fef3f2;color:#b42318;display:inline-flex;align-items:center;justify-content:center;font-size:1.5rem;margin-bottom:16px">
            <i class="far fa-clock"></i>
        </div>
        <h2 style="font-size:1.4rem;font-weight:700;color:#101828;margin-bottom:8px">Quotation Expired</h2>
        <p style="color:#667085;font-size:.9rem;line-height:1.6">
            This quotation <strong><?= esc($arLeadInfo['quotation_no'] ?? '') ?></strong> for
            <strong><?= esc($arLeadInfo['customer_name'] ?? '') ?></strong>
            expired on <strong><?= esc($expiryDate ?? '') ?></strong>.
        </p>
        <div class="d-grid gap-2 mt-4">
            <button class="btn btn-primary" id="requestReopen" style="border-radius:8px;padding:12px">
                <i class="fas fa-redo me-1"></i> Request Updated Quote
            </button>
            <?php if(!empty($appConfig->phone_no)):?>
            <a href="tel:<?= esc($appConfig->phone_no) ?>" class="btn btn-outline-secondary" style="border-radius:8px">
                <i class="fas fa-phone me-1"></i> Call <?= esc($appConfig->phone_no) ?>
            </a>
            <?php endif;?>
        </div>
    </div>
</div>
<script>
document.getElementById('requestReopen').addEventListener('click',function(){
    this.disabled=true;this.innerHTML='<span class="spinner-border spinner-border-sm me-1"></span>Requesting...';
    var btn=this;
    fetch('<?= site_url("customer/approval/" . $encryptedId . "/reopen") ?>',{method:'POST'})
    .then(function(r){return r.json();}).then(function(res){
        btn.outerHTML='<div class="alert alert-success" style="border-radius:8px"><i class="fas fa-check me-1"></i>'+res.message+'</div>';
    });
});
</script>
</body>
</html>
