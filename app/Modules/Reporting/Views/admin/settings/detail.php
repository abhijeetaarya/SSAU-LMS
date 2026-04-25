<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Hero -->
    <div class="sd-hero">
        <div class="sd-hero__inner">
            <div class="d-flex align-items-center gap-3">
                <div class="sd-hero__icon">
                    <i class="fas fa-database"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h4 class="sd-hero__title"><?= esc($source['label']) ?></h4>
                        <?php if ($source['is_active']): ?>
                            <span class="sd-pill sd-pill--green">Active</span>
                        <?php else: ?>
                            <span class="sd-pill sd-pill--muted">Inactive</span>
                        <?php endif; ?>
                    </div>
                    <p class="sd-hero__sub">
                        <a href="<?= site_url('reporting/admin/settings/') ?>" class="sd-back-link">
                            <i class="fas fa-arrow-left me-1"></i>Settings
                        </a>
                        &mdash;
                        <code class="sd-code"><?= esc($source['table_name']) ?></code>
                        <span class="sd-pill sd-pill--blue ms-1"><?= esc($source['alias']) ?></span>
                        &mdash; <?= esc($source['category'] ?: 'General') ?>
                    </p>
                </div>
            </div>
            <button type="button" class="btn btn-sm sd-btn sd-btn--outline" onclick="openSourceEdit()">
                <i class="fas fa-pen"></i> Edit Source
            </button>
        </div>
    </div>

    <!-- Tabs -->
    <div class="sd-tabs-wrap">
        <ul class="nav sd-tabs" role="tablist">
            <li class="nav-item">
                <a class="sd-tabs__item active" data-bs-toggle="tab" href="#tab-columns">
                    <i class="fas fa-columns me-1"></i> Columns
                    <span class="sd-tabs__badge"><?= count($columns) ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="sd-tabs__item" data-bs-toggle="tab" href="#tab-metrics">
                    <i class="fas fa-calculator me-1"></i> Metrics
                    <span class="sd-tabs__badge sd-tabs__badge--info"><?= count($metrics) ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="sd-tabs__item" data-bs-toggle="tab" href="#tab-joins">
                    <i class="fas fa-link me-1"></i> Joins
                    <span class="sd-tabs__badge sd-tabs__badge--amber"><?= count($joins) ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="sd-tabs__item" data-bs-toggle="tab" href="#tab-row-actions">
                    <i class="fas fa-mouse-pointer me-1"></i> Row Actions
                    <span class="sd-tabs__badge"><?= count($rowActions ?? []) ?></span>
                </a>
            </li>
        </ul>
    </div>

    <div class="sd-card tab-content">

        <!-- Columns Tab -->
        <div class="tab-pane fade show active p-3" id="tab-columns">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="mb-0 fw-bold" style="font-size:.86rem;color:var(--bs-heading-color)">Columns</h6>
                <button type="button" class="btn btn-sm sd-btn sd-btn--primary" onclick="openColumnForm(0)">
                    <i class="fas fa-plus me-1"></i> Add Column
                </button>
            </div>

            <?php if (empty($columns)): ?>
                <div class="sd-empty">
                    <svg width="48" height="48" viewBox="0 0 48 48" fill="none">
                        <rect x="8" y="10" width="32" height="28" rx="3" stroke="#c4c0d0" stroke-width="1.5" stroke-dasharray="4 3"/>
                        <line x1="14" y1="20" x2="34" y2="20" stroke="#d5d0e5" stroke-width="1.5"/>
                        <line x1="14" y1="26" x2="28" y2="26" stroke="#d5d0e5" stroke-width="1.5"/>
                    </svg>
                    <p>No columns defined for this source.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm mb-0 sd-table">
                        <thead>
                            <tr>
                                <th style="width:50px">#</th>
                                <th>Column Expression</th>
                                <th>Alias</th>
                                <th>Label</th>
                                <th>Type</th>
                                <th>Format</th>
                                <th>Table Ref</th>
                                <th style="width:90px">Flags</th>
                                <th style="width:70px">Status</th>
                                <th style="width:100px">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($columns as $i => $c): ?>
                                <tr class="sd-row <?= $c['is_active'] ? '' : 'opacity-50' ?>" style="animation-delay:<?= $i * 30 ?>ms">
                                    <td class="sd-table__num"><?= (int) $c['sort_order'] ?></td>
                                    <td><code class="sd-code" style="font-size:.72rem"><?= esc($c['column_name']) ?></code></td>
                                    <td><span class="sd-pill sd-pill--muted"><?= esc($c['column_alias']) ?></span></td>
                                    <td class="fw-semibold" style="font-size:.8rem"><?= esc($c['label']) ?></td>
                                    <td><span class="sd-pill sd-pill--blue"><?= esc($c['data_type']) ?></span></td>
                                    <td><small class="text-muted"><?= esc($c['format']) ?></small></td>
                                    <td><small class="text-muted font-monospace"><?= esc($c['table_ref'] ?? '') ?></small></td>
                                    <td>
                                        <?php if ($c['is_filterable']): ?><span class="sd-flag sd-flag--green" title="Filterable">F</span><?php endif; ?>
                                        <?php if ($c['is_sortable']): ?><span class="sd-flag sd-flag--blue" title="Sortable">S</span><?php endif; ?>
                                        <?php if ($c['is_groupable']): ?><span class="sd-flag sd-flag--amber" title="Groupable">G</span><?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($c['is_active']): ?>
                                            <span class="sd-pill sd-pill--green">Active</span>
                                        <?php else: ?>
                                            <span class="sd-pill sd-pill--muted">Off</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <button type="button" class="sd-act" onclick="openColumnForm(<?= $c['id'] ?>)" title="Edit">
                                                <i class="fas fa-pen"></i>
                                            </button>
                                            <button type="button" class="sd-act sd-act--danger" onclick="deleteItem('columns', <?= $c['id'] ?>, '<?= esc($c['label'], 'js') ?>')" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Metrics Tab -->
        <div class="tab-pane fade p-3" id="tab-metrics">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="mb-0 fw-bold" style="font-size:.86rem;color:var(--bs-heading-color)">Metrics</h6>
                <button type="button" class="btn btn-sm sd-btn sd-btn--primary" onclick="openMetricForm(0)">
                    <i class="fas fa-plus me-1"></i> Add Metric
                </button>
            </div>

            <?php if (empty($metrics)): ?>
                <div class="sd-empty">
                    <svg width="48" height="48" viewBox="0 0 48 48" fill="none">
                        <rect x="10" y="12" width="28" height="24" rx="3" stroke="#c4c0d0" stroke-width="1.5" stroke-dasharray="4 3"/>
                        <line x1="16" y1="22" x2="32" y2="22" stroke="#d5d0e5" stroke-width="1.5"/>
                        <line x1="20" y1="28" x2="28" y2="28" stroke="#d5d0e5" stroke-width="1.5"/>
                    </svg>
                    <p>No metrics defined for this source.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm mb-0 sd-table">
                        <thead>
                            <tr>
                                <th style="width:50px">#</th>
                                <th>Name</th>
                                <th>Alias</th>
                                <th>Label</th>
                                <th>Type</th>
                                <th>Expression</th>
                                <th>Format</th>
                                <th style="width:70px">Status</th>
                                <th style="width:100px">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($metrics as $i => $m): ?>
                                <?php
                                    $typeColors = ['aggregate' => 'green', 'conditional_count' => 'amber', 'formula' => 'blue'];
                                    $typeColor  = $typeColors[$m['metric_type']] ?? 'muted';
                                    $expr = '';
                                    if ($m['metric_type'] === 'aggregate') {
                                        $expr = ($m['aggregate_fn'] ?? 'COUNT') . '(' . ($m['field'] ?? '*') . ')';
                                    } elseif ($m['metric_type'] === 'formula') {
                                        $expr = $m['formula'] ?? '';
                                    } else {
                                        $conds = is_string($m['conditions'] ?? '') ? json_decode($m['conditions'] ?? '', true) : ($m['conditions'] ?? []);
                                        if (!empty($conds) && is_array($conds)) {
                                            $parts = array_map(fn($c) => ($c['field'] ?? '') . ' ' . ($c['operator'] ?? '') . ' ' . ($c['value'] ?? ''), $conds);
                                            $expr = implode(' AND ', $parts);
                                        }
                                    }
                                ?>
                                <tr class="sd-row <?= $m['is_active'] ? '' : 'opacity-50' ?>" style="animation-delay:<?= $i * 30 ?>ms">
                                    <td class="sd-table__num"><?= (int) $m['sort_order'] ?></td>
                                    <td><code class="sd-code" style="font-size:.72rem"><?= esc($m['name']) ?></code></td>
                                    <td><span class="sd-pill sd-pill--muted"><?= esc($m['alias']) ?></span></td>
                                    <td class="fw-semibold" style="font-size:.8rem"><?= esc($m['label']) ?></td>
                                    <td><span class="sd-pill sd-pill--<?= $typeColor ?>"><?= esc($m['metric_type']) ?></span></td>
                                    <td><small class="text-muted font-monospace"><?= esc(mb_strimwidth($expr, 0, 50, '...')) ?></small></td>
                                    <td><small class="text-muted"><?= esc($m['format']) ?></small></td>
                                    <td>
                                        <?php if ($m['is_active']): ?>
                                            <span class="sd-pill sd-pill--green">Active</span>
                                        <?php else: ?>
                                            <span class="sd-pill sd-pill--muted">Off</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <button type="button" class="sd-act" onclick="openMetricForm(<?= $m['id'] ?>)" title="Edit">
                                                <i class="fas fa-pen"></i>
                                            </button>
                                            <button type="button" class="sd-act sd-act--danger" onclick="deleteItem('metrics', <?= $m['id'] ?>, '<?= esc($m['label'], 'js') ?>')" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Row Actions Tab -->
        <div class="tab-pane fade p-3" id="tab-row-actions">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="mb-0 fw-bold" style="font-size:.86rem;color:var(--bs-heading-color)">Row Actions</h6>
                <div class="d-flex gap-2">
                    <a href="<?= site_url('reporting/admin/settings/row-actions/' . $source['id']) ?>" class="btn btn-sm sd-btn sd-btn--outline">
                        <i class="fas fa-external-link-alt me-1"></i> Full Page
                    </a>
                    <button type="button" class="btn btn-sm sd-btn sd-btn--primary" onclick="openRowActionForm(0)">
                        <i class="fas fa-plus me-1"></i> Add Action
                    </button>
                </div>
            </div>

            <?php if (empty($rowActions)): ?>
                <div class="sd-empty">
                    <svg width="48" height="48" viewBox="0 0 48 48" fill="none">
                        <rect x="8" y="10" width="32" height="28" rx="3" stroke="#c4c0d0" stroke-width="1.5" stroke-dasharray="4 3"/>
                        <line x1="14" y1="20" x2="34" y2="20" stroke="#d5d0e5" stroke-width="1.5"/>
                        <line x1="14" y1="26" x2="28" y2="26" stroke="#d5d0e5" stroke-width="1.5"/>
                    </svg>
                    <p>No row actions configured for this source.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm mb-0 sd-table">
                        <thead>
                            <tr>
                                <th style="width:50px">#</th>
                                <th>Key</th>
                                <th>Label</th>
                                <th>URL Template</th>
                                <th>Target</th>
                                <th>Permission</th>
                                <th style="width:70px">Status</th>
                                <th style="width:100px">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rowActions as $i => $a): ?>
                                <?php $reqCols = is_string($a['required_columns'] ?? '') ? (json_decode($a['required_columns'], true) ?: []) : ($a['required_columns'] ?? []); ?>
                                <tr class="sd-row <?= ($a['is_active'] ?? 1) ? '' : 'opacity-50' ?>" style="animation-delay:<?= $i * 30 ?>ms">
                                    <td class="sd-table__num"><?= (int)($a['sort_order'] ?? 0) ?></td>
                                    <td><code class="sd-code" style="font-size:.72rem"><?= esc($a['action_key']) ?></code></td>
                                    <td class="fw-semibold" style="font-size:.8rem">
                                        <?php if (!empty($a['icon'])): ?><i class="<?= esc($a['icon']) ?> me-1"></i><?php endif; ?>
                                        <?= esc($a['label']) ?>
                                    </td>
                                    <td><code class="text-muted" style="font-size:.72rem"><?= esc($a['url_template']) ?></code></td>
                                    <td><span class="sd-pill sd-pill--<?= $a['target'] === '_blank' ? 'blue' : 'muted' ?>"><?= esc($a['target']) ?></span></td>
                                    <td>
                                        <?php if (!empty($a['required_permission'])): ?>
                                            <span class="sd-pill sd-pill--amber"><?= esc($a['required_permission']) ?></span>
                                        <?php else: ?>
                                            <small class="text-muted">—</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($a['is_active'] ?? 1): ?>
                                            <span class="sd-pill sd-pill--green">Active</span>
                                        <?php else: ?>
                                            <span class="sd-pill sd-pill--muted">Off</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <button type="button" class="sd-act" onclick="openRowActionForm(<?= $a['id'] ?>)" title="Edit">
                                                <i class="fas fa-pen"></i>
                                            </button>
                                            <button type="button" class="sd-act sd-act--danger" onclick="deleteItem('row-actions', <?= $a['id'] ?>, '<?= esc($a['label'], 'js') ?>')" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Joins Tab -->
        <div class="tab-pane fade p-3" id="tab-joins">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="mb-0 fw-bold" style="font-size:.86rem;color:var(--bs-heading-color)">Joins</h6>
                <button type="button" class="btn btn-sm sd-btn sd-btn--primary" onclick="openJoinForm(0)">
                    <i class="fas fa-plus me-1"></i> Add Join
                </button>
            </div>

            <?php if (empty($joins)): ?>
                <div class="sd-empty">
                    <svg width="48" height="48" viewBox="0 0 48 48" fill="none">
                        <circle cx="20" cy="24" r="8" stroke="#c4c0d0" stroke-width="1.5" stroke-dasharray="4 3"/>
                        <circle cx="30" cy="24" r="8" stroke="#c4c0d0" stroke-width="1.5" stroke-dasharray="4 3"/>
                    </svg>
                    <p>No joins defined for this source.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm mb-0 sd-table">
                        <thead>
                            <tr>
                                <th style="width:50px">#</th>
                                <th>Target Table</th>
                                <th>Alias</th>
                                <th>Join Type</th>
                                <th>ON Condition</th>
                                <th>Label</th>
                                <th style="width:70px">Status</th>
                                <th style="width:100px">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($joins as $i => $j): ?>
                                <?php
                                    $joinColors = ['LEFT' => 'blue', 'INNER' => 'green', 'RIGHT' => 'amber'];
                                    $joinColor  = $joinColors[$j['join_type']] ?? 'muted';
                                ?>
                                <tr class="sd-row <?= $j['is_active'] ? '' : 'opacity-50' ?>" style="animation-delay:<?= $i * 30 ?>ms">
                                    <td class="sd-table__num"><?= (int) $j['sort_order'] ?></td>
                                    <td><code class="sd-code" style="font-size:.72rem"><?= esc($j['target_table']) ?></code></td>
                                    <td><span class="sd-pill sd-pill--muted"><?= esc($j['target_alias']) ?></span></td>
                                    <td><span class="sd-pill sd-pill--<?= $joinColor ?>"><?= esc($j['join_type']) ?> JOIN</span></td>
                                    <td>
                                        <small class="text-muted font-monospace">
                                            <?= esc($j['on_source_column']) ?> = <?= esc($j['on_target_column']) ?>
                                        </small>
                                    </td>
                                    <td style="font-size:.8rem"><?= esc($j['label'] ?? '') ?></td>
                                    <td>
                                        <?php if ($j['is_active']): ?>
                                            <span class="sd-pill sd-pill--green">Active</span>
                                        <?php else: ?>
                                            <span class="sd-pill sd-pill--muted">Off</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <button type="button" class="sd-act" onclick="openJoinForm(<?= $j['id'] ?>)" title="Edit">
                                                <i class="fas fa-pen"></i>
                                            </button>
                                            <button type="button" class="sd-act sd-act--danger" onclick="deleteItem('joins', <?= $j['id'] ?>, '<?= esc($j['label'] ?? $j['target_table'], 'js') ?>')" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<style>
