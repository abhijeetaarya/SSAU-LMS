<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<?php
    $serial     = $serial ?? [];
    $serialNo   = $serial['serial_number'] ?? '-';
    $history    = $history ?? [];
?>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row gy-4">
        <div class="col-12">

            <!-- Page Header -->
            <div class="inv-page-header">
                <div>
                    <h5><i class="fa fa-clock-rotate-left me-1"></i> Serial Number: <code><?php echo esc($serialNo); ?></code></h5>
                    <small class="text-muted">Complete tracking history for this serial number</small>
                </div>
                <div>
                    <a href="<?php echo site_url('inventory/serial'); ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="fa fa-arrow-left me-1"></i> Back
                    </a>
                </div>
            </div>

            <!-- Info Card -->
            <div class="inv-customer-card">
                <div class="row g-3">
                    <div class="col-sm-6 col-md-3">
                        <div class="inv-lbl">Product</div>
                        <div class="fw-semibold"><?php echo esc($serial['product_name'] ?? '-'); ?></div>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <div class="inv-lbl">Brand / Size / Model</div>
                        <div><?php echo esc(($serial['brand_name'] ?? '') . ' / ' . ($serial['size_name'] ?? '') . ' / ' . ($serial['model_name'] ?? '')); ?></div>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <div class="inv-lbl">Current Status</div>
                        <div>
                            <?php
                                $statusMap = [
                                    'in_stock' => 'paid', 'allocated' => 'info', 'dispatched' => 'partial',
                                    'installed' => 'success', 'returned' => 'warning', 'damaged' => 'unpaid'
                                ];
                                $st  = $serial['status'] ?? 'unknown';
                                $cls = $statusMap[$st] ?? 'secondary';
                            ?>
                            <span class="inv-badge inv-badge-<?php echo $cls; ?>"><?php echo esc(str_replace('_', ' ', $st)); ?></span>
                        </div>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <div class="inv-lbl">Warehouse</div>
                        <div><?php echo esc($serial['warehouse_name'] ?? '-'); ?></div>
                    </div>
                </div>
            </div>

            <!-- Timeline History -->
            <div class="inv-form-card">
                <div class="inv-form-card-head">
                    <i class="fa fa-list-timeline"></i> Status History
                </div>
                <div class="inv-form-card-body">
                    <?php if (!empty($history)): ?>
                    <div class="timeline-container">
                        <?php foreach ($history as $idx => $h): ?>
                        <div class="d-flex mb-3 <?php echo ($idx === 0) ? '' : 'border-top pt-3'; ?>">
                            <div class="flex-shrink-0 me-3 text-center" style="width:40px;">
                                <div class="rounded-circle bg-label-primary d-flex align-items-center justify-content-center" style="width:36px;height:36px;">
                                    <i class="fa fa-<?php
                                        $icons = [
                                            'created' => 'plus', 'in_stock' => 'warehouse', 'allocated' => 'user-check',
                                            'dispatched' => 'truck', 'installed' => 'check-circle', 'returned' => 'rotate-left',
                                            'damaged' => 'exclamation-triangle', 'transferred' => 'right-left'
                                        ];
                                        echo $icons[$h['action'] ?? ''] ?? 'circle-dot';
                                    ?> fa-xs"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <strong class="small"><?php echo esc(ucfirst(str_replace('_', ' ', $h['action'] ?? '-'))); ?></strong>
                                        <?php if (!empty($h['details'])): ?>
                                        <p class="text-muted small mb-0"><?php echo esc($h['details']); ?></p>
                                        <?php endif; ?>
                                        <?php if (!empty($h['from']) || !empty($h['to'])): ?>
                                        <p class="text-muted small mb-0">
                                            <?php if (!empty($h['from'])): ?>From: <?php echo esc($h['from']); ?><?php endif; ?>
                                            <?php if (!empty($h['to'])): ?> &rarr; To: <?php echo esc($h['to']); ?><?php endif; ?>
                                        </p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-end text-muted small flex-shrink-0" style="min-width:140px;">
                                        <div><?php echo esc($h['created_at'] ?? '-'); ?></div>
                                        <?php if (!empty($h['user_name'])): ?>
                                        <div><i class="fa fa-user fa-xs me-1"></i><?php echo esc($h['user_name']); ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="text-muted text-center py-4">
                        <i class="fa fa-info-circle me-1"></i> No history records found for this serial number.
                    </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</div>

<?php echo $this->endSection();?>
