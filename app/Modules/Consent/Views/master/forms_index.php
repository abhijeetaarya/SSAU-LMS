<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="fw-bold mb-0">
            <a href="<?= base_url('master') ?>" class="text-muted me-2"><i class="fas fa-arrow-left"></i></a>
            <i class="fas fa-file-signature text-primary me-1"></i> Consent Forms
        </h5>
        <button class="btn btn-sm btn-primary waves-effect consent_form_action" data-action="Add" data-id="">
            <i class="fas fa-plus me-1"></i> Create Consent Form
        </button>
    </div>

    <?php if (!empty(session('success'))): ?>
        <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-1"></i> <?= esc(session('success')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if (!empty(session('error'))): ?>
        <div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-exclamation-circle me-1"></i> <?= esc(session('error')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <?php if (empty($forms)): ?>
    <div class="card">
        <div class="card-body text-center py-5 text-muted">
            <i class="fas fa-file-signature fa-3x d-block mb-3 opacity-25"></i>
            <p class="mb-1 fw-medium">No consent forms yet</p>
            <small>Click <strong>Create Consent Form</strong> to get started.</small>
        </div>
    </div>
    <?php else: ?>
    <?php foreach ($forms as $f): ?>
    <?php
        $isPublished = ($f['status'] ?? '') === 'published';
        $hasDraft    = !empty($f['has_draft']);
    ?>
    <div class="card mb-2">
        <div class="card-body py-3">
            <div class="d-flex align-items-start gap-3">
                <!-- Icon -->
                <div class="flex-shrink-0">
                    <div style="width:42px;height:42px;border-radius:10px;background:<?= $isPublished ? '#ecfdf3' : '#f8fafc' ?>;display:flex;align-items:center;justify-content:center;">
                        <i class="fas fa-file-contract" style="font-size:1.1rem;color:<?= $isPublished ? '#12b76a' : '#98a2b3' ?>;"></i>
                    </div>
                </div>

                <!-- Info -->
                <div class="flex-grow-1 min-width-0">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1">
                        <div>
                            <span class="fw-bold" style="font-size:.9rem;"><?= esc($f['title']) ?></span>
                            <code class="ms-2" style="font-size:.75rem;"><?= esc($f['key']) ?></code>
                        </div>
                        <div class="d-flex flex-wrap gap-1">
                            <!-- Edit Content (primary action) -->
                            <a href="<?= site_url('consent-master/forms/' . $f['id'] . '/edit-content') ?>"
                               class="btn btn-sm btn-primary waves-effect">
                                <i class="fas fa-pencil-alt me-1"></i> Edit Content
                            </a>
                            <!-- Edit Form (offcanvas) -->
                            <button class="btn btn-sm btn-outline-secondary waves-effect consent_form_action"
                                    data-action="Edit" data-id="<?= $f['id'] ?>">
                                <i class="fas fa-cog me-1"></i> Settings
                            </button>
                            <!-- Preview live -->
                            <?php if ($f['live_version'] && ($live = (new \Modules\Consent\Models\ConsentFormVersionModel())->getLive((int) $f['id']))): ?>
                            <a href="<?= site_url('consent-master/forms/' . $f['id'] . '/versions/' . $live['id'] . '/preview') ?>"
                               class="btn btn-sm btn-outline-info waves-effect" target="_blank">
                                <i class="fas fa-eye me-1"></i> Preview
                            </a>
                            <?php endif; ?>
                            <!-- Publish draft -->
                            <?php if ($hasDraft): ?>
                            <form method="post" action="<?= site_url('consent-master/forms/' . $f['id'] . '/versions/' . $f['draft_id'] . '/publish') ?>" class="d-inline">
                                <?= csrf_field() ?>
                                <button class="btn btn-sm btn-outline-success waves-effect"
                                        onclick="return confirm('Publish draft v<?= $f['draft_version'] ?> as Live?')">
                                    <i class="fas fa-rocket me-1"></i> Make Live
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-3" style="font-size:.78rem;">
                        <!-- Status -->
                        <?php if ($isPublished): ?>
                        <span class="text-success fw-medium"><i class="fas fa-circle me-1" style="font-size:.45rem;vertical-align:middle;"></i> Published</span>
                        <?php else: ?>
                        <span class="text-muted"><i class="fas fa-circle me-1" style="font-size:.45rem;vertical-align:middle;"></i> Draft</span>
                        <?php endif; ?>
                        <!-- Live version -->
                        <?php if ($f['live_version']): ?>
                        <span class="text-muted"><i class="fas fa-broadcast-tower me-1"></i> Live: v<?= $f['live_version'] ?></span>
                        <?php endif; ?>
                        <!-- Draft version -->
                        <?php if ($hasDraft): ?>
                        <span class="text-warning"><i class="fas fa-pencil-alt me-1"></i> Draft: v<?= $f['draft_version'] ?></span>
                        <?php endif; ?>
                        <!-- Instance count -->
                        <span class="text-muted"><i class="fas fa-paper-plane me-1"></i> <?= (int) $f['instance_count'] ?> sent</span>
                        <!-- Effective period -->
                        <?php if (!empty($f['effective_from']) || !empty($f['effective_to'])): ?>
                        <span class="text-muted">
                            <i class="fas fa-calendar me-1"></i>
                            <?= esc($f['effective_from'] ?: '...') ?>
                            <i class="fas fa-arrow-right mx-1" style="font-size:.5rem;"></i>
                            <?= esc($f['effective_to'] ?: '...') ?>
                        </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Offcanvas -->
<div class="offcanvas offcanvas-end" data-bs-scroll="true" tabindex="-1" id="offcanvasScroll" style="width:65%;">
    <div class="offcanvas-header bg-light border-bottom">
        <h6 id="offcanvasScrollLabel" class="offcanvas-title mb-0 fw-bold"></h6>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <div id="offcanvas_body"></div>
        <div class="text-center mt-3">
            <button type="submit" class="btn btn-primary waves-effect" id="offcanvas_submit">
                <i class="fas fa-save me-1"></i> Submit
            </button>
            <button type="button" class="btn btn-outline-secondary waves-effect ms-2" data-bs-dismiss="offcanvas">Cancel</button>
        </div>
    </div>
</div>

<script src="<?= base_url('public/assets/js/AppOffcanvas.js') ?>"></script>
<script>
$(function(){
    $(document).on('click', '.consent_form_action', function(e){
        e.preventDefault();
        var action = $(this).attr('data-action');
        var id     = $(this).attr('data-id');

        AppOffcanvas.open({
            title    : action + ' Consent Form',
            url      : '<?= site_url("consent-master/consent_form") ?>',
            method   : 'POST',
            postData : { action: action, id: id },
            size     : '65%',
            onSuccess: function(resp){
                if (resp && (resp.error === 'No' || resp.ok === true)) {
                    location.reload();
                }
            }
        });
    });

    function slugify(str){
        return str.toLowerCase().trim()
            .replace(/[^a-z0-9\s_-]/g, '')
            .replace(/[\s_-]+/g, '_')
            .replace(/^_+|_+$/g, '');
    }

    $(document).on('keyup', '[name="title"]', function(){
        $('[name="key"]').val(slugify($(this).val()));
    });
});
</script>

<?= $this->endSection() ?>
