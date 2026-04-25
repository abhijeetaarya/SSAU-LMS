<?php namespace Modules\Consent\Services;

/**
 * ============================================================
 * ConsentService
 * ============================================================
 *
 * Core domain service for the Consent module.
 *
 * Responsibilities:
 * -----------------
 * 1. Create consent instances (token-based links)
 * 2. Render consent (customer + admin preview)
 * 3. Save answers (custom fields)
 * 4. Capture digital signature
 * 5. Freeze resolved HTML (legal snapshot)
 * 6. Generate PDF + upload to S3
 * 7. Provide signed summary views
 *
 * Design principles:
 * ------------------
 * - Controller should be THIN
 * - All business rules live here
 * - Same rendering logic for:
 *     • Customer view
 *     • Admin preview
 *     • PDF generation
 * - Once signed → content is immutable
 *
 * IMPORTANT:
 * ----------
 * - Never regenerate resolved_html after signing
 * - PDF must always use frozen resolved_html
 * - Placeholder resolution must be deterministic
 *
 * LEGAL WARNING:
 * -------------
 * Once a consent is signed:
 * - resolved_html must NEVER change
 * - PDF must ALWAYS be generated from resolved_html
 * - Do NOT re-resolve placeholders after signing
 */
use Modules\Consent\Models\{
    ConsentFormModel,
    ConsentFormVersionModel,
    ConsentFormFieldModel,
    ConsentInstanceModel,
    ConsentSignatureModel,
    ConsentStatusLogModel
};

use Modules\Master\Models\CustomField\{
    CustomFieldModel,
    CustomFieldValueModel
};

use App\Services\S3Service;

class ConsentService
{
	/**
     * Module key used in custom_field_values table
     * All consent answers are stored against this key.
     */
    private string $answersModuleKey = 'consent';
	
