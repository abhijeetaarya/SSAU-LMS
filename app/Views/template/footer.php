<!-- Footer -->
<footer class="content-footer footer bg-footer-theme">
	<div class="container-xxl">
		<div class="footer-container d-flex align-items-center justify-content-between py-4 flex-md-row flex-column">
			<div class="mb-2 mb-md-0">
				&#169; Copyright
				<script>
					document.write(new Date().getFullYear());
				</script>
				<a href="<?php echo esc($appConfig->website);?>" target="_blank" class="footer-link fw-medium"><?php echo esc($appConfig->company_name);?></a> All Rights Reserved.
			</div>
		</div>
	</div>
</footer>
<!-- / Footer -->

<!-- Write to Us floating button -->
<a href="<?= base_url('write-to-us') ?>" class="wtu-fab" data-bs-toggle="tooltip" data-bs-placement="left" title="Write to Us — Submit a request">
    <i class="fas fa-pen-fancy"></i>
</a>
<style>
.wtu-fab{position:fixed;bottom:24px;right:24px;width:48px;height:48px;border-radius:50%;
    background:linear-gradient(135deg,#f97316,#ea580c);color:#fff;display:flex;align-items:center;justify-content:center;
    font-size:1rem;text-decoration:none;z-index:1040;
    box-shadow:0 4px 16px rgba(249,115,22,.35);transition:all .25s;}
.wtu-fab:hover{transform:scale(1.1);box-shadow:0 6px 24px rgba(249,115,22,.45);color:#fff;}
@media(max-width:767px){.wtu-fab{bottom:16px;right:16px;width:42px;height:42px;font-size:.9rem;}}
</style>