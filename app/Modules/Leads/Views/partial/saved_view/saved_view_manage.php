<?php $rows = $rows ?? []; ?>
<form id="offcanvas_form" method="post" action="<?= site_url('leads-saved-view/reorder_views') ?>">
	<?= csrf_field() ?>
	<div class="alert alert-info py-2">
		Drag & drop to reorder <strong>your</strong> views. (Shared views are not reorderable.)
	</div>
	<ul class="list-group mb-3" id="viewSortList">
		<?php foreach ($rows as $r): ?>
		<li class="list-group-item d-flex align-items-center gap-2" data-id="<?= (int)$r['id'] ?>">
			<i class="ri ri-arrow-up-down-fill"></i>
			<div class="flex-grow-1">
				<?= esc($r['view_name']) ?>
				<?php if ((int)$r['is_default'] === 1): ?>
				<span class="badge bg-primary ms-2">Default</span>
				<?php endif; ?>
			</div>
		</li>
		<?php endforeach; ?>
	</ul>
</form>

<script>
(function(){
	const list = document.getElementById('viewSortList');
	if (!list) return;

	let dragEl = null;

	[...list.children].forEach(li => {
		li.draggable = true;

		li.addEventListener('dragstart', () => {
		  dragEl = li;
		  li.classList.add('opacity-50');
		});

		li.addEventListener('dragend', () => {
		  li.classList.remove('opacity-50');
		});

		li.addEventListener('dragover', (e) => e.preventDefault());

		li.addEventListener('drop', (e) => {
			e.preventDefault();
			if (!dragEl || dragEl === li) return;

			const rect = li.getBoundingClientRect();
			const after = (e.clientY - rect.top) > rect.height / 2;
			li.parentNode.insertBefore(dragEl, after ? li.nextSibling : li);
		});
	});

	// ✅ KEY: whenever the form submits (no matter who triggers it),
	// inject ids[] before the request is sent.
	$(document).off('submit.savedViewReorder').on('submit.savedViewReorder', '#offcanvas_form', function(){
		const $form = $(this);

		// remove old ids
		$form.find('input[name="ids[]"]').remove();

		// add current order
		$('#viewSortList .list-group-item').each(function(){
			$form.append(`<input type="hidden" name="ids[]" value="${$(this).data('id')}">`);
		});
	});
	
	// Register hook for this offcanvas content
	window.__appOffcanvasBeforeSubmit = function($form){
		if (!$form || !$form.length) return;
		if ($form.attr('id') !== 'offcanvas_form') return;

		// Only apply for reorder page (optional safety)
		// if ($form.attr('action').indexOf('reorder_views') === -1) return;

		$form.find('input[name="ids[]"]').remove();

		$('#viewSortList .list-group-item').each(function(){
			const id = $(this).data('id');
			$form.append(`<input type="hidden" name="ids[]" value="${id}">`);
		});
	};

	// Cleanup hook when offcanvas closes (important!)
	$(document).one('hidden.bs.offcanvas', function(){
		window.__appOffcanvasBeforeSubmit = null;
	});
	
})();
</script>