	public function createInstance(int $consentFormId, string $module, int $recordId, ?int $createdBy = null): array 
	{ 
		$form = (new ConsentFormModel())->find($consentFormId);
		if (!$form || $form['status'] !== 'published')
		{
			throw new \RuntimeException('Consent form not published');
		}

		// Prevent duplicate active consent for same form + record
		$activeStatuses = ['draft', 'sent', 'opened', 'submitted'];
		$existing = (new ConsentInstanceModel())
			->where('consent_form_id', $consentFormId)
			->where('module', $module)
			->where('record_id', $recordId)
			->whereIn('status', $activeStatuses)
			->first();

		if ($existing) {
			throw new \RuntimeException('An active consent of this type already exists for this record (Status: ' . ucfirst($existing['status']) . ').');
		}

		$ver = (new ConsentFormVersionModel()) 
				->where('consent_form_id', $consentFormId) 
				->where('status', 'published') 
				->orderBy('version', 'DESC') 
				->first(); 
				
		if (!$ver) { 
			throw new \RuntimeException('No published consent HTML version found'); 
		} 
		
		$token = bin2hex(random_bytes(32)); 
		$instanceId = (new ConsentInstanceModel())->insert([ 
			'consent_form_id' => $consentFormId, 
			'consent_version' => (int) $ver['version'], 
			'module' => $module, 
			'record_id' => $recordId, 
			'token' => $token, 
			'status' => 'sent', 
			'sent_at' => date('Y-m-d H:i:s'), 
			'created_by' => $createdBy 
		]); 
		
		$this->logStatus((int)$instanceId, null, 'sent', 'Created + Sent', [ 'user_id' => $createdBy, 'ip' => null, ]); 
		return (new ConsentInstanceModel())->find((int)$instanceId); 
	}
	
	
    /* =========================================================
     * PUBLIC: Render consent page by token
     * =======================================================*/
    public function renderByToken(string $token, string $ctxDate): array
    {
        $instModel = new ConsentInstanceModel();
        $inst = $instModel->where('token', trim($token))->first();
        if (!$inst) throw new \RuntimeException('Invalid token');

        $this->markOpened((int)$inst['id'], $inst);

        $form = (new ConsentFormModel())->find((int)$inst['consent_form_id']);
        if (!$form) throw new \RuntimeException('Consent form missing');

        $version = (new ConsentFormVersionModel())
            ->where('consent_form_id', (int)$inst['consent_form_id'])
            ->where('version', (int)$inst['consent_version'])
            ->first();

        if (!$version) throw new \RuntimeException('Consent HTML version missing');

        /* ---------- mapped fields ---------- */
        $mapRows = (new ConsentFormFieldModel())
            ->where('consent_form_id', (int)$form['id'])
            ->orderBy('sort_order', 'ASC')
            ->findAll();

        $fieldIds = [];
        foreach ($mapRows as $r) {
            if (!empty($r['field_id'])) {
                $fieldIds[] = (int)$r['field_id'];
            }
        }

        $fields = [];
		$options = [];
        if ($fieldIds) {
            $fields = (new CustomFieldModel())
                ->whereIn('id', $fieldIds)
                ->where('status', 1)
                ->orderBy('sort_order', 'ASC')
                ->findAll();
			
			/* ------------------------------
             * Load option sets (select/radio/checkbox)
             * ------------------------------ */
			

			$optionRows = db_connect()->table('custom_field_options')
				->whereIn('field_id', array_column($fields, 'id'))
				->orderBy('sort_order', 'ASC')
				->get()
				->getResultArray();

			foreach ($optionRows as $row) {
				$fid = (int) $row['field_id'];

				$options[$fid][] = [
					'label' => $row['option_label'],
					'value' => $row['option_value'],
				];
			}
        }

        /* ---------- normalize answers ---------- */
        $values  = (new CustomFieldValueModel())->getValuesForRecord(
            $this->answersModuleKey,
            (int)$inst['id']
        );

        /* ---------- signature ---------- */
        $db = db_connect();
        $signature = $db->table('consent_signatures')
            ->where('consent_instance_id', (int)$inst['id'])
            ->get()->getRowArray() ?: [];

        /* ---------- record (lead/customer) ---------- */
        $record = $this->loadRecordData(
            (string)$inst['module'],
            (int)$inst['record_id']
        );

        /* ---------- resolve placeholders (view-time) ---------- */
        $version['html_body'] = $this->resolveHtmlPlaceholders(
            (string)$version['html_body'],
            $record,
            $values,
            $signature
        );

        return [
            'inst'    => $inst,
            'form'    => $form,
            'version' => $version,
            'fields'  => $fields,
			'options' => $options,
            'values'  => $values,
			'record'  => $record
        ];
    }

    /* =========================================================
     * PUBLIC: Save answers
     * =======================================================*/
    public function saveAnswers(string $token, array $post, array $actor): void
    {
        $instModel = new ConsentInstanceModel();
        $inst = $instModel->where('token', trim($token))->first();
        if (!$inst) throw new \RuntimeException('Invalid token');

        if ($this->isLocked($inst)) throw new \RuntimeException('Consent locked');

        $mappedFieldIds = $this->getMappedFieldIds((int)$inst['consent_form_id']);
        $mappedSet = array_flip($mappedFieldIds);

        $valueModel = new CustomFieldValueModel();

        foreach ($post as $k => $v) {
            if (strpos((string)$k, 'cf_') !== 0) continue;

            $fid = (int)substr((string)$k, 3);
            if ($fid <= 0 || !isset($mappedSet[$fid])) continue;

            if (is_array($v)) {
                $v = implode(', ', array_map('strval', $v));
            }

            $valueModel->upsert([
                'module_key' => $this->answersModuleKey,
                'record_id'  => (int)$inst['id'],
                'field_id'   => $fid,
                'value'      => (string)$v,
            ]);
        }

        $instModel->update((int)$inst['id'], [
            'status'       => 'submitted',
            'submitted_at' => date('Y-m-d H:i:s'),
        ]);

        $this->logStatus((int)$inst['id'], $inst['status'], 'submitted', 'Form submitted', $actor);
    }

