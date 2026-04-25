<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>
<?php
$folderId      = $folderId ?? 0;
$currentFolder = $currentFolder ?? null;
$folders       = $folders ?? [];
$files         = $files ?? [];
$breadcrumb    = $breadcrumb ?? [];
$canUpload     = $canUpload ?? false;
$canDelete     = $canDelete ?? false;
$canManage     = $canManage ?? false;

use Modules\DocumentCenter\Models\LibraryFileModel;
?>

<link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">

<div class="container-fluid py-4">

    <!-- Header -->
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:44px;height:44px;background:linear-gradient(135deg,#059669,#34d399);color:#fff;font-size:1.2rem;">
                <i class="ri-folders-line"></i>
            </div>
            <div>
                <h4 class="mb-0 fw-bold"><?= esc($currentFolder['name'] ?? 'Documents Library') ?></h4>
                <p class="text-muted mb-0 small"><?= esc($currentFolder['description'] ?? 'Browse and manage shared documents') ?></p>
            </div>
        </div>
        <div class="d-flex gap-2">
            <!-- Search -->
            <div class="input-group input-group-sm" style="width:250px;">
                <input type="text" class="form-control" id="globalSearch" placeholder="Search files...">
                <button class="btn btn-outline-secondary" type="button" id="btnSearch"><i class="ri-search-line"></i></button>
            </div>
            <?php if ($canUpload): ?>
            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#uploadModal">
                <i class="ri-upload-2-line me-1"></i> Upload
            </button>
            <?php endif; ?>
            <?php if ($canManage): ?>
            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#newFolderModal">
                <i class="ri-folder-add-line me-1"></i> New Folder
            </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Breadcrumb -->
    <nav class="mb-3">
        <ol class="breadcrumb mb-0 small bg-light rounded-3 px-3 py-2">
            <li class="breadcrumb-item"><a href="<?= site_url('documents-library') ?>" class="text-decoration-none"><i class="ri-home-4-line me-1"></i>Root</a></li>
            <?php foreach ($breadcrumb as $i => $crumb): ?>
            <?php $isLast = $i === count($breadcrumb) - 1; ?>
            <li class="breadcrumb-item <?= $isLast ? 'active' : '' ?>">
                <?php if ($isLast): ?>
                    <?= esc($crumb['name']) ?>
                <?php else: ?>
                    <a href="<?= site_url('documents-library/folder/' . $crumb['id']) ?>" class="text-decoration-none"><?= esc($crumb['name']) ?></a>
                <?php endif; ?>
            </li>
            <?php endforeach; ?>
        </ol>
    </nav>

    <!-- Search Results (hidden by default) -->
    <div id="searchResults" class="card border-0 shadow-sm mb-4" style="display:none;">
        <div class="card-header bg-white d-flex align-items-center justify-content-between py-2">
            <h6 class="mb-0 fw-bold"><i class="ri-search-line me-1"></i>Search Results</h6>
            <button class="btn btn-sm btn-outline-secondary" id="btnCloseSearch"><i class="ri-close-line"></i></button>
        </div>
        <div class="card-body p-0" id="searchBody"></div>
    </div>

    <!-- Folders Grid -->
    <?php if (!empty($folders)): ?>
    <div class="mb-4">
        <h6 class="text-muted small fw-bold text-uppercase mb-3"><i class="ri-folder-line me-1"></i>Folders</h6>
        <div class="row g-3">
            <?php foreach ($folders as $folder): ?>
            <div class="col-6 col-sm-4 col-md-3 col-xl-2">
                <a href="<?= site_url('documents-library/folder/' . $folder['id']) ?>" class="text-decoration-none">
                    <div class="dlb-folder-card">
                        <div class="dlb-folder-icon" style="color:<?= esc($folder['color'] ?? '#4f46e5') ?>;">
                            <i class="<?= esc($folder['icon'] ?? 'ri-folder-line') ?>"></i>
                        </div>
                        <div class="dlb-folder-name"><?= esc($folder['name']) ?></div>
                        <div class="dlb-folder-meta">
                            <?= (int) ($folder['file_count'] ?? 0) ?> files
                            <?php if ((int) ($folder['subfolder_count'] ?? 0) > 0): ?>
                            · <?= (int) $folder['subfolder_count'] ?> folders
                            <?php endif; ?>
                        </div>
                        <?php if ($canManage): ?>
                        <div class="dlb-folder-actions">
                            <button type="button" class="btn btn-sm text-primary js-access-folder" data-id="<?= $folder['id'] ?>" data-name="<?= esc($folder['name']) ?>" title="Access Settings"><i class="ri-shield-keyhole-line"></i></button>
                            <button type="button" class="btn btn-sm text-muted js-rename-folder" data-id="<?= $folder['id'] ?>" data-name="<?= esc($folder['name']) ?>" title="Rename"><i class="ri-pencil-line"></i></button>
                            <button type="button" class="btn btn-sm text-danger js-delete-folder" data-id="<?= $folder['id'] ?>" title="Delete"><i class="ri-delete-bin-line"></i></button>
                        </div>
                        <?php endif; ?>
                    </div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Files List -->
    <?php if (!empty($files)): ?>
    <div>
        <h6 class="text-muted small fw-bold text-uppercase mb-2"><i class="ri-file-line me-1"></i>Files <span class="fw-normal">(<?= count($files) ?>)</span></h6>
        <div class="card border-0 shadow-sm overflow-hidden">
            <div class="table-responsive">
                <table class="table align-middle mb-0 dlb-ftbl">
                    <thead>
                        <tr>
                            <th class="dlb-ftbl-th ps-3">File Name</th>
                            <th class="dlb-ftbl-th" style="width:80px;">Size</th>
                            <th class="dlb-ftbl-th" style="width:120px;">Uploaded By</th>
                            <th class="dlb-ftbl-th" style="width:100px;">Date</th>
                            <th class="dlb-ftbl-th text-end pe-3" style="width:110px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($files as $file): ?>
                        <?php
                        $fi = LibraryFileModel::fileIcon($file['file_ext'] ?? '');
                        $isImage = in_array(strtolower($file['file_ext'] ?? ''), ['jpg','jpeg','png','gif','webp','svg']);
                        $isPdf   = strtolower($file['file_ext'] ?? '') === 'pdf';
                        ?>
                        <tr class="dlb-ftbl-row">
                            <td class="ps-3">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="dlb-ficon" style="background:<?= esc($fi['color']) ?>15;color:<?= esc($fi['color']) ?>;">
                                        <i class="<?= esc($fi['icon']) ?>"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="dlb-fname text-truncate" title="<?= esc($file['original_name']) ?>"><?= esc($file['original_name']) ?></div>
                                        <?php if (!empty($file['tags'])): ?>
                                        <div class="text-muted" style="font-size:.65rem;"><?= esc($file['tags']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td class="dlb-fcell"><?= LibraryFileModel::formatSize((int) $file['file_size']) ?></td>
                            <td class="dlb-fcell text-truncate" style="max-width:120px;" title="<?= esc($file['uploader_name'] ?? '') ?>"><?= esc($file['uploader_name'] ?? '-') ?></td>
                            <td class="dlb-fcell"><?= !empty($file['created_at']) ? date('d M Y', strtotime($file['created_at'])) : '-' ?></td>
                            <td class="text-end pe-3">
                                <div class="dlb-fact-wrap">
                                    <?php if ($isImage || $isPdf): ?>
                                    <button type="button" class="dlb-fact-btn dlb-fact-preview js-preview-file" data-id="<?= $file['id'] ?>" title="Preview"><i class="ri-eye-line"></i></button>
                                    <?php endif; ?>
                                    <a href="<?= site_url('documents-library/download/' . $file['id']) ?>" class="dlb-fact-btn dlb-fact-download" title="Download"><i class="ri-download-2-line"></i></a>
                                    <?php if ($canDelete): ?>
                                    <button type="button" class="dlb-fact-btn dlb-fact-delete js-delete-file" data-id="<?= $file['id'] ?>" title="Delete"><i class="ri-delete-bin-6-line"></i></button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Empty state -->
    <?php if (empty($folders) && empty($files)): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5">
            <i class="ri-folder-open-line d-block mb-2" style="font-size:3rem;color:#ccc;"></i>
            <h5 class="text-muted">This folder is empty</h5>
            <p class="text-muted small">Upload files or create subfolders to get started.</p>
        </div>
    </div>
    <?php endif; ?>

</div>

<!-- Upload Modal -->
<div class="modal fade" id="uploadModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title fw-bold"><i class="ri-upload-2-line me-2"></i>Upload Files</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="uploadForm" enctype="multipart/form-data">
                    <input type="hidden" name="folder_id" value="<?= $folderId ?>">
                    <input type="hidden" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">
                    <div class="dlb-dropzone" id="dropZone">
                        <i class="ri-upload-cloud-2-line" style="font-size:2.5rem;color:#4f46e5;"></i>
                        <p class="mb-1 fw-semibold">Drag & drop files here</p>
                        <p class="text-muted small mb-2">or click to browse</p>
                        <input type="file" name="files[]" id="fileInput" multiple class="d-none">
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="document.getElementById('fileInput').click()">Browse Files</button>
                    </div>
                    <div id="fileList" class="mt-3"></div>
                </form>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-sm btn-primary" id="btnUpload" disabled><i class="ri-upload-2-line me-1"></i>Upload</button>
            </div>
        </div>
    </div>
</div>

<!-- New Folder Modal -->
<div class="modal fade" id="newFolderModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title fw-bold"><i class="ri-folder-add-line me-2"></i>New Folder</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="text" id="newFolderName" class="form-control form-control-sm" placeholder="Folder name">
                <div class="form-check mt-2">
                    <input type="checkbox" id="newFolderPublic" class="form-check-input" value="1">
                    <label class="form-check-label small" for="newFolderPublic">Public (visible to all roles)</label>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-primary" id="btnCreateFolder"><i class="ri-add-line me-1"></i>Create</button>
            </div>
        </div>
    </div>
</div>


<script>
$(function() {
    var FOLDER_ID = <?= $folderId ?>;

    // ─── Upload ───
    var $dropZone = $('#dropZone'), $fileInput = $('#fileInput'), $fileList = $('#fileList'), $btnUpload = $('#btnUpload');
    var filesToUpload = [];

    $dropZone.on('dragover', function(e) { e.preventDefault(); $(this).addClass('dlb-dropzone--active'); });
    $dropZone.on('dragleave drop', function() { $(this).removeClass('dlb-dropzone--active'); });
    $dropZone.on('drop', function(e) { e.preventDefault(); addFiles(e.originalEvent.dataTransfer.files); });
    $fileInput.on('change', function() { addFiles(this.files); });

    function addFiles(fileList) {
        for (var i = 0; i < fileList.length; i++) filesToUpload.push(fileList[i]);
        renderFileList();
    }
    function renderFileList() {
        var html = '';
        filesToUpload.forEach(function(f, i) {
            html += '<div class="d-flex align-items-center justify-content-between bg-light rounded px-2 py-1 mb-1"><span class="small text-truncate" style="max-width:250px;">' + f.name + '</span><button type="button" class="btn btn-sm text-danger" onclick="removeFile(' + i + ')"><i class="ri-close-line"></i></button></div>';
        });
        $fileList.html(html);
        $btnUpload.prop('disabled', filesToUpload.length === 0);
    }
    window.removeFile = function(i) { filesToUpload.splice(i, 1); renderFileList(); };

    $btnUpload.on('click', function() {
        var fd = new FormData();
        fd.append('folder_id', FOLDER_ID);
        fd.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');
        filesToUpload.forEach(function(f) { fd.append('files[]', f); });

        $btnUpload.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Uploading...');

        $.ajax({
            url: '<?= site_url("documents-library/upload") ?>',
            type: 'POST', data: fd, processData: false, contentType: false, dataType: 'json',
            success: function(res) {
                if (res.error === 'No') { show_success_alert('Files uploaded successfully.'); setTimeout(function(){ location.reload(); }, 600); }
                else show_error_alert(res.message || 'Upload failed.');
                $btnUpload.prop('disabled', false).html('<i class="ri-upload-2-line me-1"></i>Upload');
            },
            error: function() { show_error_alert('Upload failed.'); $btnUpload.prop('disabled', false).html('<i class="ri-upload-2-line me-1"></i>Upload'); }
        });
    });

    // ─── Create Folder ───
    $('#btnCreateFolder').on('click', function() {
        var name = $('#newFolderName').val().trim();
        if (!name) return;
        $.post('<?= site_url("documents-library/folder/create") ?>', { parent_id: FOLDER_ID, name: name, is_public: $('#newFolderPublic').is(':checked') ? 1 : 0 }, function(res) {
            if (res.error === 'No') { show_success_alert('Folder created.'); setTimeout(function(){ location.reload(); }, 600); }
            else show_error_alert(res.message);
        }, 'json');
    });

    // ─── Rename Folder ───
    $(document).on('click', '.js-rename-folder', function(e) {
        e.preventDefault(); e.stopPropagation();
        var $btn = $(this).closest('button.js-rename-folder').length ? $(this).closest('button.js-rename-folder') : $(this);
        var id = $btn.data('id'), name = $btn.data('name');
        $.confirm({
            title: 'Rename Folder',
            content: '<input type="text" class="form-control" id="jcRenameFolderInput" value="' + escHtml(name) + '">',
            type: 'blue',
            buttons: {
                rename: {
                    text: 'Rename',
                    btnClass: 'btn-primary',
                    action: function() {
                        var newName = this.$content.find('#jcRenameFolderInput').val().trim();
                        if (!newName || newName === name) return;
                        $.post('<?= site_url("documents-library/folder/rename") ?>', { id: id, name: newName }, function(res) {
                            if (res.error === 'No') { show_success_alert('Folder renamed.'); setTimeout(function(){ location.reload(); }, 600); }
                            else show_error_alert(res.message);
                        }, 'json');
                    }
                },
                cancel: function() {}
            }
        });
        return false;
    });

    // ─── Delete Folder ───
    $(document).on('click', '.js-delete-folder', function(e) {
        e.preventDefault(); e.stopPropagation();
        var $btn = $(this).closest('button.js-delete-folder').length ? $(this).closest('button.js-delete-folder') : $(this);
        var fId = $btn.data('id');
        $.confirm({
            title: 'Delete Folder',
            content: 'Are you sure you want to delete this folder?',
            type: 'red',
            buttons: {
                confirm: {
                    text: 'Delete',
                    btnClass: 'btn-danger',
                    action: function() {
                        $.post('<?= site_url("documents-library/folder/delete") ?>', { id: fId }, function(res) {
                            if (res.error === 'No') { show_success_alert('Folder deleted.'); setTimeout(function(){ location.reload(); }, 600); }
                            else show_error_alert(res.message);
                        }, 'json');
                    }
                },
                cancel: function() {}
            }
        });
        return false;
    });

    // ─── Delete File ───
    $(document).on('click', '.js-delete-file', function() {
        var $row = $(this).closest('tr');
        var fileId = $(this).data('id');
        $.confirm({
            title: 'Delete File',
            content: 'Are you sure you want to delete this file?',
            type: 'red',
            buttons: {
                confirm: {
                    text: 'Delete',
                    btnClass: 'btn-danger',
                    action: function() {
                        $.post('<?= site_url("documents-library/delete") ?>', { id: fileId }, function(res) {
                            if (res.error === 'No') $row.fadeOut(300, function() { $(this).remove(); });
                            else show_error_alert(res.message);
                        }, 'json');
                    }
                },
                cancel: function() {}
            }
        });
    });

    // ─── Folder Access Settings ───
    $(document).on('click', '.js-access-folder', function(e) {
        e.preventDefault(); e.stopPropagation();
        var $btn = $(this).closest('button.js-access-folder').length ? $(this).closest('button.js-access-folder') : $(this);
        var accFolderId = $btn.data('id');
        var accFolderName = $btn.data('name');

        var jcAccess = $.confirm({
            title: '<i class="ri-shield-keyhole-line me-2"></i>Access Settings — ' + escHtml(accFolderName),
            content: '<div class="text-center py-4"><div class="spinner-border spinner-border-sm"></div> Loading...</div>',
            type: 'blue',
            columnClass: 'col-md-8 col-lg-7',
            typeAnimated: true,
            buttons: {
                save: {
                    text: '<i class="ri-save-line me-1"></i> Save Access',
                    btnClass: 'btn-primary',
                    action: function() {
                        var self = this;
                        var rules = [];
                        self.$content.find('tbody tr[data-gid]').each(function() {
                            var gid = $(this).data('gid');
                            var row = { group_id: gid };
                            $(this).find('.acc-perm').each(function() {
                                row[$(this).data('perm')] = $(this).is(':checked') ? 1 : 0;
                            });
                            if (row.can_view || row.can_upload || row.can_download || row.can_delete) {
                                rules.push(row);
                            }
                        });

                        var postData = {};
                        postData.folder_id = accFolderId;
                        postData.is_public = self.$content.find('#accIsPublic').is(':checked') ? 1 : 0;
                        rules.forEach(function(r, i) {
                            postData['rules[' + i + '][group_id]'] = r.group_id;
                            postData['rules[' + i + '][can_view]'] = r.can_view;
                            postData['rules[' + i + '][can_upload]'] = r.can_upload;
                            postData['rules[' + i + '][can_download]'] = r.can_download;
                            postData['rules[' + i + '][can_delete]'] = r.can_delete;
                        });

                        $.post('<?= site_url("documents-library/access/save") ?>', postData, function(res) {
                            if (res.error === 'No') { show_success_alert('Access settings saved.'); setTimeout(function(){ location.reload(); }, 600); }
                            else show_error_alert(res.message || 'Failed to save.');
                        }, 'json');
                    }
                },
                cancel: function() {}
            },
            onContentReady: function() {
                var self = this;
                $.get('<?= site_url("documents-library/access") ?>/' + accFolderId, function(res) {
                    var groups = res.groups || [];
                    var access = res.access || {};
                    var folder = res.folder || {};

                    var html = '';
                    html += '<div class="form-check mb-3">';
                    html += '<input type="checkbox" id="accIsPublic" class="form-check-input" value="1"' + ((parseInt(folder.is_public)||0) ? ' checked' : '') + '>';
                    html += '<label class="form-check-label" for="accIsPublic"><strong>Public</strong> — visible to all users regardless of group</label>';
                    html += '</div>';
                    html += '<hr>';
                    html += '<h6 class="fw-bold mb-2">Group Access</h6>';
                    html += '<p class="text-muted small mb-3">Set permissions per group. Groups without any checkbox ticked will have no access.</p>';
                    html += '<div class="table-responsive"><table class="table table-sm table-bordered align-middle mb-0">';
                    html += '<thead class="table-light"><tr><th>Group</th><th class="text-center" style="width:80px;">View</th><th class="text-center" style="width:80px;">Upload</th><th class="text-center" style="width:80px;">Download</th><th class="text-center" style="width:80px;">Delete</th></tr></thead><tbody>';

                    groups.forEach(function(g) {
                        var gid = parseInt(g.id);
                        var rule = access[gid] || {};
                        html += '<tr data-gid="' + gid + '">';
                        html += '<td>' + (g.display_name || g.name || 'Group #' + gid) + '</td>';
                        ['can_view','can_upload','can_download','can_delete'].forEach(function(perm) {
                            var checked = parseInt(rule[perm] || 0) ? ' checked' : '';
                            html += '<td class="text-center"><input type="checkbox" class="form-check-input acc-perm" data-perm="' + perm + '"' + checked + '></td>';
                        });
                        html += '</tr>';
                    });

                    html += '</tbody></table></div>';
                    self.setContent(html);
                }, 'json');
            }
        });
        return false;
    });

    // ─── Preview ───
    $(document).on('click', '.js-preview-file', function() {
        var id = $(this).data('id');
        var jcPreview = $.confirm({
            title: 'Preview',
            content: '<div class="text-center py-5"><div class="spinner-border spinner-border-sm"></div></div>',
            columnClass: 'col-md-8 col-lg-7',
            type: 'blue',
            typeAnimated: true,
            buttons: {
                download: {
                    text: '<i class="ri-download-line me-1"></i> Download',
                    btnClass: 'btn-primary',
                    action: function() {
                        window.open('<?= site_url("documents-library/download") ?>/' + id, '_blank');
                        return false;
                    }
                },
                close: function() {}
            },
            onContentReady: function() {
                var self = this;
                $.get('<?= site_url("documents-library/preview") ?>/' + id, function(f) {
                    var isImg = ['jpg','jpeg','png','gif','webp','svg'].indexOf(f.ext) !== -1;
                    var isPdf = f.ext === 'pdf';
                    var body = '';
                    if (isImg) body = '<div class="text-center p-3"><img src="' + f.url + '" class="img-fluid rounded" style="max-height:70vh;"></div>';
                    else if (isPdf) body = '<iframe src="' + f.url + '" style="width:100%;height:70vh;border:0;"></iframe>';
                    else body = '<div class="text-center py-5"><p>Preview not available.</p></div>';
                    body += '<div class="text-muted small mt-2 text-center">' + escHtml(f.size + ' · ' + (f.uploaded || '')) + '</div>';
                    self.setTitle(escHtml(f.name));
                    self.setContent(body);
                });
            }
        });
    });

    // ─── Search ───
    $('#btnSearch').on('click', doSearch);
    $('#globalSearch').on('keydown', function(e) { if (e.key === 'Enter') doSearch(); });

    function doSearch() {
        var q = $('#globalSearch').val().trim();
        if (q.length < 2) return;
        $.get('<?= site_url("documents-library/search") ?>', { q: q }, function(res) {
            var files = res.files || [];
            var html = '';
            if (!files.length) {
                html = '<div class="text-center py-4 text-muted small">No files found for "' + q + '"</div>';
            } else {
                html = '<table class="table table-hover table-sm align-middle mb-0"><tbody>';
                files.forEach(function(f) {
                    html += '<tr><td class="ps-3"><i class="ri-file-line me-2 text-muted"></i>' + f.original_name + '</td><td class="text-muted small">' + (f.folder_name || 'Root') + '</td><td class="text-end pe-3"><a href="<?= site_url("documents-library/download") ?>/' + f.id + '" class="btn btn-sm btn-outline-primary"><i class="ri-download-line"></i></a></td></tr>';
                });
                html += '</tbody></table>';
            }
            $('#searchBody').html(html);
            $('#searchResults').show();
        }, 'json');
    }
    $('#btnCloseSearch').on('click', function() { $('#searchResults').hide(); $('#globalSearch').val(''); });
});
</script>

<style>
/* ── Folder Cards ── */
.dlb-folder-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 1rem .75rem .65rem;
    text-align: center;
    transition: all .2s ease;
    position: relative;
    height: 100%;
}
.dlb-folder-card:hover {
    border-color: #4f46e5;
    box-shadow: 0 4px 16px rgba(79,70,229,.1);
    transform: translateY(-2px);
}
.dlb-folder-icon { font-size: 2rem; margin-bottom: .4rem; }
.dlb-folder-name { font-size: .82rem; font-weight: 700; color: #111827; margin-bottom: .15rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.dlb-folder-meta { font-size: .68rem; color: #9ca3af; }

/* Folder action buttons — top-right, hidden until hover */
.dlb-folder-actions {
    position: absolute;
    top: 4px; right: 4px;
    display: none;
    gap: 2px;
    z-index: 2;
}
.dlb-folder-card:hover .dlb-folder-actions { display: flex; }
.dlb-folder-actions .btn {
    width: 24px; height: 24px;
    padding: 0; display: inline-flex;
    align-items: center; justify-content: center;
    border-radius: 6px; font-size: .78rem;
    border: none;
    transition: all .15s;
    color: #fff;
}
.dlb-folder-actions .btn.text-primary { background: #4f46e5; color: #fff !important; }
.dlb-folder-actions .btn.text-primary:hover { background: #4338ca; }
.dlb-folder-actions .btn.text-muted { background: #64748b; color: #fff !important; }
.dlb-folder-actions .btn.text-muted:hover { background: #475569; }
.dlb-folder-actions .btn.text-danger { background: #ef4444; color: #fff !important; }
.dlb-folder-actions .btn.text-danger:hover { background: #dc2626; }

/* ── File Table ── */
.dlb-ftbl { font-size: .8rem; border-collapse: separate; border-spacing: 0; }
.dlb-ftbl-th {
    font-size: .7rem;
    text-transform: uppercase;
    letter-spacing: .05em;
    color: #64748b;
    font-weight: 700;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0 !important;
    padding: 11px 10px;
    white-space: nowrap;
}
.dlb-ftbl-row td { padding: 8px 10px; border-bottom: 1px solid #f1f5f9 !important; transition: background .12s; }
.dlb-ftbl-row:hover td { background: #f8fafc; }
.dlb-ftbl-row:last-child td { border-bottom: none !important; }
.dlb-fcell { color: #64748b; font-size: .78rem; white-space: nowrap; }
.min-w-0 { min-width: 0; }

/* file icon chip */
.dlb-ficon {
    width: 30px; height: 30px; flex-shrink: 0;
    display: inline-flex; align-items: center; justify-content: center;
    border-radius: 7px; font-size: .9rem;
}
.dlb-fname { font-size: .8rem; font-weight: 600; color: #1e293b; max-width: 340px; }

/* action buttons — solid colored, same style as folder hover buttons */
.dlb-fact-wrap { display: flex; gap: 3px; justify-content: flex-end; }
.dlb-fact-btn {
    width: 24px; height: 24px;
    display: inline-flex; align-items: center; justify-content: center;
    border-radius: 6px; font-size: .78rem;
    border: none;
    color: #fff; cursor: pointer; text-decoration: none;
    transition: all .15s;
}
.dlb-fact-preview { background: #0ea5e9; }
.dlb-fact-preview:hover { background: #0284c7; color: #fff; }
.dlb-fact-download { background: #4f46e5; }
.dlb-fact-download:hover { background: #4338ca; color: #fff; }
.dlb-fact-delete { background: #ef4444; }
.dlb-fact-delete:hover { background: #dc2626; color: #fff; }

/* ── Dropzone ── */
.dlb-dropzone {
    border: 2px dashed #d1d5db;
    border-radius: 12px;
    padding: 2rem;
    text-align: center;
    transition: all .2s ease;
    cursor: pointer;
}
.dlb-dropzone--active, .dlb-dropzone:hover {
    border-color: #4f46e5;
    background: rgba(79,70,229,.04);
}
</style>

<?php echo $this->endSection(); ?>
