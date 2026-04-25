<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>
<?php
$products = $products ?? [];
$brands   = $brands ?? [];
$sizes    = $sizes ?? [];
$models   = $models ?? [];
$docTypes = $docTypes ?? [];
?>

<link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">

<div class="container-xxl flex-grow-1 container-p-y">
	<div class="row gy-6">
		<div class="col-md-12">
			<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-3 gap-4 gap-md-0">
				<div class="d-flex flex-column justify-content-center">
					 <h4 class="mb-0 fw-bold">Product Documents</h4>
					<p class="text-muted mb-0 small">Search and download product datasheets, warranties, and specifications</p>
				</div>
			</div>
		</div>
	</div>
	<div class="row">
		<div class="col-md-12">
			<!-- Filter Card -->
			<div class="card border-0 shadow-sm mb-4">
				<div class="card-body py-3">
					<div class="row g-2 align-items-end">
						<div class="col-md-2">
							<label class="form-label small fw-semibold mb-1">Product</label>
							<select id="fProduct" class="form-select form-select-sm js-cascade-filter" data-level="product">
								<option value="">All Products</option>
								<?php foreach ($products as $p): ?>
								<option value="<?= (int) $p['id'] ?>"><?= esc($p['name']) ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="col-md-2">
							<label class="form-label small fw-semibold mb-1">Brand</label>
							<select id="fBrand" class="form-select form-select-sm js-cascade-filter" data-level="brand">
								<option value="">All Brands</option>
								<?php foreach ($brands as $b): ?>
								<option value="<?= (int) $b['id'] ?>" data-pid="<?= (int) $b['pid'] ?>"><?= esc($b['brand']) ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="col-md-2">
							<label class="form-label small fw-semibold mb-1">Size</label>
							<select id="fSize" class="form-select form-select-sm js-cascade-filter" data-level="size">
								<option value="">All Sizes</option>
								<?php foreach ($sizes as $s): ?>
								<option value="<?= (int) $s['id'] ?>" data-pid="<?= (int) $s['pid'] ?>" data-pbid="<?= (int) $s['pbid'] ?>"><?= esc($s['size']) ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="col-md-2">
							<label class="form-label small fw-semibold mb-1">Model</label>
							<select id="fModel" class="form-select form-select-sm js-cascade-filter" data-level="model">
								<option value="">All Models</option>
								<?php foreach ($models as $m): ?>
								<option value="<?= (int) $m['id'] ?>" data-pid="<?= (int) $m['pid'] ?>" data-pbid="<?= (int) $m['pbid'] ?>" data-psid="<?= (int) $m['psid'] ?>"><?= esc($m['model']) ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="col-md-2">
							<label class="form-label small fw-semibold mb-1">Doc Type</label>
							<select id="fDocType" class="form-select form-select-sm">
								<option value="">All Types</option>
								<?php foreach ($docTypes as $dt): ?>
								<option value="<?= esc($dt['doc_type']) ?>"><?= esc($dt['doc_type']) ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="col-md-2 d-flex gap-2">
							<button type="button" class="btn btn-sm btn-primary flex-fill" id="btnApplyFilter">
								<i class="ri-filter-line me-1"></i> Filter
							</button>
							<button type="button" class="btn btn-sm btn-outline-secondary" id="btnResetFilter" title="Reset">
								<i class="ri-refresh-line"></i>
							</button>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
	<div class="row">
		<div class="col-md-12">
			<!-- DataTable Card -->
			<div class="card">
				<div class="card-body">
					<div class="table-responsive">
						<table id="docTable" class="table table-hover align-middle mb-0" style="width:100%;">
							<thead class="table-light">
								<tr>
									<th>Product</th>
									<th>Brand</th>
									<th>Size</th>
									<th>Model</th>
									<th>Doc Type</th>
									<th>File Name</th>
									<th class="text-end" style="width:120px;">Actions</th>
								</tr>
							</thead>
							<tbody></tbody>
						</table>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script>
