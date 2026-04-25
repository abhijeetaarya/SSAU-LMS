<?php
$count = !empty($arDuplicateLeads) ? count($arDuplicateLeads) : 0;
$feedbackColors = [
    'open'   => 'warning',
    'closed' => 'danger',
    'won'    => 'success',
];
?>
<div class="row">
    <div class="col-12">
        <div class="card border-0 shadow-sm" style="border-radius:14px;">
            <div class="card-header d-flex align-items-center justify-content-between py-3 px-4 border-bottom"
                 style="background:transparent; border-radius:14px 14px 0 0;">
                <div class="d-flex align-items-center gap-2">
                    <i class="ti ti-copy fs-5 text-warning"></i>
                    <span class="fw-semibold text-body fs-6">Duplicate Leads</span>
                    <?php if ($count > 0): ?>
                    <span class="badge bg-label-warning ms-1"><?php echo $count; ?> found</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0" style="font-size:.85rem;">
                        <thead class="table-light">
                            <tr>
                                <th class="px-3" style="width:44px;">#</th>
                                <th>LMSID</th>
                                <th style="white-space:nowrap;">Created</th>
                                <th>Customer</th>
                                <th style="white-space:nowrap;">Phone</th>
                                <th style="white-space:nowrap;">Mobile</th>
                                <th>Email</th>
                                <th>Address</th>
                                <th>Feedback</th>
                                <th style="white-space:nowrap;">Closer Reason</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($count > 0): ?>
                            <?php $sno = 1; foreach ($arDuplicateLeads as $lead): ?>
                            <tr>
                                <td class="px-3 text-muted"><?php echo $sno; ?></td>

                                <td>
                                    <span class="badge bg-label-primary fw-semibold" style="letter-spacing:.3px;">
                                        <?php echo esc($lead['lead_id']); ?>
                                    </span>
                                </td>

                                <td class="text-muted" style="white-space:nowrap;">
                                    <?php echo date_display($lead['create_date']); ?>
                                </td>

                                <td>
                                    <span class="fw-medium text-body">
                                        <?php echo esc($lead['customer_name']); ?>
                                    </span>
                                </td>

                                <td class="text-muted">
                                    <?php if (!empty($lead['phone_no'])): ?>
                                    <i class="ti ti-phone me-1 text-secondary" style="font-size:.75rem;"></i><?php echo esc($lead['phone_no']); ?>
                                    <?php else: ?>—<?php endif; ?>
                                </td>

                                <td class="text-muted">
                                    <?php if (!empty($lead['mobile_no'])): ?>
                                    <i class="ti ti-device-mobile me-1 text-secondary" style="font-size:.75rem;"></i><?php echo esc($lead['mobile_no']); ?>
                                    <?php else: ?>—<?php endif; ?>
                                </td>

                                <td class="text-muted">
                                    <?php if (!empty($lead['email'])): ?>
                                    <i class="ti ti-mail me-1 text-secondary" style="font-size:.75rem;"></i><?php echo esc($lead['email']); ?>
                                    <?php else: ?>—<?php endif; ?>
                                </td>

                                <td>
                                    <?php if (!empty($lead['address'])): ?>
                                    <span class="text-muted" title="<?php echo esc($lead['address']); ?>" style="max-width:160px; display:inline-block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; vertical-align:bottom;">
                                        <?php echo esc($lead['address']); ?>
                                    </span>
                                    <?php else: ?>—<?php endif; ?>
                                </td>

                                <td>
                                    <?php
                                    $fb    = strtolower(trim($lead['feedback'] ?? ''));
                                    $color = $feedbackColors[$fb] ?? 'secondary';
                                    ?>
                                    <?php if (!empty($fb)): ?>
                                    <span class="badge bg-label-<?php echo $color; ?> text-capitalize">
                                        <?php echo esc($lead['feedback']); ?>
                                    </span>
                                    <?php else: ?>
                                    <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php if (!empty($lead['closer_reason'])): ?>
                                    <span class="badge bg-label-secondary">
                                        <?php echo esc($lead['closer_reason']); ?>
                                    </span>
                                    <?php else: ?>
                                    <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php $sno++; endforeach; ?>
                            <?php else: ?>
                            <tr>
                                <td colspan="10" class="text-center py-5 text-muted">
                                    <i class="ti ti-checks d-block mb-2" style="font-size:2rem; color:#aaa;"></i>
                                    No duplicate leads found.
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
