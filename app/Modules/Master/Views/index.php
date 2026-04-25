<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>
<link rel="stylesheet" href="<?php echo base_url("public/assets/css/master_box.css");?>" />
<div class="container-xxl flex-grow-1 container-p-y">
	<div class="row g-6">
		<div class="col-xl-12">
			<div class="card">
				<div class="card-body">
					<div class="row main-hover-card">
					<?php foreach (masterMenuCards() as $card): ?>
					<div class="col-md-3 menuboxes">
						<div class="hover-card">
							<div class="image">
								<div class="front-view">
									<img src="<?php echo esc($card['image']); ?>">
									<h3><?php echo esc($card['title']); ?></h3>
								</div>
							</div>
							<div class="details">
								<div class="center">
								<?php 
									$items = $card['items'] ?? [];

									// Sort ASC by 'label'
									usort($items, function($a, $b) {
										return strcmp($a['label'], $b['label']);
									});
								?>
								<?php foreach ($items as $item): ?>
								<a href="<?php echo esc($item['final_url']); ?>" class="panel-btn">
									<?php echo esc($item['label']); ?>
								</a>
								<?php endforeach; ?>
								</div>
							</div>
						</div>
					</div>
					<?php endforeach; ?>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>

<?php echo $this->endSection(); ?>