    /* =========================================================
     * PUBLIC: Sign + freeze HTML
     * =======================================================*/
    public function sign(string $token, array $payload, array $actor): void
	{
		$instModel = new ConsentInstanceModel();
		$inst = $instModel->where('token', trim($token))->first();
		if (!$inst) throw new \RuntimeException('Invalid token');

		if ($this->isLocked($inst)) throw new \RuntimeException('Consent locked');

		// Save signature (already fixed earlier)
		$sigModel = new ConsentSignatureModel();
		$row = $sigModel->where('consent_instance_id', (int)$inst['id'])->first();

		$sigData = [
			'consent_instance_id' => (int)$inst['id'],
			'signature_data'      => (string)($payload['signature_data'] ?? ''),
			'signed_ip'           => $actor['ip'] ?? null,
			'signed_user_agent'   => $actor['ua'] ?? null,
		];

		if ($row) {
			$sigModel->update($row['id'], $sigData);
		} else {
			$sigData['created_at'] = date('Y-m-d H:i:s');
			$sigModel->insert($sigData);
		}
		
		$data = $this->renderByToken($token, date('Y-m-d'));
		$resolvedHtml = (string)($data['version']['html_body'] ?? '');

		if (trim($resolvedHtml) === '') {
			throw new \RuntimeException('Resolved HTML empty at sign time');
		}
		
		$instModel->update((int)$inst['id'], [
			'resolved_html' => $resolvedHtml,
			'status'        => 'signed',
			'signed_at'     => date('Y-m-d H:i:s'),
			'locked_at'     => date('Y-m-d H:i:s'),
		]);

		$this->logStatus((int)$inst['id'], $inst['status'], 'signed', 'Signed', $actor);
	}

    /* =========================================================
     * PDF generation
     * =======================================================*/
	 
	public function generateAndUploadPdf(int $instanceId): array
	{
		$instModel = new ConsentInstanceModel();
		$inst = $instModel->find($instanceId);

		if (!$inst) {
			throw new \RuntimeException('Consent instance not found');
		}

		$resolved = trim((string)($inst['resolved_html'] ?? ''));

		if ($resolved === '') {
			$data = $this->renderByToken($inst['token'], date('Y-m-d'));
			$resolved = (string)($data['version']['html_body'] ?? '');
		}
		if (trim($resolved) === '') {
			throw new \RuntimeException('Resolved HTML missing');
		}

		// Record (lead/customer)
		$record = $this->loadRecordData((string)$inst['module'], (int)$inst['record_id']);

		// Signature + IP
		$sig = db_connect()->table('consent_signatures')
			->where('consent_instance_id', (int)$inst['id'])
			->get()->getRowArray() ?: [];

		$signatureData = (string)($sig['signature_data'] ?? '');
		$signedIp      = (string)($sig['signed_ip'] ?? '');
		
		// App config (logo, company)
		$appConfig = db_connect()->table('tbl_app_config')
			->where('id', 1)
			->get()->getRowArray() ?: [];

		// Terms text (from mapped terms field)
		$termsText = $this->getTermsTextForInstance($inst, date('Y-m-d'));

		// Hash for audit
		$hash = hash('sha256', $resolved);
		
		helper('consent_fields');
		$data = $this->renderByToken($inst['token'], date('Y-m-d'));
		
		$renderFields = [];
		foreach (($data['fields'] ?? []) as $f) {
			$t = strtolower((string)($f['type'] ?? ''));
			if (in_array($t, ['terms', 'signature'], true)) continue;
			$renderFields[] = $f;
		}
		//echo "<pre>";print_r($data);die;
		$options = $data['options'] ?? [];
		$valuesRaw = $data['values'] ?? [];
		$values = [];

		if ($valuesRaw) {
			// If already map (field_id => value), keep it
			$isMap = array_keys($valuesRaw) !== range(0, count($valuesRaw) - 1);

			if ($isMap) {
				$values = $valuesRaw;
			} else {
				// Convert rows to map
				foreach ($valuesRaw as $r) {
					$fid = (int)($r['field_id'] ?? 0);
					if ($fid <= 0) continue;
					$values[$fid] = (string)($r['value'] ?? '');
				}
			}
		}
		
		// Render PDF HTML (full preview layout)
		$pdfHtml = view('\Modules\Consent\Views\pdf\consent_pdf', [
			'inst'            => $inst,
			'form'            => (new ConsentFormModel())->find((int)$inst['consent_form_id']),
			'record'          => $record,
			'resolved_html'   => $resolved,
			'signature_data'  => $signatureData,
			'terms_text'      => $termsText,
			'appConfig'       => (object)$appConfig,
			'audit_hash'      => $hash,
			'signed_ip'       => $signedIp,
			'renderFields'   => $renderFields,
			'options'        => $options,
			'values'         => $values,
		]);
		//echo $pdfHtml;die;
		// Generate PDF (multi-page ready)
		$mpdf = new \Mpdf\Mpdf([
			'tempDir'       => WRITEPATH . 'mpdf',
			'format'        => 'A4',
			'margin_left'   => 12,
			'margin_right'  => 12,
			'margin_top'    => 14,
			'margin_bottom' => 18,
		]);

		// Footer with page numbers + hash
		$mpdf->SetHTMLFooter(view('\Modules\Consent\Views\pdf\footer', [
			'inst' => $inst,
			'ip'   => $signedIp,
			'hash' => $hash,
		]));

		$mpdf->WriteHTML($pdfHtml);

		$localPath = WRITEPATH . "consents/consent_{$instanceId}.pdf";
		//$mpdf->Output($localPath, 'I');die;
		$mpdf->Output($localPath, 'F');
		
		// Upload to S3 (IMPORTANT: localPath first, then key)
		$s3 = service('s3');
		$recordId = (int)($inst['record_id'] ?? 0);
		$key = "uploads/{$recordId}/consent_{$instanceId}.pdf";
		
		$url = $s3->putBinary( $key, $localPath, 'application/pdf');

		if (!$url || !isset($url['url'])) {
			log_message('error', 'Consent PDF S3 upload failed for instance ' . $instanceId);
			throw new \RuntimeException('Failed to upload consent PDF');
		}

		// Save PDF URL
		$instModel->update($instanceId, [
			'pdf_url'          => (string)$url['url'],
			'pdf_generated_at' => date('Y-m-d H:i:s'),
		]);

		return [
			'local_path' => $localPath,
			's3_url'     => (string)$url['url'],
			'hash'       => $hash,
		];
	}
	
