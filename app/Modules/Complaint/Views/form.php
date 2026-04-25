<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<style>
.cf-page{margin:0 auto;}
.cf-card{border:1px solid var(--bs-primary-border-subtle,#ddcdff);border-radius:10px;background:var(--bs-card-bg,#fff);box-shadow:0 2px 8px rgba(var(--bs-primary-rgb,140,87,255),.06);overflow:hidden;margin-bottom:14px;}
.cf-card-head{padding:10px 16px;background:var(--bs-primary);color:#fff;display:flex;align-items:center;gap:8px;}
.cf-card-head h6{margin:0;font-size:.84rem;font-weight:700;}
.cf-card-body{padding:14px 16px;}
.cf-lbl{font-size:.7rem;font-weight:600;color:var(--bs-secondary-color);margin-bottom:3px;text-transform:uppercase;letter-spacing:.3px;}
.cf-input{border-radius:8px;font-size:.84rem;border-color:var(--bs-primary-border-subtle,#ddcdff);}
.cf-input:focus{border-color:var(--bs-primary);box-shadow:0 0 0 3px rgba(var(--bs-primary-rgb,140,87,255),.08);}
.cf-lead-info{padding:10px 14px;background:var(--bs-primary-bg-subtle,#ede4ff);border-radius:8px;margin-bottom:14px;}
.cf-lead-name{font-weight:700;font-size:.88rem;color:var(--bs-heading-color);}
.cf-lead-meta{font-size:.72rem;color:var(--bs-secondary-color);}
#questionsWrap .q-item{margin-bottom:10px;}
#questionsWrap .q-label{font-size:.8rem;font-weight:600;color:var(--bs-heading-color);margin-bottom:4px;}
#solutionsWrap{max-height:200px;overflow-y:auto;}
.sol-item{padding:8px 12px;background:var(--bs-gray-50,#f9fafb);border:1px solid var(--bs-gray-200,#e5e7eb);border-radius:8px;margin-bottom:6px;cursor:pointer;transition:background .15s;}
.sol-item:hover{background:var(--bs-primary-bg-subtle,#ede4ff);}
.sol-title{font-weight:600;font-size:.82rem;color:var(--bs-heading-color);}
.sol-text{font-size:.76rem;color:var(--bs-secondary-color);}
</style>

<div class="container-xxl flex-grow-1 container-p-y">
<div class="cf-page">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-0" style="font-size:1.05rem"><?= esc($title) ?></h5>
            <small class="text-muted">Create a new complaint ticket</small>
        </div>
        <a href="<?= site_url('complaint') ?>" class="btn btn-sm btn-outline-secondary" style="border-radius:8px"><i class="fas fa-arrow-left me-1"></i>Back</a>
    </div>

    <!-- Lead Info -->
    <div class="cf-lead-info">
        <div class="cf-lead-name"><?= esc($lead['customer_name'] ?? '') ?> <span class="text-muted" style="font-size:.76rem">#<?= $lead_id ?></span></div>
        <div class="cf-lead-meta">
            <?php if(!empty($lead['email'])):?><i class="fas fa-envelope me-1"></i><?= esc($lead['email']) ?> &nbsp;<?php endif;?>
            <?php if(!empty($lead['phone_no'])):?><i class="fas fa-phone-alt me-1"></i><?= esc($lead['phone_no']) ?> &nbsp;<?php endif;?>
            <?php if(!empty($lead['sales_rep'])):?><i class="fas fa-user-tie me-1"></i><?= esc($lead['sales_rep']) ?><?php endif;?>
        </div>
    </div>

    <form id="complaintForm">
        <input type="hidden" name="lead_id" value="<?= $lead_id ?>">

        <!-- Basic Info -->
        <div class="cf-card">
            <div class="cf-card-head"><i class="fas fa-info-circle" style="opacity:.7"></i><h6>Ticket Details</h6></div>
            <div class="cf-card-body">
                <div class="row g-2">
                    <div class="col-md-4">
                        <label class="cf-lbl">Type</label>
                        <select name="type" class="form-select cf-input">
                            <option value="Complaint">Complaint</option>
                            <option value="Service">Service Request</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="cf-lbl">Source <span class="text-danger">*</span></label>
                        <select name="source_id" class="form-select cf-input" required>
                            <option value="">Select source</option>
                            <?php foreach ($sources as $src): ?>
                            <option value="<?= $src['id'] ?>"><?= esc($src['source']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="cf-lbl">Priority <span class="text-danger">*</span></label>
                        <select name="priority" class="form-select cf-input">
                            <?php foreach (['Normal','Medium','High','Critical'] as $p): ?>
                            <option value="<?= $p ?>"><?= $p ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="cf-lbl">Purpose / Category <span class="text-danger">*</span></label>
                        <select name="purpose_id" id="purposeSelect" class="form-select cf-input" required>
                            <option value="">Select purpose</option>
                            <?php foreach ($purposes as $pur): ?>
                            <option value="<?= $pur['id'] ?>"><?= esc($pur['purpose']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="cf-lbl">Assign To</label>
                        <select name="assigned_to" class="form-select cf-input">
                            <option value="">Unassigned</option>
                            <?php foreach ($users as $u): ?>
                            <option value="<?= $u['id'] ?>"><?= esc($u['alias_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="cf-lbl">Resolution Date</label>
                        <input type="text" name="resolution_date" class="form-control cf-input js-date" placeholder="dd/mm/yyyy">
                    </div>
                    <div class="col-md-4">
                        <label class="cf-lbl">Follow-up Date</label>
                        <input type="text" name="followup_date" class="form-control cf-input js-date" placeholder="dd/mm/yyyy">
                    </div>
                    <div class="col-md-4">
                        <label class="cf-lbl">Tags</label>
                        <input type="text" name="tags" class="form-control cf-input" placeholder="tag1, tag2">
                    </div>
                    <div class="col-12">
                        <label class="cf-lbl">Remarks / Description <span class="text-danger">*</span></label>
                        <textarea name="remarks" class="form-control cf-input" rows="3" placeholder="Describe the issue..." required></textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Dynamic Questions -->
        <div class="cf-card" id="questionsCard" style="display:none">
            <div class="cf-card-head"><i class="fas fa-question-circle" style="opacity:.7"></i><h6>Additional Questions</h6></div>
            <div class="cf-card-body" id="questionsWrap"></div>
        </div>

        <!-- Quick Solutions -->
        <div class="cf-card" id="solutionsCard" style="display:none">
            <div class="cf-card-head"><i class="fas fa-lightbulb" style="opacity:.7"></i><h6>Suggested Solutions</h6></div>
            <div class="cf-card-body" id="solutionsWrap"></div>
        </div>

        <!-- Submit -->
        <div class="cf-card">
            <div class="cf-card-body d-flex justify-content-end gap-2">
                <a href="<?= site_url('complaint') ?>" class="btn btn-outline-secondary" style="border-radius:8px">Cancel</a>
                <button type="button" id="submitBtn" class="btn btn-primary" style="border-radius:8px;padding:8px 24px"><i class="fas fa-save me-1"></i>Create Ticket</button>
            </div>
        </div>
    </form>

</div>
</div>

<script>
$(function(){
    // Load questions + solutions on purpose change
    $('#purposeSelect').on('change', function(){
        var pid = $(this).val();
        if(!pid){$('#questionsCard,#solutionsCard').hide();return;}

        // Questions
        $.getJSON('<?= site_url("complaint/questions/") ?>'+pid, function(data){
            if(data.length){
                var html = '';
                data.forEach(function(q,i){
                    html += '<div class="q-item"><div class="q-label">'+(i+1)+'. '+escHtml(q.question)+'</div><textarea name="question_answers['+q.id+']" class="form-control cf-input" rows="2" placeholder="Your answer..."></textarea></div>';
                });
                $('#questionsWrap').html(html);$('#questionsCard').show();
            } else {$('#questionsCard').hide();}
        });

        // Solutions
        $.getJSON('<?= site_url("complaint/solutions/") ?>'+pid, function(data){
            if(data.length){
                var html = '';
                data.forEach(function(s){
                    html += '<div class="sol-item" onclick="$(\'[name=remarks]\').val($(\'[name=remarks]\').val()+\'\\n\'+this.querySelector(\'.sol-text\').textContent)"><div class="sol-title">'+escHtml(s.title)+'</div><div class="sol-text">'+escHtml(s.solution)+'</div></div>';
                });
                $('#solutionsWrap').html(html);$('#solutionsCard').show();
            } else {$('#solutionsCard').hide();}
        });
    });

    // Submit
    $('#submitBtn').on('click', function(){
        var $btn = $(this).prop('disabled',true).html('<span class="spinner-border spinner-border-sm me-1"></span>Creating...');
        appAjax({
            url: '<?= site_url("complaint/store") ?>',
            data: $('#complaintForm').serialize(),
            onSuccess: function(r){
                $btn.prop('disabled',false).html('<i class="fas fa-save me-1"></i>Create Ticket');
                if(r.error === 'No'){
                    show_success_alert('Created', r.message);
                    setTimeout(function(){window.location.href = '<?= site_url("complaint/detail/") ?>'+r.ticket_id;}, 800);
                } else {
                    showAjaxError('Error', r.message);
                }
            }
        });
    });
});
</script>

<?= $this->endSection() ?>
