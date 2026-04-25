<?php

namespace App\Services;

use Config\ProfileCompletion;
use CodeIgniter\Database\BaseConnection;

class ProfileCompletionService
{
    public function __construct(
        protected BaseConnection $db,
        protected ProfileCompletion $config
    ) {}

    /**
     * Main function: return percent + missing items.
     */
    public function getUserCompletion(int $userId): array
    {
        // 1) Fetch base profile (your query)
        $userRow = $this->getUserRow($userId);

        // 2) Fetch documents presence (example table)
        $docFlags = $this->getDocumentFlags($userId);

        // Merge doc flags into row so they behave like normal fields
        $data = array_merge($userRow ?? [], $docFlags);

        // 3) Calculate score
        return $this->calculate($data);
    }

    /**
     * Your query (adjust table names if needed)
     */
    protected function getUserRow(int $userId): array
    {
        $builder = $this->db->table('users_list ul');
        $builder->select("
            ul.first_name, ul.last_name, ul.phone_no, ul.alias_name, ul.profile_pic,
            ul.last_active, ul.group_name, ul.email, ul.id as user_id,
            up.address, up.suburb, up.state, up.postcode, up.presonal_email,
            up.emergency_contact_name, up.emergency_contact_no, up.joining_date,
            up.date_of_birth, up.marriage_anniversary, up.last_working_date,
            up.bank_name, up.account_name, up.account_no, up.bsb
        ");
        $builder->join('tbl_users_profile up', 'up.user_id = ul.id', 'left');
        $builder->where('ul.id', $userId);

        return (array) ($builder->get()->getRowArray() ?? []);
    }

    /**
     * Documents logic.
     *
     * Assumption: you have a table like tbl_user_documents:
     * user_id, doc_type (id_proof/address_proof/bank_proof), status
     */
    protected function getDocumentFlags(int $userId): array
	{
		$flags = [
			'doc_id_proof'      => false,
			'doc_address_proof' => false,
			'doc_bank_proof'    => false,
		];

		$row = $this->db->table('tbl_user_documents')
			->select("
				MAX(CASE WHEN doc_type = 1 THEN 1 ELSE 0 END) AS has_id,
				MAX(CASE WHEN doc_type = 2 THEN 1 ELSE 0 END) AS has_address,
				MAX(CASE WHEN doc_type = 3 THEN 1 ELSE 0 END) AS has_bank
			", false)
			->where('user_id', $userId)
			->get()->getRowArray();

		if ($row) {
			$flags['id_proof']      = ((int)$row['has_id'] === 1);
			$flags['address_proof'] = ((int)$row['has_address'] === 1);
			$flags['bank_proof']    = ((int)$row['has_bank'] === 1);
		}

		return $flags;
	}

    /**
     * Core scoring engine.
     */
    protected function calculate(array $data): array
    {
        $weights = $this->config->weights;

        $total = 0;
        $score = 0;

        $missingFields = [];
        $missingDocs   = [];
        $section = [];

        foreach ($weights as $group => $fields) {
            $groupTotal = 0;
            $groupScore = 0;

            foreach ($fields as $field => $w) {
                if ((int)$w <= 0) {
                    continue; // skip non-scored fields
                }

                $total += $w;
                $groupTotal += $w;

                $value = $data[$field] ?? null;

                $filled = $this->isFilled($value);

                if ($filled) {
                    $score += $w;
                    $groupScore += $w;
                } else {
                    if ($group === 'documents') {
                        $missingDocs[] = $field;
                    } else {
                        $missingFields[] = $field;
                    }
                }
            }

            $section[$group] = [
                'score'   => $groupScore,
                'total'   => $groupTotal,
                'percent' => $groupTotal ? round(($groupScore / $groupTotal) * 100) : 0,
            ];
        }

        $percent = $total ? (int) round(($score / $total) * 100) : 0;

        return [
            'percent'        => min(100, $percent),
            'score'          => $score,
            'total'          => $total,
            'section'        => $section,
            'missing_fields' => $missingFields,
            'missing_docs'   => $missingDocs,
            'message'        => $this->buildMessage($percent, $missingFields, $missingDocs),
        ];
    }

    protected function isFilled($value): bool
    {
        // doc flags are boolean
        if (is_bool($value)) return $value;

        if ($value === null) return false;
        if (is_string($value) && trim($value) === '') return false;

        return true;
    }

    protected function buildMessage(int $percent, array $missingFields, array $missingDocs): ?string
    {
        if ($percent >= 100) return null;

        $missingCount = count($missingFields) + count($missingDocs);

        // Short header message
        return "Your profile is {$percent}% complete. Please complete it ASAP.";
    }
}