	private function getTermsTextForInstance(array $inst, string $ctxDate): string
	{
		$formId = (int)$inst['consent_form_id'];

		// mapped field ids
		$mapRows = (new ConsentFormFieldModel())
			->where('consent_form_id', $formId)
			->orderBy('sort_order', 'ASC')
			->findAll();
		
		$fieldIds = [];
		foreach ($mapRows as $r) {
			if (!empty($r['field_id'])) $fieldIds[] = (int)$r['field_id'];
		}
		if (!$fieldIds) return '';

		// load fields and find first "terms" field
		$termsField = (new CustomFieldModel())
			->whereIn('id', $fieldIds)
			->where('status', 1)
			->orderBy('sort_order', 'ASC')
			->findAll();

		$termsFieldId = 0;
		foreach ($termsField as $f) {
			if (strtolower((string)($f['type'] ?? '')) === 'terms') {
				$termsFieldId = (int)$f['id'];
				break;
			}
		}
		
		if ($termsFieldId <= 0) return '';
		
		// read value saved in custom_field_values (module_key=consent, record_id=instanceId)
		$row = db_connect()->table('custom_fields')
			->select('placeholder')
			->where('id', $termsFieldId)
			->get()->getRowArray();
		//echo "<pre>";print_r($row);die;
		$val = (string)($row['placeholder'] ?? '');

		// allow html stored in terms
		return $val;
	}
	
    /* =========================================================
     * INTERNAL HELPERS
     * =======================================================*/
    private function markOpened(int $instanceId, ?array $inst = null): void
    {
        $m = new ConsentInstanceModel();
        $inst = $inst ?: $m->find($instanceId);
        if (!$inst) return;

        if (empty($inst['opened_at'])) {
            $old = (string)($inst['status'] ?? '');
            $new = ($old === 'sent') ? 'opened' : $old;

            $m->update($instanceId, [
                'opened_at' => date('Y-m-d H:i:s'),
                'status'    => $new,
            ]);

            $this->logStatus($instanceId, $old, $new, 'Customer opened link', [
                'user_id' => null,
                'ip'      => null,
            ]);
        }
    }
	
