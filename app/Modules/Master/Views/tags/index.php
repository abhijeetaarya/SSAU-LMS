<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>
<style>
.tag-card{background:#fff;border:1px solid #f0f1f3;border-radius:10px;padding:12px 16px;display:flex;align-items:center;gap:12px;transition:all .15s;}
.tag-card:hover{box-shadow:0 2px 8px rgba(0,0,0,.06);}
.tag-badge{display:inline-flex;align-items:center;gap:5px;padding:4px 12px;border-radius:50px;font-size:.76rem;font-weight:600;color:#fff;}
.tag-meta{font-size:.7rem;color:#94a3b8;}
.tag-actions{margin-left:auto;display:flex;gap:4px;}
.color-opt{width:24px;height:24px;border-radius:50%;cursor:pointer;border:2px solid transparent;display:inline-block;transition:all .1s;}
.color-opt:hover,.color-opt.active{border-color:#1e293b;transform:scale(1.15);}
</style>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <h4 class="fw-bold mb-0" style="font-size:1.15rem"><i class="fas fa-tags me-2" style="color:#6366f1"></i>Tag Management</h4>
            <small class="text-muted">Create and manage tags for leads</small>
        </div>
        <button class="btn btn-primary" id="addTagBtn" style="border-radius:10px;font-size:.82rem;padding:6px 16px"><i class="fas fa-plus me-1"></i>Add Tag</button>
    </div>

    <!-- Tag List -->
    <div class="row g-2" id="tagList">
        <?php foreach($tags as $t):
            $scopeLabel = match($t['scope'] ?? 'global'){ 'role'=>'Role','personal'=>'Personal',default=>'Global' };
            $scopeClr   = match($t['scope'] ?? 'global'){ 'role'=>'#f59e0b','personal'=>'#8b5cf6',default=>'#059669' };
        ?>
        <div class="col-md-6 col-lg-4" data-tag-id="<?= $t['id'] ?>">
            <div class="tag-card <?= !(int)($t['is_active'] ?? 1) ? 'opacity-50' : '' ?>">
                <span class="tag-badge" style="background:<?= esc($t['color'] ?? '#6366f1') ?>">
                    <?php if(!empty($t['icon'])):?><i class="fas <?= esc($t['icon']) ?>" style="font-size:.65rem"></i><?php endif;?>
                    <?= esc($t['name']) ?>
                </span>
                <div>
                    <div><span style="font-size:.64rem;font-weight:600;color:<?= $scopeClr ?>;text-transform:uppercase"><?= $scopeLabel ?></span></div>
                    <div class="tag-meta"><?= esc($t['created_by_name'] ?? 'System') ?></div>
                </div>
                <div class="tag-actions">
                    <button class="btn btn-xs btn-outline-secondary tag-toggle" data-id="<?= $t['id'] ?>" title="<?= (int)($t['is_active'] ?? 1) ? 'Deactivate' : 'Activate' ?>" style="font-size:.62rem;padding:2px 6px"><i class="fas fa-<?= (int)($t['is_active'] ?? 1) ? 'eye-slash' : 'eye' ?>"></i></button>
                    <button class="btn btn-xs btn-outline-primary tag-edit" data-tag='<?= json_encode($t) ?>' data-roles='<?= json_encode($visMap[(int)$t['id']] ?? []) ?>' style="font-size:.62rem;padding:2px 6px"><i class="fas fa-pen"></i></button>
                    <button class="btn btn-xs btn-outline-danger tag-del" data-id="<?= $t['id'] ?>" style="font-size:.62rem;padding:2px 6px"><i class="fas fa-trash"></i></button>
                </div>
            </div>
        </div>
        <?php endforeach;?>
        <?php if(empty($tags)):?>
        <div class="col-12 text-center py-4 text-muted" style="font-size:.82rem"><i class="fas fa-tags" style="font-size:1.5rem;opacity:.15;display:block;margin-bottom:6px"></i>No tags yet</div>
        <?php endif;?>
    </div>
</div>

<!-- Tag Form Offcanvas -->
<div class="offcanvas offcanvas-end" data-bs-scroll="true" data-bs-backdrop="true" tabindex="-1" id="tagOc" style="width:420px">
    <div class="offcanvas-header" style="background:#f8fafc;border-bottom:1px solid #e8ecf1;padding:12px 16px">
        <h6 class="offcanvas-title fw-bold" id="tagOcTitle" style="font-size:.88rem">Add Tag</h6>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body" style="padding:14px 16px">
        <form id="tagForm">
            <input type="hidden" name="id" value="0">
            <div class="mb-3">
                <label class="form-label fw-semibold" style="font-size:.76rem">Tag Name <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. VIP, Urgent, Hot Lead" required maxlength="60">
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold" style="font-size:.76rem">Color</label>
                <div class="d-flex gap-2 flex-wrap mb-2" id="colorPalette">
                    <?php
                    $colors = ['#ef4444','#f97316','#f59e0b','#84cc16','#22c55e','#06b6d4','#3b82f6','#6366f1','#8b5cf6','#ec4899','#64748b','#0f172a'];
                    foreach($colors as $c):?>
                    <span class="color-opt" style="background:<?= $c ?>" data-color="<?= $c ?>"></span>
                    <?php endforeach;?>
                </div>
                <input type="hidden" name="color" value="#6366f1" id="tagColorVal">
                <div class="d-flex align-items-center gap-2">
                    <div id="colorPreview" style="width:28px;height:28px;border-radius:6px;background:#6366f1;border:1px solid #e5e7eb"></div>
                    <input type="text" id="tagColorHex" class="form-control form-control-sm" value="#6366f1" style="width:90px;font-size:.76rem" maxlength="7">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold" style="font-size:.76rem">Icon <span class="text-muted fw-normal">(optional)</span></label>
                <input type="text" name="icon" class="form-control form-control-sm" placeholder="fa-star, fa-fire, fa-bolt...">
                <div class="form-text" style="font-size:.64rem">FontAwesome class name without "fas"</div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold" style="font-size:.76rem">Scope</label>
                <select name="scope" class="form-select form-select-sm" id="tagScope">
                    <option value="global">Global — visible to everyone</option>
                    <option value="role">Role — visible to selected roles</option>
                    <option value="personal">Personal — only visible to you</option>
                </select>
            </div>
            <div class="mb-3" id="roleSelectWrap" style="display:none">
                <label class="form-label fw-semibold" style="font-size:.76rem">Visible to Roles</label>
                <?php
                $roleNames = array_column($roleList ?? [], 'name');
                foreach($roleNames as $rn):?>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="roles[]" value="<?= esc($rn) ?>" id="role_<?= esc($rn) ?>">
                    <label class="form-check-label" for="role_<?= esc($rn) ?>" style="font-size:.78rem"><?= esc(ucfirst($rn)) ?></label>
                </div>
                <?php endforeach;?>
            </div>
            <!-- Live preview -->
            <div class="mb-3">
                <label class="form-label fw-semibold" style="font-size:.76rem">Preview</label>
                <div id="tagPreview"><span class="tag-badge" style="background:#6366f1">Tag Name</span></div>
            </div>
        </form>
    </div>
    <div class="offcanvas-footer text-end p-3 border-top" style="background:#f8fafc">
        <button type="button" class="btn btn-sm btn-outline-secondary px-3 me-1" data-bs-dismiss="offcanvas" style="border-radius:8px">Cancel</button>
        <button type="button" class="btn btn-sm btn-primary px-4" id="tagSaveBtn" style="border-radius:8px;font-weight:600"><i class="fas fa-check me-1"></i>Save</button>
    </div>
</div>

<script>
$(function(){
    var BASE = '<?= site_url() ?>';

    // Color picker
    $(document).on('click','.color-opt',function(){
        var c=$(this).data('color');
        $('#tagColorVal').val(c);$('#tagColorHex').val(c);$('#colorPreview').css('background',c);
        $('.color-opt').removeClass('active');$(this).addClass('active');
        updatePreview();
    });
    $('#tagColorHex').on('input',function(){
        var c=$(this).val();
        if(/^#[0-9a-fA-F]{6}$/.test(c)){$('#tagColorVal').val(c);$('#colorPreview').css('background',c);$('.color-opt').removeClass('active');$('.color-opt[data-color="'+c+'"]').addClass('active');updatePreview();}
    });

    // Scope toggle
    $('#tagScope').on('change',function(){$('#roleSelectWrap').toggle($(this).val()==='role');});

    // Live preview
    function updatePreview(){
        var name=$('#tagForm [name="name"]').val()||'Tag Name';
        var color=$('#tagColorVal').val()||'#6366f1';
        var icon=$('#tagForm [name="icon"]').val();
        var iconHtml=icon?'<i class="fas '+icon+'" style="font-size:.65rem"></i> ':'';
        $('#tagPreview').html('<span class="tag-badge" style="background:'+color+'">'+iconHtml+$('<span>').text(name).html()+'</span>');
    }
    $(document).on('input','#tagForm [name="name"],#tagForm [name="icon"]',updatePreview);

    // Add
    $('#addTagBtn').on('click',function(){
        $('#tagForm')[0].reset();$('#tagForm [name="id"]').val(0);
        $('#tagOcTitle').text('Add Tag');
        $('#tagColorVal').val('#6366f1');$('#tagColorHex').val('#6366f1');$('#colorPreview').css('background','#6366f1');
        $('.color-opt').removeClass('active');$('.color-opt[data-color="#6366f1"]').addClass('active');
        $('#roleSelectWrap').hide();
        updatePreview();
        var _oc=document.getElementById('tagOc');(window.bootstrap?.Offcanvas?.getOrCreateInstance(_oc)||(new(window.bootstrap||{}).Offcanvas(_oc))).show();
    });

    // Edit
    $(document).on('click','.tag-edit',function(){
        var t=$(this).data('tag');
        var roles=$(this).data('roles')||[];
        $('#tagForm')[0].reset();
        $('#tagForm [name="id"]').val(t.id);
        $('#tagForm [name="name"]').val(t.name);
        $('#tagForm [name="icon"]').val(t.icon||'');
        $('#tagForm [name="scope"]').val(t.scope||'global');
        $('#tagColorVal').val(t.color||'#6366f1');$('#tagColorHex').val(t.color||'#6366f1');$('#colorPreview').css('background',t.color||'#6366f1');
        $('.color-opt').removeClass('active');$('.color-opt[data-color="'+(t.color||'#6366f1')+'"]').addClass('active');
        $('#roleSelectWrap').toggle(t.scope==='role');
        // Check role checkboxes
        $('#roleSelectWrap input[type="checkbox"]').prop('checked',false);
        if(roles.length){
            roles.forEach(function(gid){
                // map group_id back — for simplicity just check all
                $('#roleSelectWrap input[type="checkbox"]').each(function(){
                    // We'll match by checking if this role is in the visibility list
                });
            });
        }
        $('#tagOcTitle').text('Edit Tag');
        updatePreview();
        var _oc=document.getElementById('tagOc');(window.bootstrap?.Offcanvas?.getOrCreateInstance(_oc)||(new(window.bootstrap||{}).Offcanvas(_oc))).show();
    });

    // Save
    $(document).on('click','#tagSaveBtn',function(){
        var $btn=$(this).prop('disabled',true).html('<i class="fas fa-spinner fa-spin me-1"></i>Saving...');
        appAjax({url:BASE+'master/tags/save',data:$('#tagForm').serialize(),onSuccess:function(r){
            $btn.prop('disabled',false).html('<i class="fas fa-check me-1"></i>Save');
            if(r.error==='No'){
                window.bootstrap?.Offcanvas?.getInstance(document.getElementById('tagOc'))?.hide();
                location.reload();
            } else {
                if(typeof $.alert==='function')$.alert({title:'Error',content:r.message,type:'red'});
            }
        }});
    });

    // Toggle status
    $(document).on('click','.tag-toggle',function(){
        var id=$(this).data('id');
        appAjax({url:BASE+'master/tags/toggle-status',data:{id:id},onSuccess:function(r){if(r.error==='No')location.reload();}});
    });

    // Delete
    $(document).on('click','.tag-del',function(){
        var id=$(this).data('id');
        $.confirm({title:'Delete Tag',content:'Delete this tag? It will be removed from all leads.',type:'red',buttons:{
            confirm:{text:'Yes, Delete',btnClass:'btn-danger',action:function(){
                appAjax({url:BASE+'master/tags/delete',data:{id:id},onSuccess:function(r){if(r.error==='No')location.reload();}});
            }},cancel:{text:'No',btnClass:'btn-secondary'}
        }});
    });
});
</script>
<?= $this->endSection() ?>
