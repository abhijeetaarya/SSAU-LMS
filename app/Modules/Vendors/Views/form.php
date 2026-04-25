<div class="card border">
    <div class="card-body">
        <div class="row mb-3">
            <div class="col-sm-4">
                <label for="name" class="form-label">Name</label>
                <input type="text" name="name"
                       value="<?= !empty($arInfo) ? esc($arInfo['name']) : '' ?>"
                       class="form-control form-control-sm"
                       placeholder="Name">
                <div class="invalid-feedback d-block" data-field="name"></div>
            </div>

            <div class="col-sm-4">
                <label for="city" class="form-label">City</label>
                <input type="text" name="city"
                       value="<?= !empty($arInfo) ? esc($arInfo['city']) : '' ?>"
                       class="form-control form-control-sm"
                       placeholder="City">
                <div class="invalid-feedback d-block" data-field="city"></div>
            </div>

            <div class="col-sm-4">
                <label for="lead_type" class="form-label">Lead type</label>
                <div class="d-flex flex-wrap">
                    <?php foreach (config('SiteConfig')->lead_type as $idx => $type): ?>
                        <?php
                            $checked = !empty($arInfo) && !empty($arInfo['lead_type'])
                                ? in_array($type, explode(",",$arInfo['lead_type']), true)
                                : false;
                        ?>
                        <div class="form-check mb-2 form-check-primary me-2">
                            <input class="form-check-input" type="checkbox"
                                   name="lead_type[]"
                                   value="<?= esc($type) ?>"
                                   id="leadType_<?= $idx ?>"
                                   <?= $checked ? 'checked' : '' ?>>
                            <label class="form-check-label" for="leadType_<?= $idx ?>">
                                <?= esc($type) ?>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="invalid-feedback d-block" data-field="lead_type"></div>
            </div>
        </div>

        <div class="row mb-3">
            <div class="col-sm-4">
                <label class="form-label">Access for API</label><br>
                <?php $api_access = !empty($arInfo) ? $arInfo['api_access'] : 'No'; ?>
                <div class="form-check form-check-inline">
                    <input type="radio" name="api_access" value="No"
                           class="form-check-input"
                           id="api_access_no"
                           <?= $api_access === 'No' ? 'checked' : '' ?>>
                    <label class="form-check-label d-block" for="api_access_no">No</label>
                </div>
                <div class="form-check form-check-inline">
                    <input type="radio" name="api_access" value="Yes"
                           class="form-check-input"
                           id="api_access_yes"
                           <?= $api_access === 'Yes' ? 'checked' : '' ?>>
                    <label class="form-check-label" for="api_access_yes">Yes</label>
                </div>
                <div class="invalid-feedback d-block" data-field="api_access"></div>
            </div>

            <div class="col-sm-4">
                <label class="form-label">Allowed to export data</label><br>
                <?php $allowed_to_export = !empty($arInfo) ? $arInfo['allowed_to_export'] : 'No'; ?>
                <div class="form-check form-check-inline">
                    <input type="radio" name="allowed_to_export" value="No"
                           class="form-check-input"
                           id="allowed_no"
                           <?= $allowed_to_export === 'No' ? 'checked' : '' ?>>
                    <label class="form-check-label" for="allowed_no">No</label>
                </div>
                <div class="form-check form-check-inline">
                    <input type="radio" name="allowed_to_export" value="Yes"
                           class="form-check-input"
                           id="allowed_yes"
                           <?= $allowed_to_export === 'Yes' ? 'checked' : '' ?>>
                    <label class="form-check-label" for="allowed_yes">Yes</label>
                </div>
                <div class="invalid-feedback d-block" data-field="allowed_to_export"></div>
            </div>

            <div class="col-sm-4"
                 id="export_days_limit_div"
                 style="<?= $allowed_to_export === 'Yes' ? '' : 'display:none;' ?>">
                <label for="export_days_limit" class="form-label">Export days limit</label>
                <select name="export_days_limit" class="form-control form-control-sm">
                    <option value="">---Select one--</option>
                    <?php
                    $limits = ['30' => '30 days', '60' => '60 days', '90' => '90 days', '180' => '180 days'];
                    $selectedLimit = !empty($arInfo) ? $arInfo['export_days_limit'] : '';
                    foreach ($limits as $val => $label): ?>
                        <option value="<?= $val ?>" <?= ($selectedLimit == $val) ? 'selected' : '' ?>>
                            <?= $label ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="invalid-feedback d-block" data-field="export_days_limit"></div>
            </div>
        </div>
    </div>
</div>