	/* =========================================================
     * PLACEHOLDER RESOLUTION ENGINE
     * =========================================================
     *
     * Supported placeholders:
     * -----------------------
     * {{lead.first_name}}
     * {{record.email}}
     * {{cf_12}} or {{cf:12}}
     * {{signature_image}}
     * {{signature_name}}
     * {{signature_date}}
     *
     * Rules:
     * ------
     * - Missing placeholders resolve to empty string
     * - HTML editor controls structure, not data
     * - Signature image is NOT escaped
     */
    private function resolveHtmlPlaceholders(string $html, array $record, array $values, array $signature): string
    {
        if ($html === '') return $html;

        $flat = [];

        foreach ($record as $k => $v) {
            if (is_scalar($v) || $v === null) {
                $flat["lead.$k"] = (string)$v;
            }
        }

        // Company/app config placeholders
        $appConfig = db_connect()->table('tbl_app_config')->where('id', 1)->get()->getRowArray() ?: [];
        foreach ($appConfig as $k => $v) {
            if (is_scalar($v) || $v === null) {
                $flat["company.$k"] = (string)$v;
            }
        }

        foreach ($values as $fid => $v) {
            if (is_array($v)) {
                $v = implode(', ', array_map('strval', $v));
            }
            $flat["cf_$fid"] = (string)$v;
            $flat["cf:$fid"] = (string)$v;
        }

        $flat['signature_image'] = (string)($signature['signature_data'] ?? '');

        return preg_replace_callback('/\{\{\s*(.*?)\s*\}\}/', function ($m) use ($flat) {
            $key = str_replace([':', ' '], ['.', ''], trim($m[1]));
            if (!array_key_exists($key, $flat)) return '';
            if ($key === 'signature_image') return $flat[$key];
            return esc($flat[$key]);
        }, $html);
    }

    private function loadRecordData(string $module, int $recordId): array
	{
		$module = strtolower(trim($module));
		if ($recordId <= 0) return [];

		$db = db_connect();

		if (in_array($module, ['lead', 'leads'], true)) {
			$row = $db->table('leads')->where('id', $recordId)->get()->getRowArray();
			return is_array($row) ? $row : [];
		}

		return [];
	}

    private function getMappedFieldIds(int $formId): array
    {
        $rows = (new ConsentFormFieldModel())
            ->select('field_id')
            ->where('consent_form_id', $formId)
            ->findAll();

        return array_map(fn($r) => (int)$r['field_id'], $rows);
    }

    public function isLocked(array $inst): bool
	{
		if (!empty($inst['locked_at'])) return true;

		$status = (string)($inst['status'] ?? '');
		return in_array($status, ['signed','approved','rejected','expired','revoked'], true);
	}

    private function logStatus(int $instanceId, ?string $old, string $new, string $note, array $actor): void
    {
        (new ConsentStatusLogModel())->insert([
            'consent_instance_id' => $instanceId,
            'old_status'          => $old,
            'new_status'          => $new,
            'note'                => $note,
            'changed_by'          => $actor['user_id'] ?? null,
            'ip_address'          => $actor['ip'] ?? null,
            'created_at'          => date('Y-m-d H:i:s'),
        ]);
    }
	
	public function renderSignedSummaryByToken(string $token, string $ctxDate): array 
	{ 
		$data = $this->renderByToken($token, $ctxDate); 
		// load signature 
		$db = db_connect(); 
		$sig = $db->table('consent_signatures')
				->where('consent_instance_id', (int)$data['inst']['id'])
				->get()->getRowArray(); 
		$data['signature'] = $sig ?: null; return $data; 
	}
	
	
	/* =========================================================
     * PREVIEW RENDERING (ADMIN)
     * =========================================================
     *
     * Purpose:
     * --------
     * Render ANY consent version in the exact same layout
     * as the customer consent page, but in READ-ONLY mode.
     *
     * Used by:
     * --------
     * - Admin "Preview" screen
     * - Version QA / compliance review
     *
     * Key behaviors:
     * --------------
     * - No token required
     * - No instance required
     * - No DB writes
     * - Uses sample record data for placeholders
     * - Signature + terms are visible but disabled
     *
     * Why this exists:
     * ----------------
     * So preview, customer view, and PDF NEVER diverge.
     */
	
