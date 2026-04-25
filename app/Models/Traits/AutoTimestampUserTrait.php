<?php

namespace App\Models\Traits;

use CodeIgniter\I18n\Time;

trait AutoTimestampUserTrait
{
    // Only keep NEW properties (not present in CI Model)
    protected bool $autoUserstamp = true;

    protected string $createdByField = 'created_by';
    protected string $updatedByField = 'updated_by';

    protected ?int $systemUserId = 0; // for CLI/cron (0 or 1), optional

    /**
     * Call this from BaseModel constructor
     */
    protected function initializeAutoStamps(): void
    {
        // Use CI Model built-in timestamp fields if enabled
        if (property_exists($this, 'useTimestamps') && $this->useTimestamps) {
            $this->beforeInsert[] = 'stampCreatedAt';
            $this->beforeUpdate[] = 'stampUpdatedAt';
        }

        if ($this->autoUserstamp) {
            $this->beforeInsert[] = 'stampCreatedBy';
            $this->beforeUpdate[] = 'stampUpdatedBy';
        }
    }

    protected function nowAu(): string
    {
        return Time::now('Australia/Sydney')->toDateTimeString();
    }

    protected function currentUserId(): ?int
	{
		try {
			helper('auth');

			// 1) best: current_user()
			if (function_exists('current_user')) {
				$u = current_user();
				if ($u && isset($u->id)) {
					return (int) $u->id;
				}
			}

			// 2) fallback: auth()->user() (some setups)
			if (function_exists('auth')) {
				$u = auth()->user();
				if ($u && isset($u->id)) {
					return (int) $u->id;
				}
			}
		} catch (\Throwable $e) {
			// ignore
		}

		// fallback for CLI/cron
		return $this->systemUserId;
	}

    // ---------------- timestamps ----------------
    protected function stampCreatedAt(array $data): array
    {
        // These exist in CI Model already:
        // $this->createdField, $this->updatedField
        $createdField = $this->createdField ?? 'created_at';
        $updatedField = $this->updatedField ?? 'updated_at';

        $now = $this->nowAu();

        if (! isset($data['data'][$createdField])) {
            $data['data'][$createdField] = $now;
        }
        if (! isset($data['data'][$updatedField])) {
            $data['data'][$updatedField] = $now;
        }

        return $data;
    }

    protected function stampUpdatedAt(array $data): array
    {
        $updatedField = $this->updatedField ?? 'updated_at';
        $data['data'][$updatedField] = $this->nowAu();
        return $data;
    }

    // ---------------- user stamps ----------------
    protected function stampCreatedBy(array $data): array
    {
        $uid = $this->currentUserId();
        if ($uid === null) return $data;

        if (! isset($data['data'][$this->createdByField])) {
            $data['data'][$this->createdByField] = $uid;
        }
        if (! isset($data['data'][$this->updatedByField])) {
            $data['data'][$this->updatedByField] = $uid;
        }

        return $data;
    }

    protected function stampUpdatedBy(array $data): array
    {
        $uid = $this->currentUserId();
        if ($uid === null) return $data;

        $data['data'][$this->updatedByField] = $uid;
        return $data;
    }
}
