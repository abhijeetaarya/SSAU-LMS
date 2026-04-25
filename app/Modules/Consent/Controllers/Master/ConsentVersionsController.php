<?php

namespace Modules\Consent\Controllers\Master;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

use Modules\Consent\Models\ConsentFormModel;
use Modules\Consent\Models\ConsentFormVersionModel;
use Modules\Consent\Models\ConsentInstanceModel;

class ConsentVersionsController extends BaseController
{
	protected ConsentFormVersionModel $versionModel;
	protected ConsentInstanceModel $instanceModel;

	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
	{
		parent::initController($request, $response, $logger);
		$this->versionModel  = new ConsentFormVersionModel();
		$this->instanceModel = new ConsentInstanceModel();
	}

	/**
	 * Show all versions of a form
	 */
	public function index($formId)
	{
		$formId = (int)$formId;
		$form = (new ConsentFormModel())->find($formId);
		if (!$form) throw new \RuntimeException('Consent form not found');

		$versions = $this->versionModel
			->where('consent_form_id', $formId)
			->orderBy('version', 'DESC')
			->findAll();

		foreach ($versions as &$v) {
			$v['used_count'] = $this->instanceModel
				->where('consent_form_id', $formId)
				->where('consent_version', (int)$v['version'])
				->countAllResults();
		}

		return view('\\Modules\\Consent\\Views\\master\\versions_index', array_merge($this->data, compact('form','versions')));
	}

	public function create($formId)
	{
		$formId = (int)$formId;
		$form = (new ConsentFormModel())->find($formId);
		if (!$form) throw new \RuntimeException('Consent form not found');

		$draft = $this->versionModel->createDraftFromLive($formId);
		return redirect()->to(site_url('consent-master/forms/'.$formId.'/versions/'.$draft['id'].'/edit'));
	}
	
	public function edit($formId, $versionId)
	{
		$formId = (int)$formId;
		$versionId = (int)$versionId;

		$form = (new ConsentFormModel())->find($formId);
		if (!$form) throw new \RuntimeException('Consent form not found');

		$ver = $this->versionModel->find($versionId);
		if (!$ver || (int)$ver['consent_form_id'] !== $formId) throw new \RuntimeException('Invalid version');

		if (($ver['status'] ?? '') !== 'draft') {
			return redirect()->to(site_url('consent-master/forms/'.$formId.'/versions'))
				->with('error', 'Only Draft versions can be edited. Create a new draft to make changes.');
		}

		return view('\\Modules\\Consent\\Views\\master\\version_edit', array_merge($this->data, compact('form','ver')));
	}

	public function save($formId, $versionId)
	{
		$formId = (int)$formId;
		$versionId = (int)$versionId;

		$ver = $this->versionModel->find($versionId);
		if (!$ver || (int)$ver['consent_form_id'] !== $formId) throw new \RuntimeException('Invalid version');

		if (($ver['status'] ?? '') !== 'draft') {
			return redirect()->back()->with('error', 'Only Draft versions can be saved.');
		}

		$this->versionModel->update($versionId, [
			'html_body' => (string)$this->request->getPost('html_body'),
		]);

		return redirect()->back()->with('success','Draft saved');
	}

	public function publish($formId, $versionId)
	{
		$formId = (int)$formId;
		$versionId = (int)$versionId;

		$ver = $this->versionModel->find($versionId);
		if (!$ver || (int)$ver['consent_form_id'] !== $formId) throw new \RuntimeException('Invalid version');

		$this->versionModel->publishVersion($formId, $versionId);

		return redirect()->to(site_url('consent-master/forms'))
			->with('success','Version v' . (int) $ver['version'] . ' is now Live');
	}

	public function preview($formId, $versionId)
	{
		$formId    = (int)$formId;
		$versionId = (int)$versionId;

		$svc = new \Modules\Consent\Services\ConsentService();

		$record = [
			'first_name' => '[[FIRST_NAME]]',
			'last_name'  => '[[LAST_NAME]]',
			'email'      => '[[EMAIL]]',
			'phone_no'   => '[[PHONE_NO]]',
			'address'    => '[[ADDRESS]]'
		];

		$ctxDate = date('Y-m-d');
		$data = $svc->renderPreviewForVersion($formId, $versionId, $record, $ctxDate);

		$data['inst'] = [
			'id' => 0,
			'token' => '',
			'status' => 'preview',
			'consent_form_id' => $formId,
			'consent_version' => (int)($data['version']['version'] ?? 1),
			'module' => 'leads',
			'record_id' => 0,
			'sent_at' => null,
			'locked_at' => null,
		];

		$data['isPreview'] = true;

		return view('\Modules\Consent\Views\consent_form', array_merge($this->data, $data));
	}
	
	/**
	 * AJAX: return version history for inline display on the editor page.
	 */
	public function versionsData($formId)
	{
		$formId = (int) $formId;

		$versions = $this->versionModel
			->where('consent_form_id', $formId)
			->orderBy('version', 'DESC')
			->findAll();

		foreach ($versions as &$v) {
			$v['used_count'] = $this->instanceModel
				->where('consent_form_id', $formId)
				->where('consent_version', (int) $v['version'])
				->countAllResults(false);
		}

		return $this->response->setJSON(['versions' => $versions]);
	}

	public function placeholders(int $formId)
	{
		if (!$this->request->isAJAX()) {
			return $this->response->setStatusCode(404);
		}

		$lead = [
			['label' => 'First Name', 'token' => '{{lead.first_name}}'],
			['label' => 'Last Name',  'token' => '{{lead.last_name}}'],
			['label' => 'Email',      'token' => '{{lead.email}}'],
			['label' => 'Phone No.',  'token' => '{{lead.phone_no}}'],
			['label' => 'Mobile No.', 'token' => '{{lead.mobile_no}}'],
			['label' => 'Address',    'token' => '{{lead.address}}'],
			['label' => 'Postcode',   'token' => '{{lead.postcode}}'],
		];

		$consent = [
			['label' => 'Form Title', 'token' => '{{consent.form_title}}'],
			['label' => 'Version',    'token' => '{{consent.version}}'],
			['label' => 'Sent Date',  'token' => '{{consent.sent_date}}'],
			['label' => 'Signed Date','token' => '{{consent.signed_date}}'],
		];

		return $this->response->setJSON([
			'groups' => [
				['label' => 'Lead', 'items' => $lead],
				['label' => 'Consent', 'items' => $consent]
			]
		]);
	}
	
	
}