	public function renderPreviewForVersion(
		int $consentFormId,
        int $versionId,
        array $record = [],            // sample lead/customer data
        string $ctxDate = null,         // effective date (defaults today)
        array $sampleValues = [],       // optional CF sample values
        array $sampleSignature = []     // optional signature preview
	): array 
	{
    
		$ctxDate = $ctxDate ?: date('Y-m-d');
		
		/* ------------------------------
         * Load consent form + version
         * ------------------------------ */
		$form = (new ConsentFormModel())->find($consentFormId);
		if (!$form) {
			throw new \RuntimeException('Consent form not found');
		}

		$ver = (new ConsentFormVersionModel())->find($versionId);
		if (!$ver || (int)$ver['consent_form_id'] !== $consentFormId) {
			throw new \RuntimeException('Invalid consent version');
		}
		
		 /* ------------------------------
         * Load app branding config
         * (logo, company name, etc.)
         * ------------------------------ */
		$appConfig = db_connect()->table('tbl_app_config')
			->where('id', 1)->get()->getRowArray() ?: [];

		/* ------------------------------
         * Load mapped custom fields
         * ------------------------------ */
		$mapRows = (new ConsentFormFieldModel())
			->where('consent_form_id', $consentFormId)
			->orderBy('sort_order', 'ASC')
			->findAll();

		$fieldIds = array_map(fn($r) => (int)$r['field_id'], $mapRows);
		$fieldIds = array_values(array_filter($fieldIds));

		$fields  = [];
		$options = [];
		
		/**
		 * IMPORTANT:
		 * ----------
		 * We apply effective_from / effective_to filters
		 * so preview matches what customer sees TODAY.
		 */
		if ($fieldIds) {
			// keep effective dating (same as customer)
			$fields = (new CustomFieldModel())
				->whereIn('id', $fieldIds)
				->where('status', 1)
				->groupStart()
					->where('effective_from_date IS NULL')
					->orWhere('effective_from_date <=', $ctxDate)
				->groupEnd()
				->groupStart()
					->where('effective_to_date IS NULL')
					->orWhere('effective_to_date >=', $ctxDate)
				->groupEnd()
				->orderBy('sort_order', 'ASC')
				->findAll();

			/* ------------------------------
             * Load option sets (select/radio/checkbox)
             * ------------------------------ */
			$options = [];

			$optionRows = db_connect()->table('custom_field_options')
				->whereIn('field_id', array_column($fields, 'id'))
				->orderBy('sort_order', 'ASC')
				->get()
				->getResultArray();

			foreach ($optionRows as $row) {
				$fid = (int) $row['field_id'];

				$options[$fid][] = [
					'label' => $row['option_label'],
					'value' => $row['option_value'],
				];
			}
		}

		/* ------------------------------
         * Prepare values map
         * Format: [field_id => value]
         * ------------------------------ */
		$values = [];
		if (!empty($sampleValues)) {
			
			foreach ($sampleValues as $k => $v) {
				if (is_numeric($k)) {
					$values[(int)$k] = is_array($v) ? json_encode($v) : (string)$v;
				} else {
					if (strpos((string)$k, 'cf_') === 0) {
						$fid = (int)substr((string)$k, 3);
						if ($fid > 0) $values[$fid] = is_array($v) ? json_encode($v) : (string)$v;
					}
				}
			}
		}

		/* ------------------------------
         * Prepare signature preview
         * ------------------------------ */
		$signature = array_merge([
			'signature_data' => '',
			'signer_name'    => '',
			'created_at'     => '',
			'signed_ip'      => '',
		], $sampleSignature);

		/* ------------------------------
         * Resolve placeholders in HTML
         * ------------------------------
         *
         * This uses the SAME resolver as:
         * - Customer view
         * - PDF generation
         */
		$ver['html_body_raw'] = (string)($ver['html_body'] ?? '');
		$ver['html_body'] = $this->resolveHtmlPlaceholders(
			$ver['html_body_raw'],
			$record,
			$values,
			$signature
		);

		/* ------------------------------
         * Detect special fields
         * ------------------------------ */
		$hasSignatureField = false;
		$termsField = null;
		foreach ($fields as $f) {
			$t = strtolower((string)($f['type'] ?? ''));
			if ($t === 'signature') $hasSignatureField = true;
			if ($t === 'terms' && $termsField === null) $termsField = $f;
		}

		return [
			'form'    => $form,
			'version' => $ver,
			'fields'  => $fields,
			'options' => $options,
			'values'  => $values,
			'record'  => $record,
			'signature' => $signature,
			'has_signature_field' => $hasSignatureField,
			'terms_field'         => $termsField,
			'appConfig'           => (object)$appConfig,
		];
	}
	
