<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css");?>" />
<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css");?>" />

<div class="container-xxl flex-grow-1 container-p-y">
  <div class="row gy-6">
    <div class="col-lg-12">

      <div class="card mb-3">
        <div class="card-header">
          <div class="d-flex justify-content-between align-items-center flex-wrap">
            <div>
              <h5 class="mb-0">OpenSolar Products Import</h5>
              <small class="text-muted">Search + select + import into database</small>
            </div>
            <div class="btn-group" role="group">
              <a href="<?php echo base_url('master/product');?>" class="btn btn-xs btn-outline-warning waves-effect">
                Back
              </a>
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-body">

          <?php echo form_open('master/product/search_product', 'id="search_product_form" class="row g-2 mb-3"');?>
            <?= csrf_field(); ?>

            <div class="col-md-3">
              <select name="type" class="form-select form-select-sm">
                <?php foreach (($types ?? []) as $key => $endpoint): ?>
                  <option value="<?= esc($key) ?>"><?= esc(ucfirst($key)) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-5">
              <input type="text" name="search_keyword" value="" class="form-control form-control-sm" placeholder="Search (e.g. fox, tesl, ev...)">
            </div>

            <div class="col-md-2">
              <button class="btn btn-primary w-100" type="submit">Search</button>
            </div>

            <div class="col-md-2">
              <a class="btn btn-outline-secondary w-100" href="<?php echo base_url('master/product/import-from-opensolar'); ?>">Reset</a>
            </div>
          <?php echo form_close();?>

        </div>

        <div class="card-body mt-3" id="search_result"></div>
      </div>

    </div>
  </div>
</div>

<script>
(function(){
  $(document).on('submit', '#search_product_form', function(e){
    e.preventDefault();
    $('#search_result').html("");

    appAjax({
      url      : $('#search_product_form').attr('action'),
      data     : $('#search_product_form').serialize(),
      dataType : 'html',
      onSuccess: function (r) {
        $('#search_result').html(r);
      }
    });
  });
})();
</script>

<?php echo $this->endSection();?>
