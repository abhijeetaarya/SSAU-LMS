<?php 

namespace Modules\Consent\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;

class ConsentFormVersionModel extends Model {
	
	protected $table = 'consent_form_versions';
    protected $primaryKey = 'id';
    protected $allowedFields = ['consent_form_id','version','html_body','status','published_at'];
    protected $useTimestamps = true;
    protected $returnType = 'array';
	
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	/**
	 * Backward compatible: latest published (Live) version.
	 */
	public function getLatestPublished(int $formId): ?array
    {
        return $this->where('consent_form_id',$formId)
            ->where('status','published')
            ->orderBy('version','DESC')
            ->first();
    }

	/**
	 * Preferred name: get current Live (published) version.
	 */
	public function getLive(int $formId): ?array
	{
		return $this->getLatestPublished($formId);
	}

	/**
	 * Next version number (safe, based on MAX(version)).
	 */
	public function nextVersionNumber(int $formId): int
	{
		$row = $this->selectMax('version')
			->where('consent_form_id', $formId)
			->first();
		return ((int)($row['version'] ?? 0)) + 1;
	}

	/**
	 * Create a new Draft by cloning the current Live version (or empty if none).
	 */
	public function createDraftFromLive(int $formId): array
	{
		$live = $this->getLive($formId);
		$id = $this->insert([
			'consent_form_id' => $formId,
			'version'         => $this->nextVersionNumber($formId),
			'html_body'       => (string)($live['html_body'] ?? '<h3>Consent</h3><p>...</p>'),
			'status'          => 'draft',
		]);
		return $this->find($id);
	}

	/**
	 * Publish a version (Make Live) and archive the previous Live version.
	 */
	public function publishVersion(int $formId, int $versionId): void
	{
		// archive existing published versions
		$this->where('consent_form_id', $formId)
			->where('status', 'published')
			->set(['status' => 'archived'])
			->update();

		$this->update($versionId, [
			'status'       => 'published',
			'published_at' => date('Y-m-d H:i:s'),
		]);
	}

    public function getDraftOrCreate(int $formId): array
    {
        $draft = $this->where('consent_form_id',$formId)->where('status','draft')->orderBy('version','DESC')->first();
        if ($draft) return $draft;

        // New draft should always be a new version number (safe MAX based)
        $id = $this->insert([
            'consent_form_id' => $formId,
            'version'         => $this->nextVersionNumber($formId),
            'html_body'       => '<h3>Consent</h3><p>...</p>',
            'status'          => 'draft'
        ]);

        return $this->find($id);
    }
	
}