/* ── Hero ── */
.sd-hero {
    background: linear-gradient(135deg, #f8f7ff, #f0edff, #ebe6ff);
    border-radius: 14px;
    padding: 22px 28px;
    margin-bottom: 20px;
    position: relative;
    overflow: hidden;
}
.sd-hero::after {
    content: '';
    position: absolute;
    top: -30px; right: -20px;
    width: 110px; height: 110px;
    border-radius: 50%;
    background: var(--bs-primary, #8c57ff);
    opacity: .05;
}
.sd-hero__inner {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    position: relative;
}
.sd-hero__icon {
    width: 44px; height: 44px;
    border-radius: 12px;
    background: linear-gradient(135deg, var(--bs-primary, #8c57ff), #a78bfa);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: .95rem;
    flex-shrink: 0;
}
.sd-hero__title {
    font-weight: 800;
    font-size: 1.2rem;
    margin: 0;
    letter-spacing: -.3px;
    color: var(--bs-heading-color);
}
.sd-hero__sub {
    font-size: .78rem;
    color: var(--bs-secondary-color, #aba8b1);
    margin: 2px 0 0;
}
.sd-back-link {
    color: var(--bs-secondary-color);
    text-decoration: none;
    transition: color .15s;
}
.sd-back-link:hover { color: var(--bs-primary, #8c57ff); }

/* ── Tabs ── */
.sd-tabs {
    display: flex;
    gap: 2px;
    border-bottom: none;
}
.sd-tabs__item {
    font-size: .8rem;
    font-weight: 600;
    color: var(--bs-secondary-color, #aba8b1);
    padding: 10px 18px;
    border-radius: 10px 10px 0 0;
    background: #f5f5f5;
    border: 1px solid #eee;
    border-bottom: none;
    text-decoration: none;
    transition: all .15s;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.sd-tabs__item:hover { color: var(--bs-heading-color); background: #faf9ff; }
.sd-tabs__item.active {
    color: var(--bs-heading-color);
    background: #fff;
    border-color: #eee;
    position: relative;
}
.sd-tabs__item.active::after {
    content: '';
    position: absolute;
    bottom: -1px;
    left: 0; right: 0;
    height: 2px;
    background: #fff;
}
.sd-tabs__badge {
    font-size: .6rem;
    font-weight: 700;
    padding: 1px 6px;
    border-radius: 4px;
    background: rgba(140, 87, 255, .1);
    color: var(--bs-primary, #8c57ff);
}
.sd-tabs__badge--info { background: rgba(22, 177, 255, .1); color: #16b1ff; }
.sd-tabs__badge--amber { background: rgba(255, 180, 0, .1); color: #d49700; }

/* ── Card ── */
.sd-card {
    background: #fff;
    border: 1px solid #eee;
    border-top: 0;
    border-radius: 0 0 12px 12px;
    box-shadow: 0 1px 4px rgba(46, 38, 61, .04);
    overflow: hidden;
}

/* ── Table ── */
.sd-table thead th {
    font-size: .68rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .4px;
    color: var(--bs-secondary-color, #aba8b1);
    background: #fafafa;
    padding: .55rem .75rem;
    white-space: nowrap;
    border-bottom: 1.5px solid #eee;
}
.sd-table tbody td {
    font-size: .8rem;
    padding: .5rem .75rem;
    vertical-align: middle;
    border-bottom: 1px solid #f5f5f5;
}
.sd-table__num { color: var(--bs-secondary-color); font-size: .72rem; font-weight: 600; }
@keyframes sdRowIn {
    from { opacity: 0; transform: translateX(-6px); }
    to   { opacity: 1; transform: translateX(0); }
}
.sd-row { animation: sdRowIn .3s ease both; }
.sd-row:hover { background: #faf9ff; }

/* ── Buttons ── */
.sd-btn {
    border-radius: 8px;
    font-weight: 600;
    font-size: .76rem;
    padding: 6px 14px;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    transition: all .2s;
    border: none;
}
.sd-btn:hover { transform: translateY(-1px); box-shadow: 0 4px 14px rgba(0,0,0,.1); }
.sd-btn--primary { background: var(--bs-primary, #8c57ff); color: #fff; }
.sd-btn--primary:hover { background: #7a48e6; color: #fff; }
.sd-btn--outline { background: #fff; color: var(--bs-heading-color); border: 1.5px solid #e2e0ea; }
.sd-btn--outline:hover { border-color: var(--bs-primary-border-subtle); color: var(--bs-primary); }

/* ── Action Buttons ── */
.sd-act {
    width: 28px; height: 28px;
    border-radius: 7px;
    border: 1.5px solid #e8e6ee;
    background: #fff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: .62rem;
    color: var(--bs-secondary-color);
    cursor: pointer;
    transition: all .15s;
}
.sd-act:hover { color: var(--bs-primary); border-color: var(--bs-primary-border-subtle); background: #faf9ff; }
.sd-act--danger:hover { color: #ff4c51; border-color: #ffc9cb; background: #fff5f5; }

/* ── Flags ── */
.sd-flag {
    font-size: .58rem;
    font-weight: 700;
    width: 18px; height: 18px;
    border-radius: 4px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-right: 2px;
}
.sd-flag--green { background: #e4f7d6; color: #2d8a0f; }
.sd-flag--blue { background: #daf3ff; color: #0c7dba; }
.sd-flag--amber { background: #fff3cd; color: #d49700; }

/* ── Pills ── */
.sd-pill {
    font-size: .6rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .3px;
    padding: 2px 7px;
    border-radius: 5px;
    display: inline-flex;
    align-items: center;
}
.sd-pill--green { background: #e4f7d6; color: #2d8a0f; }
.sd-pill--blue { background: #daf3ff; color: #0c7dba; }
.sd-pill--amber { background: #fff3cd; color: #d49700; }
.sd-pill--muted { background: #f1f1f4; color: #6d6777; }

/* ── Code ── */
.sd-code {
    font-size: .74rem;
    background: rgba(140, 87, 255, .06);
    padding: 2px 7px;
    border-radius: 5px;
    color: var(--bs-heading-color);
}

/* ── Empty ── */
.sd-empty {
    text-align: center;
    padding: 36px 20px;
}
.sd-empty p { font-size: .8rem; color: var(--bs-secondary-color); margin: 12px 0 0; }

/* ── Dark ── */
[data-bs-theme=dark] .sd-hero { background: linear-gradient(135deg, #2f2b47, #352f52); }
[data-bs-theme=dark] .sd-tabs__item { background: rgba(255,255,255,.03); border-color: rgba(255,255,255,.06); }
[data-bs-theme=dark] .sd-tabs__item.active { background: var(--bs-body-bg); }
[data-bs-theme=dark] .sd-tabs__item.active::after { background: var(--bs-body-bg); }
[data-bs-theme=dark] .sd-card { background: var(--bs-body-bg); border-color: rgba(255,255,255,.06); }
[data-bs-theme=dark] .sd-table thead th { background: rgba(255,255,255,.03); border-color: rgba(255,255,255,.06); }
[data-bs-theme=dark] .sd-table tbody td { border-color: rgba(255,255,255,.04); }
[data-bs-theme=dark] .sd-row:hover { background: rgba(140,87,255,.04); }
[data-bs-theme=dark] .sd-act { background: transparent; border-color: rgba(255,255,255,.1); }
[data-bs-theme=dark] .sd-code { background: rgba(140,87,255,.1); }
[data-bs-theme=dark] .sd-pill--green { background: rgba(86,202,0,.1); color: #7ae44a; }
[data-bs-theme=dark] .sd-pill--blue { background: rgba(22,177,255,.12); color: #5cc8ff; }
[data-bs-theme=dark] .sd-pill--amber { background: rgba(255,180,0,.12); color: #ffcc4d; }
[data-bs-theme=dark] .sd-pill--muted { background: rgba(255,255,255,.06); color: #b0acc7; }
[data-bs-theme=dark] .sd-flag--green { background: rgba(86,202,0,.15); color: #7ae44a; }
[data-bs-theme=dark] .sd-flag--blue { background: rgba(22,177,255,.15); color: #5cc8ff; }
[data-bs-theme=dark] .sd-flag--amber { background: rgba(255,180,0,.15); color: #ffcc4d; }

@media (max-width: 575px) {
    .sd-hero { padding: 16px 18px; }
    .sd-hero__title { font-size: 1.05rem; }
    .sd-hero__inner { flex-direction: column; align-items: flex-start; }
    .sd-tabs__item { font-size: .72rem; padding: 8px 12px; }
}
</style>

<script>
var SOURCE_ID     = <?= (int) $source['id'] ?>;
var SETTINGS_BASE = base_url + 'reporting/admin/settings/';

function openSourceEdit() {
    AppOffcanvas.open({
        title: 'Edit Data Source',
        url: SETTINGS_BASE + 'sources/form?id=' + SOURCE_ID,
        size: '40%',
        onSuccess: function() { location.reload(); }
    });
}

function openColumnForm(id) {
    var url = SETTINGS_BASE + 'columns/form?source_id=' + SOURCE_ID + (id ? '&id=' + id : '');
    AppOffcanvas.open({
        title: id ? 'Edit Column' : 'Add Column',
        url: url,
        size: '45%',
        onSuccess: function() { location.reload(); }
    });
}

function openMetricForm(id) {
    var url = SETTINGS_BASE + 'metrics/form?source_id=' + SOURCE_ID + (id ? '&id=' + id : '');
    AppOffcanvas.open({
        title: id ? 'Edit Metric' : 'Add Metric',
        url: url,
        size: '50%',
        onSuccess: function() { location.reload(); }
    });
}

function openJoinForm(id) {
    var url = SETTINGS_BASE + 'joins/form?source_id=' + SOURCE_ID + (id ? '&id=' + id : '');
    AppOffcanvas.open({
        title: id ? 'Edit Join' : 'Add Join',
        url: url,
        size: '45%',
        onSuccess: function() { location.reload(); }
    });
}

function openRowActionForm(id) {
    var url = SETTINGS_BASE + 'row-actions/form?source_id=' + SOURCE_ID + (id ? '&id=' + id : '');
    AppOffcanvas.open({
        title: id ? 'Edit Row Action' : 'Add Row Action',
        url: url,
        size: '45%',
        onSuccess: function() { location.reload(); }
    });
}

function deleteItem(type, id, label) {
    if (!confirm('Delete "' + label + '"? This cannot be undone.')) return;
    $.post(SETTINGS_BASE + type + '/delete', {id: id, [csrfName]: csrfHash}, function(res) {
        if (res.csrf_token_value) csrfHash = res.csrf_token_value;
        if (res.error === 'No') location.reload();
        else alert(res.message || 'Failed');
    }, 'json');
}
</script>

<?= $this->endSection() ?>
