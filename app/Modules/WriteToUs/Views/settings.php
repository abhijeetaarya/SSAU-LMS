<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>
<div class="container-xxl flex-grow-1 container-p-y">
<div style="margin:0 auto;">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div><h5 class="fw-bold mb-0" style="font-size:1.05rem"><?= esc($title) ?></h5></div>
        <a href="<?= site_url('write-to-us/board') ?>" class="btn btn-sm btn-outline-secondary" style="border-radius:8px"><i class="fas fa-arrow-left me-1"></i>Board</a>
    </div>
    <div class="row g-3">
        <div class="col-md-6">
            <div style="border:1px solid var(--bs-primary-border-subtle);border-radius:10px;overflow:hidden">
                <div style="padding:10px 16px;background:var(--bs-primary);color:#fff;font-weight:700;font-size:.84rem"><i class="fas fa-tags me-2"></i>Pipeline Labels</div>
                <div style="padding:12px">
                    <?php foreach($labels as $l): ?>
                    <div class="d-flex align-items-center justify-content-between" style="padding:5px 8px;background:var(--bs-gray-50);border-radius:6px;margin-bottom:4px">
                        <div class="d-flex align-items:center gap-2"><div style="width:10px;height:10px;border-radius:3px;background:<?= esc($l['color']) ?>"></div><span style="font-size:.82rem;font-weight:600"><?= esc($l['label_name']) ?></span><?php if((int)$l['is_closed']):?><span style="font-size:.58rem;padding:1px 4px;border-radius:3px;background:#f1f5f9;color:#64748b">Closed</span><?php endif;?></div>
                        <button type="button" class="btn btn-sm btn-outline-secondary" style="font-size:.62rem;padding:2px 6px;border-radius:4px" onclick="toggleLabel(<?= $l['id'] ?>)"><i class="fas fa-<?= (int)$l['status']?'check text-success':'times text-danger' ?>"></i></button>
                    </div>
                    <?php endforeach; ?>
                    <div class="d-flex gap-2 mt-2">
                        <input type="text" id="newLabel" class="form-control form-control-sm" placeholder="Label name" style="border-radius:6px;font-size:.82rem">
                        <input type="color" id="newLabelColor" value="#64748b" style="width:32px;height:32px;border:none;border-radius:6px;padding:0">
                        <button class="btn btn-sm btn-primary" style="border-radius:6px;font-size:.74rem" onclick="addLabel()"><i class="fas fa-plus"></i></button>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div style="border:1px solid var(--bs-primary-border-subtle);border-radius:10px;overflow:hidden">
                <div style="padding:10px 16px;background:var(--bs-primary);color:#fff;font-weight:700;font-size:.84rem"><i class="fas fa-folder me-2"></i>Categories</div>
                <div style="padding:12px">
                    <?php foreach($categories as $c): ?>
                    <div class="d-flex align-items-center justify-content-between" style="padding:5px 8px;background:var(--bs-gray-50);border-radius:6px;margin-bottom:4px">
                        <span style="font-size:.82rem;font-weight:600;color:<?= esc($c['color']) ?>"><?= esc($c['name']) ?></span>
                        <button type="button" class="btn btn-sm btn-outline-secondary" style="font-size:.62rem;padding:2px 6px;border-radius:4px" onclick="toggleCat(<?= $c['id'] ?>)"><i class="fas fa-<?= (int)$c['status']?'check text-success':'times text-danger' ?>"></i></button>
                    </div>
                    <?php endforeach; ?>
                    <div class="d-flex gap-2 mt-2">
                        <input type="text" id="newCat" class="form-control form-control-sm" placeholder="Category name" style="border-radius:6px;font-size:.82rem">
                        <input type="color" id="newCatColor" value="#3b82f6" style="width:32px;height:32px;border:none;border-radius:6px;padding:0">
                        <button class="btn btn-sm btn-primary" style="border-radius:6px;font-size:.74rem" onclick="addCat()"><i class="fas fa-plus"></i></button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>
<script>
function addLabel(){var n=$('#newLabel').val().trim();if(!n)return;$.ajax({url:'<?= site_url("write-to-us/settings/label") ?>',type:'POST',data:{action:'add',label_name:n,color:$('#newLabelColor').val()},dataType:'json',success:function(r){if(r.error==='No')location.reload();}});}
function toggleLabel(id){$.ajax({url:'<?= site_url("write-to-us/settings/label") ?>',type:'POST',data:{action:'toggle',id:id},dataType:'json',success:function(r){if(r.error==='No')location.reload();}});}
function addCat(){var n=$('#newCat').val().trim();if(!n)return;$.ajax({url:'<?= site_url("write-to-us/settings/category") ?>',type:'POST',data:{action:'add',name:n,color:$('#newCatColor').val()},dataType:'json',success:function(r){if(r.error==='No')location.reload();}});}
function toggleCat(id){$.ajax({url:'<?= site_url("write-to-us/settings/category") ?>',type:'POST',data:{action:'toggle',id:id},dataType:'json',success:function(r){if(r.error==='No')location.reload();}});}
</script>
<?= $this->endSection() ?>