$(function() {
    // ─── DataTable ───
    var table = $('#docTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '<?= site_url("product-documents/datatable") ?>',
            type: 'POST',
            data: function(d) {
                d.product_id = $('#fProduct').val();
                d.brand_id   = $('#fBrand').val();
                d.size_id    = $('#fSize').val();
                d.model_id   = $('#fModel').val();
                d.doc_type   = $('#fDocType').val();
                d['<?= csrf_token() ?>'] = '<?= csrf_hash() ?>';
            }
        },
        columns: [
            { data: 'product' },
            { data: 'brand' },
            { data: 'size' },
            { data: 'model' },
            { data: 'doc_type', orderable: false },
            { data: 'file_name', orderable: false },
            { data: 'actions', orderable: false, className: 'text-end' }
        ],
        pageLength: 25,
        lengthMenu: [10, 25, 50, 100],
        order: [[0, 'asc']],
        language: {
            emptyTable: '<div class="text-center py-4"><i class="ri-file-search-line d-block mb-2" style="font-size:2rem;color:#ccc;"></i>No documents found</div>',
            processing: '<div class="spinner-border spinner-border-sm text-primary"></div>'
        },
        dom: '<"row align-items-center mb-3"<"col-sm-6"l><"col-sm-6"f>>rt<"row align-items-center mt-3"<"col-sm-5"i><"col-sm-7"p>>'
    });

    // ─── Filter Apply / Reset ───
    $('#btnApplyFilter').on('click', function() { table.draw(); });
    $('#btnResetFilter').on('click', function() {
        $('#fProduct, #fBrand, #fSize, #fModel, #fDocType').val('');
        table.draw();
    });

    // ─── Cascading Filters ───
    $('#fProduct').on('change', function() {
        var pid = $(this).val();
        filterOptions('#fBrand', 'pid', pid);
        filterOptions('#fSize', 'pid', pid);
        filterOptions('#fModel', 'pid', pid);
    });
    $('#fBrand').on('change', function() {
        var pbid = $(this).val();
        filterOptions('#fSize', 'pbid', pbid);
        filterOptions('#fModel', 'pbid', pbid);
    });
    $('#fSize').on('change', function() {
        var psid = $(this).val();
        filterOptions('#fModel', 'psid', psid);
    });

    function filterOptions(selector, dataAttr, value) {
        var $sel = $(selector);
        var current = $sel.val();
        $sel.find('option').each(function() {
            if (this.value === '') return;
            var match = !value || $(this).data(dataAttr) == value;
            $(this).toggle(match);
            if (!match && this.value === current) $sel.val('');
        });
    }

    // ─── Preview ───
    $(document).on('click', '.js-preview-doc', function() {
        var id = $(this).data('id');
        var previewUrl = '';

        $.confirm({
            title: '<i class="ri-eye-line me-2"></i>Document Preview',
            content: '<div class="text-center py-5 text-muted"><div class="spinner-border spinner-border-sm"></div> Loading...</div>',
            columnClass: 'col-md-8 col-lg-7',
            type: 'blue',
            typeAnimated: true,
            buttons: {
                download: {
                    text: '<i class="ri-download-line me-1"></i> Download',
                    btnClass: 'btn-primary',
                    action: function() {
                        if (previewUrl) window.open(previewUrl, '_blank');
                        return false;
                    }
                },
                close: function() {}
            },
            onContentReady: function() {
                var self = this;
                $.get('<?= site_url("product-documents/preview") ?>/' + id, function(doc) {
                    previewUrl = doc.url;
                    var ext = (doc.name || '').split('.').pop().toLowerCase();
                    var isImg = ['jpg','jpeg','png','gif','webp','svg'].indexOf(ext) !== -1;
                    var isPdf = ext === 'pdf';
                    var body = '';

                    if (isImg) {
                        body = '<div class="text-center p-3"><img src="' + doc.url + '" class="img-fluid rounded" style="max-height:70vh;" alt="' + escHtml(doc.name) + '"></div>';
                    } else if (isPdf) {
                        body = '<iframe src="' + doc.url + '" style="width:100%;height:70vh;border:0;"></iframe>';
                    } else {
                        body = '<div class="text-center py-5"><i class="ri-file-line d-block mb-2" style="font-size:3rem;color:#ccc;"></i><p class="text-muted">Preview not available for this file type.</p></div>';
                    }

                    var meta = [doc.product, doc.brand, doc.model, doc.doc_type].filter(Boolean).join(' / ');
                    if (meta) body += '<div class="text-muted small mt-2 text-center">' + escHtml(meta) + '</div>';

                    self.setTitle('<i class="ri-eye-line me-2"></i>' + escHtml(doc.name || 'Document Preview'));
                    self.setContent(body);
                });
            }
        });
    });
});
</script>

<?php echo $this->endSection(); ?>
