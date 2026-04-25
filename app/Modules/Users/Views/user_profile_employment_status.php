<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>
<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/css/pages/page-profile.css");?>">
<div class="container-xxl flex-grow-1 container-p-y">
	<?php echo view('\Modules\Users\Views\\partial\profile_summary', $this->data)?>
	<div class="row fv-plugins-icon-container">
		<div class="col-md-12">
			<?php echo view('\Modules\Users\Views\\partial\user_profile_nev', $this->data)?>
			<?php echo view('\Modules\Users\Views\\partial\employment_status', $this->data)?>
		</div>
	</div>
</div>
<?php echo $this->endSection();?>