<?php

namespace Modules\Master\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use CodeIgniter\Exceptions\PageForbiddenException;
use CodeIgniter\HTTP\Exceptions\HTTPException;
use CodeIgniter\Exceptions\PageNotFoundException;
use Config\MasterMeta;

class MasterSettingController extends BaseController
{
	protected MasterMeta $metaConfig;
	
	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
		
		parent::initController($request, $response, $logger);
		
		$this->metaConfig = config(MasterMeta::class);
		
    }
	
	protected function getMetaOr404(string $key): array
    {
        $meta = $this->metaConfig->get($key);
        if (! $meta) {
            throw PageNotFoundException::forPageNotFound("Unknown master: {$key}");
        }
        return $meta;
    }

    /**
     * Check permission using Shield
     */
    protected function checkPerm(array $meta, string $action, bool $json = false)
    {
        $permName = $meta['permissions'][$action] ?? null;

        // If permission not defined, assume allowed
        if (! $permName) {
            return;
        }

        $user = auth()->user();
        if (! $user || ! $user->can($permName)) {
            if ($json) {
                return $this->response->setStatusCode(403)
                    ->setJSON(['status' => 'error', 'message' => 'Forbidden']);
            }
			// Normal page request
			service('response')
				->setStatusCode(403)
				->setBody("Not allowed: {$permName}")
				->send();
			exit;
        }
    }

    // ======================
    // INDEX (main page)
    // ======================
    public function index(string $key)
    {
        $meta = $this->getMetaOr404($key);
        $this->checkPerm($meta, 'view');

        $user  = auth()->user();
        $perms = $meta['permissions'] ?? [];

        $canAdd    = $user && (!isset($perms['view'])    || $user->can($perms['view']));
        $canEdit   = $user && (!isset($perms['view'])   || $user->can($perms['view']));
        $canDelete = $user && (!isset($perms['view']) || $user->can($perms['view']));

		$this->data['key'] = $key;
		$this->data['meta'] = $meta;
		$this->data['canAdd'] = $canAdd;
		$this->data['canEdit'] = $canEdit;
		$this->data['canDelete'] = $canDelete;
		
        return view('\Modules\Master\Views\master_setting\\index', $this->data);
    }

    // ======================
    // DataTables server-side
    // ======================
    public function datatable(string $key)
	{
		$meta = $this->getMetaOr404($key);
		$permRes = $this->checkPerm($meta, 'view', true);
		if ($permRes instanceof \CodeIgniter\HTTP\ResponseInterface) {
			return $permRes;
		}

		$table   = $this->db->table($meta['table']);
		$request = $this->request;
		$search  = $request->getPost('search')['value'] ?? "";
		$start   = (int) ($request->getPost('start') ?? 0);
		$length  = (int) ($request->getPost('length') ?? 10);
		$draw    = (int) ($request->getPost('draw') ?? 1);

		// 🔎 Basic search on underlying columns
		if ($search) {
			$table->groupStart();
			foreach ($meta['list'] as $col) {
				$table->orLike($col, $search);
			}
			$table->groupEnd();
		}

		$builderClone   = clone $table;
		$totalFiltered  = $builderClone->countAllResults(false);
		$rows           = $table->orderBy($meta['primaryKey'], 'DESC')
								->limit($length, $start)
								->get()->getResultArray();

		$user  = auth()->user();
		$perms = $meta['permissions'] ?? [];

		$canEdit   = $user && (!isset($perms['view'])   || $user->can($perms['view']));
		$canDelete = $user && (!isset($perms['view']) || $user->can($perms['view']));

		// ======================================
		// 1) Build display maps for columns
		// ======================================
		$displayMaps = [];

		// 1a) From field "options" (status, yes/no, etc.)
		if (!empty($meta['fields'])) {
			foreach ($meta['fields'] as $fieldName => $fieldMeta) {
				if (!empty($fieldMeta['options']) && is_array($fieldMeta['options'])) {
					$displayMaps[$fieldName] = $fieldMeta['options'];
				}
			}
		}

		// 1b) From "display_map" config (foreign keys → other master)
		if (!empty($meta['display_map']) && is_array($meta['display_map'])) {
			foreach ($meta['display_map'] as $colName => $cfg) {
				$sourceKey = $cfg['source'] ?? null;
				if ($sourceKey) {
					$displayMaps[$colName] = $this->getOptionsFromMaster($sourceKey);
				}
			}
		}

		// ======================================
		// 2) Build DataTables rows
		// ======================================
		
		$displayMaps = $this->prepareDisplayMaps($meta);
		
		$data = [];
		foreach ($rows as $row) {
			$cols = [];

			foreach ($meta['list'] as $col) {

				$raw      = $row[$col] ?? '';
				$isHtml   = false; // 👈 flag

				if (isset($displayMaps[$col])) {
					$cfg = $displayMaps[$col];

					$emptyValue = $cfg['empty_value'];
					$emptyLabel = $cfg['empty_label'];
					$map        = $cfg['map'];

					$rawStr = (string)$raw;

					if ($emptyValue !== null && $rawStr === (string)$emptyValue) {
						$raw = $emptyLabel;
					} else {
						$raw = $map[$rawStr] ?? $raw;
					}

					// If mapped value contains HTML tags, mark as HTML
					if (is_string($raw) && preg_match('/^<\w+/', trim($raw))) {
						$isHtml = true;
					}
				}

				/* ✅ STATUS BADGE RENDER */
				if ($col === 'status') {
					$isHtml = true;

					if ( $raw === 'Active') {
						$raw = '<span class="badge bg-success">Active</span>';
					} else {
						$raw = '<span class="badge bg-secondary">Inactive</span>';
					}
				}

				/* ✅ SAMPLE IMAGE THUMBNAIL */
				if ($col === 'sample_image') {
					$isHtml = true;
					$rid = (int)$row[$meta['primaryKey']];
					if (!empty($raw)) {
						$raw = '<div class="d-flex align-items-center gap-2">'
							. '<img src="' . esc($raw) . '" class="rounded" style="width:40px;height:40px;object-fit:cover;cursor:pointer" onclick="window.open(this.src)" title="Click to view">'
							. '<button type="button" class="btn btn-xs btn-outline-danger js-remove-sample" data-id="' . $rid . '" title="Remove"><i class="bi bi-x-lg"></i></button>'
							. '</div>';
					} else {
						$raw = '<label class="btn btn-xs btn-outline-primary js-upload-sample-label" title="Upload sample image" style="cursor:pointer">'
							. '<i class="bi bi-image me-1"></i>Upload'
							. '<input type="file" class="d-none js-upload-sample" data-id="' . $rid . '" accept="image/*">'
							. '</label>';
					}
				}

				// ✅ Escape ONLY if it's not HTML
				$cols[] = $isHtml ? $raw : esc((string)$raw);
			}


			$actions = '';
			if ($canEdit) {
				$actions .= '<button type="button" class="btn btn-xs btn-outline-warning me-1 edit-btn" data-id="'.$row[$meta['primaryKey']].'">
					<i class="bi bi-pencil-square"></i>
				</button>';
			}
			if ($canDelete) {
				$actions .= '<button type="button" class="btn btn-xs btn-outline-danger me-1 delete-btn" data-id="'.$row[$meta['primaryKey']].'">
					<i class="bi bi-trash"></i>
				</button>';
			}
			if( $key == "document-category"){
				$actions .= '<a href="'.base_url('master/document-category/'.$row[$meta['primaryKey']].'/products').'" class="btn btn-xs btn-outline-primary me-1" title="Product mapping">
					<i class="bi bi-box-seam"></i>
				</a>';
				$actions .= '<label class="btn btn-xs btn-outline-info me-1" style="cursor:pointer" title="Upload sample image">
					<i class="bi bi-camera"></i>
					<input type="file" class="d-none js-upload-sample" data-id="'.$row[$meta['primaryKey']].'" accept="image/*">
				</label>';
			}

			if ($key === 'installer') {
				$urlStatus = (string) ($row['url_status'] ?? '');
				$hasUrl    = !empty($row['unique_url']);
				$rid       = (int) $row[$meta['primaryKey']];

				if (!$hasUrl || $urlStatus === 'revoked') {
					$actions .= '<button type="button" class="btn btn-xs btn-outline-success me-1 js-gen-url" data-id="' . $rid . '" title="Generate URL"><i class="fa-solid fa-link"></i></button>';
				}
				if ($hasUrl && $urlStatus === 'active') {
					$actions .= '<button type="button" class="btn btn-xs btn-outline-info me-1 js-share-url" data-id="' . $rid . '" title="Share URL"><i class="fa-solid fa-share-nodes"></i></button>';
					$actions .= '<button type="button" class="btn btn-xs btn-outline-danger me-1 js-revoke-url" data-id="' . $rid . '" title="Revoke URL"><i class="fa-solid fa-ban"></i></button>';
				}
			}

			$cols[] = $actions;
			$data[] = $cols;
		}

		return $this->response->setJSON([
			'draw'            => $draw,
			'recordsTotal'    => $totalFiltered,
			'recordsFiltered' => $totalFiltered,
			'data'            => $data,
		]);
	}

    // ======================
    // Build options from another master (for select_db)
    // ======================
    protected function getOptionsFromMaster(string $masterKey): array
    {
        $sourceMeta = $this->metaConfig->get($masterKey);
        if (! $sourceMeta) {
            return [];
        }

        $labelCol = $sourceMeta['option_label'] ?? null;
        if (! $labelCol) {
            $listCols = $sourceMeta['list'] ?? [];
            $labelCol = $listCols[1] ?? $listCols[0] ?? $sourceMeta['primaryKey'];
        }

        $builder = $this->db->table($sourceMeta['table']);

        if (in_array('status', $sourceMeta['list'] ?? [])) {
            $builder->where('status', 1);
        }

        $rows   = $builder->orderBy($labelCol, 'ASC')->get()->getResultArray();
        $result = [];

        foreach ($rows as $row) {
            $result[$row[$sourceMeta['primaryKey']]] = $row[$labelCol];
        }

        return $result;
    }

    // ======================
    // Return form fields (for modal)
    // ======================
    public function form(string $key)
    {
        $meta   = $this->getMetaOr404($key);
        $id     = (int) $this->request->getGet('id');
        $action = $id ? 'edit' : 'add';

        $permRes = $this->checkPerm($meta, 'view', true);
        if ($permRes instanceof \CodeIgniter\HTTP\ResponseInterface) {
            return $permRes;
        }

        $row = [];
        if ($id) {
            $row = $this->db->table($meta['table'])
                ->where($meta['primaryKey'], $id)
                ->get()->getRowArray() ?? [];
        }

        $fieldOptions = [];
        foreach ($meta['fields'] as $fieldName => $fieldMeta) {
            $type = $fieldMeta['type'] ?? 'text';
            if ($type === 'select_db') {
                $sourceKey = $fieldMeta['options_source'] ?? null;
                if ($sourceKey) {
                    $fieldOptions[$fieldName] = $this->getOptionsFromMaster($sourceKey);
                }
            }
        }

        $html = view('\Modules\Master\Views\master_setting\\_form_fields', [
            'meta'         => $meta,
            'row'          => $row,
            'key'          => $key,
            'fieldOptions' => $fieldOptions,
        ]);

        // If format=html requested (for AppOffcanvas), return raw HTML wrapped in offcanvas_form
        if ($this->request->getGet('format') === 'html') {
            $saveUrl = site_url('master-setting/' . $key . '/save');
            $formHtml = '<form id="offcanvas_form" action="' . esc($saveUrl) . '" method="post">'
                . '<input type="hidden" name="id" value="' . $id . '">'
                . $html
                . '</form>';
            return $this->response->setBody($formHtml)->setHeader('Content-Type', 'text/html');
        }

        return $this->response->setJSON([
            'status' => 'success',
            'html'   => $html,
        ]);
    }

    // ======================
    // Save (AJAX)
    // ======================
    public function save(string $key)
    {
        $meta = $this->getMetaOr404($key);
        $id   = (int) $this->request->getPost('id') ?: null;
        $action = $id ? 'edit' : 'add';

        $permRes = $this->checkPerm($meta, 'view', true);
        if ($permRes instanceof \CodeIgniter\HTTP\ResponseInterface) {
            return $permRes;
        }

        // Build rules with requires_if
        $rules = [];
        foreach ($meta['fields'] as $fieldName => $fieldMeta) {
            $rule = $fieldMeta['rules'] ?? 'permit_empty';

            if (!empty($fieldMeta['requires_if']) && is_array($fieldMeta['requires_if'])) {
                $condField = $fieldMeta['requires_if']['field'] ?? null;
                $condValue = $fieldMeta['requires_if']['value'] ?? null;

                if ($condField !== null) {
                    $posted = $this->request->getPost($condField);
                    if ((string) $posted === (string) $condValue) {
                        if (strpos($rule, 'required') === false) {
                            $rule = 'required|' . ltrim($rule, '|');
                        }
                    }
                }
            }

            $rules[$fieldName] = $rule;
        }

        if (! $this->validate($rules)) {
            return $this->response->setJSON([
                'error'   => 'Yes',
                'status'  => 'error',
                'message' => 'Please fix the errors below.',
                'errors'  => $this->validator->getErrors(),
            ]);
        }

        $data = [];
        foreach ($meta['fields'] as $fieldName => $_fieldMeta) {
            $val = $this->request->getPost($fieldName);

            // Convert date fields to MySQL Y-m-d format
            if (($_fieldMeta['type'] ?? '') === 'date' && !empty($val)) {
                $val = function_exists('mysql_date') ? mysql_date($val) : date('Y-m-d', strtotime($val));
            }

            $data[$fieldName] = $val;
        }

        $builder = $this->db->table($meta['table']);

        if ($id) {
            $builder->where($meta['primaryKey'], $id)->update($data);
            $msg = 'Record updated successfully.';
        } else {
            $builder->insert($data);
            $id  = $this->db->insertID();
            $msg = 'Record added successfully.';
        }

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => $msg,
            'id'      => $id,
        ]);
    }

    // ======================
    // Delete (AJAX)
    // ======================
    public function delete(string $key)
    {
        $meta = $this->getMetaOr404($key);
        $id   = (int) $this->request->getPost('id');

        $permRes = $this->checkPerm($meta, 'view', true);
        if ($permRes instanceof \CodeIgniter\HTTP\ResponseInterface) {
            return $permRes;
        }

        $this->db->table($meta['table'])
            ->where($meta['primaryKey'], $id)
            ->delete();

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => 'Record deleted successfully.',
        ]);
    }

    // ======================
    // Generic children API : /master-setting/city/children?parent_id=STATE_ID
    // ======================
    public function children(string $childKey)
    {
        $meta = $this->getMetaOr404($childKey);

        $parentField = $meta['parent_field'] ?? null;
        if (! $parentField) {
            return $this->response->setStatusCode(400)
                ->setJSON([
                    'status'  => 'error',
                    'message' => 'Parent relation not defined for this master.',
                ]);
        }

        $parentId = (int) ($this->request->getGet('parent_id') ?? $this->request->getGet('value') ?? 0);

        if (! $parentId) {
            return $this->response->setJSON([
                'status'  => 'success',
                'options' => [],
            ]);
        }

        $labelCol = $meta['option_label'] ?? null;
        if (! $labelCol) {
            $listCols = $meta['list'] ?? [];
            $labelCol = $listCols[1] ?? $listCols[0] ?? $meta['primaryKey'];
        }

        $builder = $this->db->table($meta['table'])
            ->where($parentField, $parentId);

        if (in_array('status', $meta['list'] ?? [])) {
            $builder->where('status', 1);
        }

        $rows    = $builder->orderBy($labelCol, 'ASC')->get()->getResultArray();
        $options = [];

        foreach ($rows as $row) {
            $options[$row[$meta['primaryKey']]] = $row[$labelCol];
        }

        return $this->response->setJSON([
            'status'  => 'success',
            'options' => $options,
        ]);
    }

    /**
     * Backward compatible endpoint if you already used /master-setting/dependent
     * Expected: ?child=city&parent_id=STATE_ID
     */
    public function loadDependent()
    {
        $childKey = (string) $this->request->getGet('child');
        if ($childKey === '') {
            return $this->response->setStatusCode(400)
                ->setJSON([
                    'status'  => 'error',
                    'message' => 'Missing child parameter.',
                ]);
        }

        return $this->children($childKey);
    }
	
	/**
	 * Build an id=>label map for a master key.
	 * Example: state => [1=>"NSW", 2=>"VIC"]
	 */
	protected function buildIdLabelMap(string $sourceKey, ?string $labelCol = null, bool $onlyActive = true): array
	{
		$sourceMeta = $this->metaConfig->get($sourceKey);
		if (!$sourceMeta) return [];

		$pk = $sourceMeta['primaryKey'] ?? 'id';

		// label column priority:
		// 1) explicit label_col (from display_map)
		// 2) option_label from meta
		// 3) fallback to first list column that isn't pk
		$label = $labelCol
			?: ($sourceMeta['option_label'] ?? null);

		if (!$label) {
			$list = $sourceMeta['list'] ?? [];
			$label = $list[0] ?? $pk;
			if ($label === $pk && isset($list[1])) $label = $list[1];
		}

		$b = db_connect()->table($sourceMeta['table']);

		if ($onlyActive) {
			// If table has "status" column in list, filter active
			if (in_array('status', $sourceMeta['list'] ?? [], true)) {
				$b->where('status', 1);
			}
		}

		$rows = $b->select([$pk, $label])
			->orderBy($label, 'ASC')
			->get()->getResultArray();

		$map = [];
		foreach ($rows as $r) {
			$map[(string)$r[$pk]] = (string)$r[$label];
		}
		return $map;
	}

	/**
	 * Prepare all display maps for the current meta in one shot (cached per request).
	 */
	protected function prepareDisplayMaps(array $meta): array
	{
		$maps = [];
		$displayMap = $meta['display_map'] ?? [];

		if (empty($displayMap) || !is_array($displayMap)) return $maps;

		foreach ($displayMap as $col => $cfg) {

			// ✅ STATIC MAP (status, yes/no, etc.)
			if (isset($cfg['static']) && is_array($cfg['static'])) {
				$maps[$col] = [
					'map'         => array_map('strval', $cfg['static']),
					'empty_value' => null,
					'empty_label' => '',
				];
				continue;
			}

			// ✅ FK / MASTER MAP
			$sourceKey = $cfg['source'] ?? null;
			if (!$sourceKey) continue;

			$onlyActive = array_key_exists('only_active', $cfg)
				? (bool)$cfg['only_active']
				: true;

			$maps[$col] = [
				'map'         => $this->buildIdLabelMap(
									$sourceKey,
									$cfg['label_col'] ?? null,
									$onlyActive
								),
				'empty_value' => array_key_exists('empty_value', $cfg)
									? (string)$cfg['empty_value']
									: null,
				'empty_label' => $cfg['empty_label'] ?? '',
			];
		}

		return $maps;
	}
	
}
