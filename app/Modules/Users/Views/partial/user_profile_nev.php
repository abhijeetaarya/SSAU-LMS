<div class="nav-align-top">
	<ul class="nav nav-pills flex-column flex-md-row mb-6 gap-2 gap-lg-0">
		<li class="nav-item">
			<a class="nav-link <?php echo ($page=="user-profile" ? "active" : "");?> waves-effect waves-light" href="<?php echo base_url('user-profile');?>"><i class="icon-base ri ri-group-line icon-sm me-1_5"></i>Personal details</a>
		</li>
		<li class="nav-item">
			<a class="nav-link <?php echo ($page=="bank-detail" ? "active" : "");?> waves-effect waves-light" href="<?php echo base_url('user-profile/bank-detail');?>">
				<i class="icon-base ri ri-bookmark-line icon-sm me-1_5"></i>Bank details
			</a>
		</li>
		<?php if ( auth()->user()->id == $arUserInfo['id']){ ?>
		<li class="nav-item">
			<a class="nav-link <?php echo ($page=="change-password" ? "active" : "");?> waves-effect waves-light" href="<?php echo base_url('user-profile/change-password');?>">
				<i class="icon-base ri ri-lock-line icon-sm me-1_5"></i> Security
			</a>
		</li>
		<?php } ?>
		<?php if (auth()->user()->inGroup('superadmin', 'manager')){ ?>
		<li class="nav-item">
			<a class="nav-link <?php echo ($page=="employment-status" ? "active" : "");?> waves-effect waves-light" href="<?php echo base_url('user-profile/employment-status');?>"><i class="icon-base ri ri-notification-4-line icon-sm me-1_5"></i>Employment status</a>
		</li>
		<?php } ?>
		<li class="nav-item">
			<a class="nav-link <?php echo ($page=="documents" ? "active" : "");?> waves-effect waves-light" href="<?php echo base_url('user-profile/documents');?>"><i class="icon-base ri ri-link-m icon-sm me-1_5"></i>Document</a>
		</li>
		<?php if ( auth()->user()->id == $arUserInfo['id']){ ?>
		<li class="nav-item">
			<a class="nav-link <?php echo ($page=="api-tokens" ? "active" : "");?> waves-effect waves-light" href="<?php echo base_url('user-profile/api-tokens');?>"><i class="icon-base ri ri-key-2-line icon-sm me-1_5"></i>API Tokens</a>
		</li>
		<?php } ?>
	</ul>
</div>