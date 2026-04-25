<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<div class="container-fluid py-4">
    <h4 class="fw-bold mb-4"><i class="fas fa-sun me-2 text-warning"></i>Google Solar API — Demo</h4>

    <!-- Input Form -->
    <div class="card mb-4">
        <div class="card-header py-2"><h6 class="mb-0"><i class="fas fa-search me-1"></i> Query Parameters</h6></div>
        <div class="card-body">
            <form method="GET" action="<?= site_url('testing/solar-api') ?>">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Address (for reference)</label>
                        <input type="text" name="address" class="form-control form-control-sm" value="<?= esc($input['address']) ?>" placeholder="e.g. 34 Silverbay Avenue, Point Cook VIC">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Latitude *</label>
                        <input type="text" name="lat" class="form-control form-control-sm" value="<?= esc($input['lat']) ?>" placeholder="-37.8136" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Longitude *</label>
                        <input type="text" name="lng" class="form-control form-control-sm" value="<?= esc($input['lng']) ?>" placeholder="144.9631" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">API Key (leave blank to use app config)</label>
                        <input type="text" name="api_key" class="form-control form-control-sm" value="<?= esc($input['api_key']) ?>" placeholder="AIza...">
                    </div>
                </div>
                <div class="row g-3 mt-1">
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Panel Count</label>
                        <input type="number" name="panels" class="form-control form-control-sm" value="<?= esc($input['panels']) ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">System Size (kW)</label>
                        <input type="text" name="system_kw" class="form-control form-control-sm" value="<?= esc($input['system_kw']) ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">System Cost ($)</label>
                        <input type="text" name="cost" class="form-control form-control-sm" value="<?= esc($input['cost']) ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Import Rate ($/kWh)</label>
                        <input type="text" name="import_rate" class="form-control form-control-sm" value="<?= esc($input['import_rate']) ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Feed-in Tariff ($/kWh)</label>
                        <input type="text" name="feed_in" class="form-control form-control-sm" value="<?= esc($input['feed_in']) ?>">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary btn-sm w-100"><i class="fas fa-bolt me-1"></i>Fetch Solar Data</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-1"></i> <?= esc($error) ?></div>
    <?php endif; ?>

    <?php if ($metrics): ?>
    <!-- Metrics Summary -->
    <div class="card mb-4">
        <div class="card-header py-2"><h6 class="mb-0"><i class="fas fa-solar-panel me-1"></i> Solar Potential (from Google)</h6></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-2">
                    <div class="border rounded p-3 text-center">
                        <div class="text-muted small">Max Panels</div>
                        <div class="fw-bold fs-4 text-primary"><?= $metrics['max_panels'] ?></div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="border rounded p-3 text-center">
                        <div class="text-muted small">Sunshine Hours/yr</div>
                        <div class="fw-bold fs-4 text-warning"><?= number_format($metrics['max_sunshine_hours']) ?></div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="border rounded p-3 text-center">
                        <div class="text-muted small">Usable Roof (m²)</div>
                        <div class="fw-bold fs-4 text-info"><?= number_format($metrics['max_roof_area_m2'], 1) ?></div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="border rounded p-3 text-center">
                        <div class="text-muted small">Annual DC (kWh)</div>
                        <div class="fw-bold fs-4 text-success"><?= number_format($metrics['yearly_dc_kwh']) ?></div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="border rounded p-3 text-center">
                        <div class="text-muted small">Per Panel (kWh/yr)</div>
                        <div class="fw-bold fs-4"><?= number_format($metrics['per_panel_kwh']) ?></div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="border rounded p-3 text-center">
                        <div class="text-muted small">Panel Size</div>
                        <div class="fw-bold"><?= esc($metrics['panel_size']) ?></div>
                        <div class="text-muted small"><?= $metrics['panel_capacity_w'] ?>W</div>
                    </div>
                </div>
            </div>

            <?php if (!empty($metrics['roof_segments'])): ?>
            <h6 class="mt-4 mb-2">Roof Segments</h6>
            <table class="table table-sm table-bordered" style="font-size:.8rem">
                <thead class="table-light"><tr><th>#</th><th>Pitch</th><th>Azimuth</th><th>Area (m²)</th><th>Sunshine hrs</th></tr></thead>
                <tbody>
                <?php foreach ($metrics['roof_segments'] as $i => $seg): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= $seg['pitch'] ?>°</td>
                    <td><?= $seg['azimuth'] ?>°</td>
                    <td><?= $seg['area_m2'] ?></td>
                    <td><?= $seg['sunshine_hours'] ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($roi): ?>
    <!-- ROI Summary -->
    <div class="card mb-4">
        <div class="card-header py-2"><h6 class="mb-0"><i class="fas fa-chart-line me-1"></i> ROI Calculation</h6></div>
        <div class="card-body">
            <div class="row g-3 mb-4">
                <div class="col-md-2">
                    <div class="border rounded p-3 text-center bg-success bg-opacity-10">
                        <div class="text-muted small">Annual Savings</div>
                        <div class="fw-bold fs-4 text-success">$<?= number_format($roi['annual_savings'], 0) ?></div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="border rounded p-3 text-center bg-primary bg-opacity-10">
                        <div class="text-muted small">Payback Period</div>
                        <div class="fw-bold fs-4 text-primary"><?= $roi['payback_years'] ?> yrs</div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="border rounded p-3 text-center bg-warning bg-opacity-10">
                        <div class="text-muted small">25-Year Savings</div>
                        <div class="fw-bold fs-4 text-warning">$<?= number_format($roi['total_25yr_savings'], 0) ?></div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="border rounded p-3 text-center bg-info bg-opacity-10">
                        <div class="text-muted small">25-Year ROI</div>
                        <div class="fw-bold fs-4 text-info"><?= $roi['roi_pct'] ?>%</div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="border rounded p-3 text-center">
                        <div class="text-muted small">Annual Generation</div>
                        <div class="fw-bold fs-5"><?= number_format($roi['annual_ac_kwh']) ?> kWh</div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="border rounded p-3 text-center">
                        <div class="text-muted small">CO₂ Offset</div>
                        <div class="fw-bold fs-5"><?= $roi['co2_offset_tonnes'] ?> t/yr</div>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <h6>Energy Breakdown</h6>
                    <table class="table table-sm" style="font-size:.82rem">
                        <tr><td>Annual DC Generation</td><td class="text-end fw-semibold"><?= number_format($roi['annual_dc_kwh']) ?> kWh</td></tr>
                        <tr><td>Annual AC Generation (after inverter)</td><td class="text-end fw-semibold"><?= number_format($roi['annual_ac_kwh']) ?> kWh</td></tr>
                        <tr><td>Self-Consumption (<?= $roi['assumptions']['self_consume'] ?>%)</td><td class="text-end fw-semibold"><?= number_format($roi['self_consumption_kwh']) ?> kWh</td></tr>
                        <tr><td>Grid Export</td><td class="text-end fw-semibold"><?= number_format($roi['export_kwh']) ?> kWh</td></tr>
                    </table>
                </div>
                <div class="col-md-4">
                    <h6>Assumptions</h6>
                    <table class="table table-sm" style="font-size:.82rem">
                        <tr><td>Electricity Import Rate</td><td class="text-end">$<?= $roi['assumptions']['import_rate'] ?>/kWh</td></tr>
                        <tr><td>Feed-in Tariff</td><td class="text-end">$<?= $roi['assumptions']['feed_in_rate'] ?>/kWh</td></tr>
                        <tr><td>System Losses</td><td class="text-end"><?= $roi['assumptions']['system_losses'] ?>%</td></tr>
                        <tr><td>Annual Panel Degradation</td><td class="text-end"><?= $roi['assumptions']['degradation'] ?>%</td></tr>
                        <tr><td>Annual Electricity Inflation</td><td class="text-end"><?= $roi['assumptions']['inflation'] ?>%</td></tr>
                    </table>
                </div>
                <div class="col-md-4">
                    <h6>Financial Summary</h6>
                    <table class="table table-sm" style="font-size:.82rem">
                        <tr><td>System Cost</td><td class="text-end fw-semibold">$<?= number_format((float)$input['cost'], 0) ?></td></tr>
                        <tr><td>Year 1 Savings</td><td class="text-end text-success fw-semibold">$<?= number_format($roi['annual_savings'], 0) ?></td></tr>
                        <tr><td>Payback Period</td><td class="text-end text-primary fw-semibold"><?= $roi['payback_years'] ?> years</td></tr>
                        <tr><td>25-Year Total Savings</td><td class="text-end text-success fw-semibold">$<?= number_format($roi['total_25yr_savings'], 0) ?></td></tr>
                        <tr><td>25-Year Net Return</td><td class="text-end fw-bold">$<?= number_format($roi['net_25yr_return'], 0) ?></td></tr>
                    </table>
                </div>
            </div>

            <!-- 25-Year Projection Table -->
            <h6>25-Year Projection</h6>
            <div class="table-responsive">
                <table class="table table-sm table-bordered table-hover" style="font-size:.75rem">
                    <thead class="table-dark">
                        <tr><th>Year</th><th>Generation (kWh)</th><th>Annual Savings</th><th>Cumulative Savings</th><th>Net Position</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($roi['yearly_projection'] as $yr): ?>
                    <tr class="<?= $yr['net_position'] >= 0 ? 'table-success' : '' ?>">
                        <td><?= $yr['year'] ?></td>
                        <td><?= number_format($yr['generation']) ?></td>
                        <td>$<?= number_format($yr['savings'], 0) ?></td>
                        <td>$<?= number_format($yr['cumulative'], 0) ?></td>
                        <td class="<?= $yr['net_position'] >= 0 ? 'text-success fw-semibold' : 'text-danger' ?>">
                            $<?= number_format($yr['net_position'], 0) ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($result && $result['data']): ?>
    <!-- Raw API Response -->
    <div class="card mb-4">
        <div class="card-header py-2">
            <h6 class="mb-0"><i class="fas fa-code me-1"></i> Raw API Response</h6>
        </div>
        <div class="card-body">
            <pre style="max-height:500px;overflow:auto;font-size:.72rem;background:#f8f9fa;padding:12px;border-radius:6px"><?= esc(json_encode($result['data'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) ?></pre>
        </div>
    </div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
