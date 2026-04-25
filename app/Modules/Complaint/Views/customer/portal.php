<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>Complaint Status - <?= esc($appConfig->company_name ?? '') ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<style>
body{background:#f8fafc;font-family:'Inter',-apple-system,sans-serif;margin:0;min-height:100vh;}
.cp-wrap{max-width:640px;margin:0 auto;padding:20px 16px 40px;}
.cp-logo{text-align:center;padding:16px 0;}
.cp-logo img{max-height:40px;}
.cp-card{background:#fff;border-radius:16px;box-shadow:0 4px 24px rgba(0,0,0,.06);overflow:hidden;margin-bottom:16px;}
.cp-head{padding:20px 24px;background:linear-gradient(135deg,#8c57ff,#6d28d9);color:#fff;text-align:center;}
.cp-head h2{font-size:1.2rem;font-weight:700;margin:0 0 4px;}
.cp-head p{font-size:.82rem;opacity:.8;margin:0;}
.cp-body{padding:20px 24px;}
.cp-info{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:16px;}
.cp-info-item{padding:8px 10px;background:#f9fafb;border-radius:8px;}
.cp-info-lbl{font-size:.65rem;font-weight:600;color:#94a3b8;text-transform:uppercase;letter-spacing:.3px;}
.cp-info-val{font-size:.84rem;font-weight:600;color:#1e293b;}
.cp-badge{display:inline-flex;align-items:center;gap:3px;padding:3px 10px;border-radius:50px;font-size:.7rem;font-weight:700;}
.cp-tl{position:relative;padding-left:24px;margin-bottom:16px;}
.cp-tl::before{content:'';position:absolute;left:10px;top:0;bottom:0;width:2px;background:#e5e7eb;}
.cp-tl-item{position:relative;margin-bottom:12px;}
.cp-tl-dot{position:absolute;left:-18px;top:4px;width:10px;height:10px;border-radius:50%;border:2px solid #fff;box-shadow:0 0 0 2px #d0d5dd;}
.cp-tl-dot.staff{background:#8c57ff;}
.cp-tl-dot.customer{background:#10b981;}
.cp-tl-bubble{padding:10px 12px;background:#f9fafb;border-radius:8px;}
.cp-tl-bubble.customer{background:#ecfdf5;border:1px solid #a7f3d0;}
.cp-tl-name{font-weight:700;font-size:.8rem;color:#1e293b;}
.cp-tl-date{font-size:.66rem;color:#94a3b8;}
.cp-tl-text{font-size:.82rem;color:#334155;margin-top:3px;white-space:pre-wrap;}
.cp-form textarea{border-radius:8px;font-size:.84rem;}
.cp-btn{padding:8px 20px;border-radius:8px;font-size:.82rem;font-weight:600;border:none;cursor:pointer;background:#8c57ff;color:#fff;transition:all .15s;}
.cp-btn:hover{box-shadow:0 4px 12px rgba(140,87,255,.25);}
.cp-stars{display:flex;gap:4px;justify-content:center;margin-bottom:10px;}
.cp-star{font-size:1.5rem;cursor:pointer;color:#e5e7eb;transition:color .15s;}
.cp-star.active{color:#f59e0b;}
.cp-star:hover{color:#f59e0b;}
.cp-footer{text-align:center;padding:16px 0;font-size:.7rem;color:#94a3b8;}
@media(max-width:420px){.cp-info{grid-template-columns:1fr;}}
</style>
</head>
<body>
<?php $t = $ticket; ?>
<div class="cp-wrap">
    <div class="cp-logo">
        <?php if(!empty($appConfig->logo_url)):?>
        <img src="<?= esc($appConfig->logo_url) ?>" alt="<?= esc($appConfig->company_name ?? '') ?>">
        <?php else:?>
        <div style="font-weight:700;font-size:1.1rem;color:#1e293b"><?= esc($appConfig->company_name ?? '') ?></div>
        <?php endif;?>
    </div>

    <div class="cp-card">
        <div class="cp-head">
            <h2>Complaint Status</h2>
            <p>Ticket #<?= esc($t['ticket_no'] ?? '') ?></p>
        </div>
        <div class="cp-body">
            <div class="cp-info">
                <div class="cp-info-item"><div class="cp-info-lbl">Status</div><div class="cp-info-val"><span class="cp-badge" style="background:<?= esc($t['status_color'] ?? '#64748b') ?>20;color:<?= esc($t['status_color'] ?? '#64748b') ?>"><?= esc($t['status_name'] ?? '-') ?></span></div></div>
                <div class="cp-info-item"><div class="cp-info-lbl">Priority</div><div class="cp-info-val"><?= esc($t['priority'] ?? '-') ?></div></div>
                <div class="cp-info-item"><div class="cp-info-lbl">Purpose</div><div class="cp-info-val"><?= esc($t['purpose_name'] ?? '-') ?></div></div>
                <div class="cp-info-item"><div class="cp-info-lbl">Created</div><div class="cp-info-val"><?= !empty($t['added_on']) ? date('d M Y', strtotime($t['added_on'])) : '-' ?></div></div>
            </div>
            <?php if(!empty($t['remarks'])):?>
            <div style="padding:10px;background:#f9fafb;border-radius:8px;font-size:.84rem;margin-bottom:16px;white-space:pre-wrap"><?= esc($t['remarks']) ?></div>
            <?php endif;?>

            <!-- Conversation -->
            <?php if(!empty($feedback)):?>
            <div style="font-size:.82rem;font-weight:700;color:#1e293b;margin-bottom:8px">Updates</div>
            <div class="cp-tl">
                <?php foreach($feedback as $f):
                    $isCust = (int)($f['is_customer'] ?? 0);
                ?>
                <div class="cp-tl-item">
                    <div class="cp-tl-dot <?= $isCust ? 'customer' : 'staff' ?>"></div>
                    <div class="cp-tl-bubble <?= $isCust ? 'customer' : '' ?>">
                        <div class="d-flex justify-content-between">
                            <span class="cp-tl-name"><?= esc($f['_name'] ?? 'Staff') ?></span>
                            <span class="cp-tl-date"><?= !empty($f['added_on']) ? date('d M, h:i A', strtotime($f['added_on'])) : '' ?></span>
                        </div>
                        <div class="cp-tl-text"><?= esc($f['remarks'] ?? '') ?></div>
                    </div>
                </div>
                <?php endforeach;?>
            </div>
            <?php endif;?>

            <!-- Files -->
            <?php if(!empty($files)):?>
            <div style="font-size:.82rem;font-weight:700;color:#1e293b;margin-bottom:6px">Documents</div>
            <?php foreach($files as $f):?>
            <a href="<?= esc($f['fileurl']) ?>" target="_blank" style="display:flex;align-items:center;gap:6px;padding:6px 10px;background:#f9fafb;border-radius:6px;margin-bottom:4px;text-decoration:none;color:#1d4ed8;font-size:.8rem">
                <i class="fas fa-paperclip"></i><?= esc($f['filename']) ?>
            </a>
            <?php endforeach;?>
            <?php endif;?>

            <!-- Add Comment (if not closed) -->
            <?php if(!$isClosed):?>
            <div class="cp-form mt-3" style="padding:12px;background:#f9fafb;border-radius:8px">
                <div style="font-size:.82rem;font-weight:700;color:#1e293b;margin-bottom:6px">Add a Comment</div>
                <input type="text" id="custName" class="form-control form-control-sm mb-2" placeholder="Your name" style="border-radius:6px;font-size:.82rem" value="<?= esc($t['customer_name'] ?? '') ?>">
                <textarea id="custComment" class="form-control mb-2" rows="2" placeholder="Your message..."></textarea>
                <div class="mb-2"><input type="file" id="custFile" class="form-control form-control-sm" style="font-size:.78rem;border-radius:6px"></div>
                <button class="cp-btn" id="submitComment"><i class="fas fa-paper-plane me-1"></i>Submit</button>
            </div>
            <?php endif;?>

            <!-- CSAT (if closed and not already submitted) -->
            <?php if($isClosed && empty($csat)):?>
            <div class="mt-3 text-center" style="padding:16px;background:#f9fafb;border-radius:8px">
                <div style="font-size:.88rem;font-weight:700;color:#1e293b;margin-bottom:8px">How was your experience?</div>
                <div class="cp-stars" id="csatStars">
                    <?php for($i=1;$i<=5;$i++):?><i class="fas fa-star cp-star" data-val="<?= $i ?>"></i><?php endfor;?>
                </div>
                <textarea id="csatComment" class="form-control mb-2" rows="2" placeholder="Additional feedback (optional)" style="border-radius:8px;font-size:.82rem"></textarea>
                <button class="cp-btn" id="submitCsat"><i class="fas fa-check me-1"></i>Submit Feedback</button>
            </div>
            <?php elseif(!empty($csat)):?>
            <div class="mt-3 text-center" style="padding:12px;background:#ecfdf5;border-radius:8px;font-size:.84rem;color:#065f46">
                <i class="fas fa-check-circle me-1"></i>Thank you for your feedback! You rated <?= (int)$csat['rating'] ?>/5 stars.
            </div>
            <?php endif;?>
        </div>
    </div>

    <div class="cp-footer">
        <?= esc($appConfig->company_name ?? '') ?><br>
        <?= esc($appConfig->address ?? '') ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
var enc = '<?= esc($encryptedId) ?>';
// Submit comment
document.getElementById('submitComment')?.addEventListener('click', function(){
    var comment = document.getElementById('custComment').value.trim();
    var name = document.getElementById('custName').value.trim();
    if(!comment){alert('Please enter a comment.');return;}
    var fd = new FormData();
    fd.append('comment', comment);fd.append('name', name || 'Customer');
    fetch('/complaint-portal/'+enc+'/comment',{method:'POST',body:fd})
        .then(r=>r.json()).then(function(res){
            if(res.error==='No'){alert('Comment submitted!');location.reload();}else{alert(res.message);}
        });
    // Upload file if selected
    var file = document.getElementById('custFile').files[0];
    if(file){
        var fd2 = new FormData();fd2.append('file', file);
        fetch('/complaint-portal/'+enc+'/upload',{method:'POST',body:fd2});
    }
});
// CSAT
var csatRating = 0;
document.querySelectorAll('.cp-star').forEach(function(star){
    star.addEventListener('click', function(){
        csatRating = parseInt(this.dataset.val);
        document.querySelectorAll('.cp-star').forEach(function(s,i){
            s.classList.toggle('active', i < csatRating);
        });
    });
});
document.getElementById('submitCsat')?.addEventListener('click', function(){
    if(!csatRating){alert('Please select a rating.');return;}
    var fd = new FormData();
    fd.append('rating', csatRating);
    fd.append('comment', document.getElementById('csatComment').value);
    fetch('/complaint-portal/'+enc+'/csat',{method:'POST',body:fd})
        .then(r=>r.json()).then(function(res){
            if(res.error==='No'){alert('Thank you!');location.reload();}else{alert(res.message);}
        });
});
</script>
</body>
</html>
