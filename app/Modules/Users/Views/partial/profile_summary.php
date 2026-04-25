<style>
.profile-image-wrapper{
    position: relative;
    width: 120px;
    height: 120px;
}
.profile-image{
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 12px;
}
.profile-spinner{
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(255,255,255,.65);
    backdrop-filter: blur(2px);
    border-radius: 12px;
    z-index: 2;
}
</style>
<div class="row">
	<div class="col-12">
		<div class="card mb-6">
			<div class="user-profile-header-banner">
				<img src="<?php echo base_url("public/assets/img/pages/profile-banner.png")?>" alt="Profile banner" class="rounded-top" style="height: 100px;">
			</div>
			<div class="user-profile-header d-flex flex-column flex-lg-row text-sm-start text-center mb-4">
				<div class="flex-shrink-0 mt-n2 mx-sm-0 mx-auto">
					<?php if($arUserInfo['profile_pic'] == ""){?>
					<img src="<?php echo base_url("public/assets/img/avatars/1.png");?>" alt="user image" class="d-block h-auto ms-0 ms-sm-5 rounded user-profile-img">
					<?php }else{ ?>
					<img src="<?php echo $arUserInfo['profile_pic'];?>" alt="user image" class="d-block h-auto ms-0 ms-sm-5 rounded user-profile-img">	
					<?php } ?>
					<label for="upload" class="btn btn-sm btn-primary waves-effect waves-light">
						<span class="d-none d-sm-block">Upload new photo</span>
						<i class="icon-base ri ri-upload-2-line d-block d-sm-none"></i>
						<input type="file" id="upload" class="account-file-input" hidden="" accept="image/png, image/jpeg">
					</label>
					<div class="profile-spinner d-none">
						<div class="spinner-border text-primary" role="status"></div>
					</div>
				</div>
				<div class="flex-grow-1 mt-3 mt-lg-5">
					<div class="d-flex align-items-md-end align-items-sm-start align-items-center justify-content-md-between justify-content-start mx-5 flex-md-row flex-column gap-4">
						<div class="user-profile-info">
							<h4 class="mb-2 mt-lg-6"><?php echo esc($arUserInfo['alias_name']);?></h4>
							<ul class="list-inline mb-0 d-flex align-items-center flex-wrap justify-content-sm-start justify-content-center gap-4">
								<li class="list-inline-item"><i class="icon-base ri ri-palette-line me-2 icon-24px"></i><span class="fw-medium"><?php echo esc($arUserInfo['group_name']);?></span></li>
								<li class="list-inline-item"><i class="icon-base ri ri-calendar-line me-2 icon-24px"></i><span class="fw-medium"> Joined <?php echo esc($arUserInfo['joining_date']);?></span></li>
							</ul>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
<script>

function showProfileSpinner(){
    $('.profile-spinner').removeClass('d-none');
}
function hideProfileSpinner(){
    $('.profile-spinner').addClass('d-none');
}

$('#upload').on('change', function () {
	
	showProfileSpinner();
	
    const file = this.files[0];
    if (!file) return;

    // Basic client-side validation
    if (!['image/jpeg', 'image/png'].includes(file.type)) {
        alert('Only JPG and PNG images are allowed');
        this.value = '';
        return;
    }

    if (file.size > 2 * 1024 * 1024) { // 2MB
        alert('Image size must be less than 2MB');
        this.value = '';
        return;
    }

    // Prepare form data
    const formData = new FormData();
    formData.append('profile_photo', file);
    formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

    $.ajax({
        url			: "<?= site_url('user-profile/upload-profile-photo') ?>",
        type		: "POST",
        data		: formData,
        processData	: false,
        contentType	: false,
        beforeSend	: function () {
            // optional loader
            $('#upload').prop('disabled', true);
        },
        success: function (res) {
            if (res.error === 'No') {
                location.reload(true);
            } else {
                $.alert(res.message || 'Upload failed');
            }
        },
        error: function () {
            $.alert('Something went wrong while uploading');
        },
        complete: function () {
			hideProfileSpinner();
            $('#upload').prop('disabled', false);
        }
    });
});
</script>