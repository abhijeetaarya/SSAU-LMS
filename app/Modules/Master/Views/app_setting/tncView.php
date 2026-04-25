<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<style>
.cke_editable_inline { min-height: 400px; }
</style>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="fw-bold mb-0">
            <a href="<?= base_url('app-setting') ?>" class="text-muted me-2"><i class="fas fa-arrow-left"></i></a>
            <i class="fas fa-file-contract text-primary me-1"></i> <?= esc(ucfirst($type ?? 'Residential')) ?> Terms & Conditions
        </h5>
    </div>

    <?= form_open_multipart('app-setting/update-tnc', 'id="form_data"') ?>
    <input type="hidden" name="id" value="<?= !empty($tnc) ? esc($tnc['id']) : '' ?>">
    <input type="hidden" name="type" value="<?= esc($type) ?>">

    <div class="card">
        <div class="card-header py-2 bg-light">
            <h6 class="mb-0"><i class="fas fa-edit me-2 text-muted"></i>Editor</h6>
        </div>
        <div class="card-body">
            <textarea id="editor1" name="tnc" rows="10" cols="80"><?= !empty($tnc) ? $tnc['tnc'] : '' ?></textarea>
        </div>
        <div class="card-footer text-center bg-light py-3">
            <button type="submit" class="btn btn-primary waves-effect" id="btnSubmit">
                <i class="fas fa-save me-1"></i> Save T&Cs
            </button>
            <a href="<?= base_url('app-setting/tnc-history/' . esc($type)) ?>" class="btn btn-outline-info waves-effect ms-2">
                <i class="fas fa-history me-1"></i> Version History
            </a>
            <a href="<?= base_url('app-setting') ?>" class="btn btn-outline-secondary waves-effect ms-2">
                <i class="fas fa-arrow-left me-1"></i> Back
            </a>
        </div>
    </div>

    <?= form_close() ?>

</div>

<script src="<?= site_url('public/assets/vendor/ckeditor/ckeditor.js') ?>"></script>
<script>
$(function(){

    CKEDITOR.inline('editor1', {
        extraPlugins: 'placeholder',
        filebrowserUploadUrl: '<?= base_url("upload_file/upload_template_file") ?>',
        height: '1000'
    });

    $(document).on('submit', '#form_data', function(e){
        e.preventDefault();

        var form_data = $(this).serialize();

        $.confirm({
            icon: 'fa fa-bullhorn',
            theme: 'modern',
            closeIcon: true,
            animation: 'scale',
            type: 'blue',
            title: 'Create new version of T&Cs?',
            content: 'This will save a new version of the Terms & Conditions.',
            buttons: {
                confirm: {
                    text: '<i class="fas fa-check me-1"></i> Yes, Save',
                    btnClass: 'btn-primary',
                    action: function(){
                        $.ajax({
                            url: $('#form_data').attr('action'),
                            method: 'POST',
                            data: form_data,
                            dataType: 'json',
                            success: function(response){
                                if (response.error === 'Yes') {
                                    if (response.errors) {
                                        $.each(response.errors, function(index, value){
                                            $('#error_' + index).html(value);
                                        });
                                    }
                                    $.alert({ title: 'Error', content: response.message || 'Please fix errors.', type: 'red' });
                                } else {
                                    $.alert({
                                        title: 'Success',
                                        content: response.message || 'T&Cs saved successfully.',
                                        type: 'green',
                                        buttons: {
                                            ok: function(){
                                                window.location.href = '<?= base_url("app-setting") ?>';
                                            }
                                        }
                                    });
                                }
                            }
                        });
                    }
                },
                cancel: {
                    text: 'Cancel'
                }
            }
        });
    });
});
</script>

<?php echo $this->endSection();?>
