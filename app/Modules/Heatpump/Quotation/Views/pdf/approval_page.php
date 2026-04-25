<?php $l = $lead; $s = $signature; ?>
<style>
.approval-box { border: 2px solid #2e7d32; border-radius: 8px; padding: 20px; margin: 40px auto; max-width: 500px; }
.approval-title { color: #2e7d32; font-size: 16px; font-weight: 700; text-align: center; margin-bottom: 15px; }
.sig-row { margin-bottom: 10px; font-size: 11px; }
.sig-label { font-weight: 600; color: #666; display: inline-block; width: 100px; }
.sig-image { border: 1px solid #ddd; padding: 5px; margin-top: 10px; }
</style>

<div class="approval-box">
    <div class="approval-title">✓ Quotation Approved</div>

    <div class="sig-row">
        <span class="sig-label">Customer:</span>
        <?= esc(($l['first_name'] ?? '') . ' ' . ($l['last_name'] ?? '')) ?>
    </div>
    <div class="sig-row">
        <span class="sig-label">Signed by:</span>
        <?= esc($s['name'] ?? '') ?>
    </div>
    <div class="sig-row">
        <span class="sig-label">Date:</span>
        <?= esc($s['date'] ?? date('Y-m-d H:i:s')) ?>
    </div>

    <?php if (! empty($s['image'])): ?>
    <div class="sig-image">
        <img src="<?= $s['image'] ?>" style="max-width:300px;max-height:100px" />
    </div>
    <?php endif; ?>
</div>