	/**
	 * Revoke (void) a consent instance.
	 *
	 * Policy (as requested):
	 * ----------------------
	 * ✅ Allow revoking even if already SIGNED.
	 * This does not delete anything; it simply marks the record as revoked.
	 *
	 * Why:
	 * ----
	 * Sometimes consent must be voided due to wrong details, compliance request,
	 * duplicate record, customer request, etc.
	 *
	 * Effects:
	 * --------
	 * - status -> revoked
	 * - locked_at -> set (prevents further edits/signing)
	 * - optional revoke fields saved if columns exist
	 * - status log inserted for audit
	 *
	 * Notes:
	 * ------
	 * - "revoked" becomes a terminal state.
	 * - Your UI should show "revoked" clearly.
	 */
	public function revokeByToken(string $token, array $actor, ?string $reason = null): void
	{
		$token = trim($token);
		if ($token === '') throw new \RuntimeException('Token is required');

		$inst = (new ConsentInstanceModel())->where('token', $token)->first();
		if (!$inst) throw new \RuntimeException('Consent instance not found');

		$this->revokeByInstanceId((int)$inst['id'], $actor, $reason);
	}

	public function revokeByInstanceId(int $instanceId, array $actor, ?string $reason = null): void
	{
		$instanceId = (int)$instanceId;
		if ($instanceId <= 0) throw new \RuntimeException('Invalid instance id');

		$instModel = new ConsentInstanceModel();
		$inst = $instModel->find($instanceId);
		if (!$inst) throw new \RuntimeException('Consent instance not found');

		$oldStatus = (string)($inst['status'] ?? '');

		// Idempotent: if already revoked do nothing
		if ($oldStatus === 'revoked') {
			return;
		}

		$now = date('Y-m-d H:i:s');

		// Always lock on revoke
		$update = [
			'status'    => 'revoked',
			'locked_at' => $now,
		];

		// Optional columns (applied only if present in consent_instances)
		$optional = [
			'revoked_at'    => $now,
			'revoked_by'    => $actor['user_id'] ?? null,
			'revoke_reason' => $reason,
		];

		$update = $this->filterExistingInstanceColumns($update + $optional);

		$instModel->update($instanceId, $update);

		// Audit log
		$note = 'Revoked';
		if ($reason) $note .= ': ' . $reason;

		$this->logStatus(
			$instanceId,
			$oldStatus ?: null,
			'revoked',
			$note,
			$actor
		);
	}

	/**
	 * Helper: updates only columns that exist in consent_instances.
	 * Prevents SQL errors if you haven't added revoke columns yet.
	 */
	private function filterExistingInstanceColumns(array $data): array
	{
		static $cols = null;

		if ($cols === null) {
			$db = db_connect();
			$fields = $db->getFieldNames('consent_instances');
			$cols = array_flip($fields ?: []);
		}

		$out = [];
		foreach ($data as $k => $v) {
			if (isset($cols[$k])) $out[$k] = $v;
		}
		return $out;
	}

	
}
