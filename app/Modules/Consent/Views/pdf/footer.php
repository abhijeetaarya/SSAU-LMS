<div style="font-size:10px;color:#6b7280;border-top:1px solid #e5e7eb;padding-top:6px;">
  Signed: <?= esc($inst['signed_at'] ?? '') ?> |
  IP: <?= esc($ip ?? '') ?> |
  Hash: <?= esc(substr($hash ?? '', 0, 16)) ?>… |
  Page {PAGENO} of {nbpg}
</div>