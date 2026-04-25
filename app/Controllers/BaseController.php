<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Master\Models\AppSettingModel;
use App\Libraries\PHPtoJS;
use App\Libraries\Crud;

/**
 * Class BaseController
 *
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 * Extend this class in any new controllers:
 *     class Home extends BaseController
 *
 * For security be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    /**
     * Instance of the main Request object.
     *
     * @var CLIRequest|IncomingRequest
     */
    protected $request;

    /**
     * An array of helpers to be loaded automatically upon
     * class instantiation. These helpers will be available
     * to all other controllers that extend BaseController.
     *
     * @var list<string>
     */
    protected $helpers = [
		'url',
        'form',
        'text',
        'number',
        'session',
        'cookie',
		'global_helper',
		'security_helper'
	];
	
	/** @var \CodeIgniter\Session\Session */
    protected $session;

    /** @var \CodeIgniter\Shield\Authentication\Authentication */
    protected $auth;

    /** @var \CodeIgniter\Shield\Entities\User|null */
    protected $currentUser;
	
	protected $validation;
	protected $phptojs;
	protected $crud;
	
	/**
     * Common data passed to views.
     *
     * @var array<string,mixed>
     */
    protected array $data = [];
    protected $db;
    protected $appConfig;
    protected $userGroup;

    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */
    // protected $session;
	
    /**
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Do Not Edit This Line
        parent::initController($request, $response, $logger);

        // Preload any models, libraries, etc, here.

        // E.g.: $this->session = service('session');
		
		$this->db = db_connect();

		// Cache AppSetting in session to avoid DB query on every request
		$this->session = service('session');
		$appConfig = $this->session->get('appConfig');
		if ($appConfig === null) {
			$AppSettingModel = new AppSettingModel();
			$appConfig = $AppSettingModel->find(1);
			$this->session->set('appConfig', $appConfig);
		}
		$this->data['appConfig'] = $appConfig;

		if( auth()->loggedIn()) {

			// Shield auth service (helper "auth()" is provided by Shield)
			$this->auth        	= auth();
			$this->currentUser 	= $this->auth?->user();

			// Cache user group in session — refresh when admin changes group/permissions
			$dbCacheVersion = (int) ($this->currentUser->cache_version ?? 1);
			$sessionCacheVersion = (int) $this->session->get('user_cache_version');

			$userGroup = $this->session->get('userGroup');
			if ($userGroup === null || $sessionCacheVersion !== $dbCacheVersion) {
				$userGroup = $this->auth?->user()->getGroups()[0] ?? '';
				$this->session->set('userGroup', $userGroup);
				$this->session->set('user_cache_version', $dbCacheVersion);
				// Also refresh profile completion on next load
				$this->session->remove('profileCompletion');
				$this->session->remove('profileCompletionExpiry');
			}
			$this->userGroup = $userGroup;

			$this->validation = \Config\Services::validation();

			// Common data for all views
			$this->data['currentUser'] = $this->currentUser;
			$this->data['isLoggedIn']  = $this->auth->loggedIn();

			// Cache profile completion in session (refresh every 1 hour)
			$cachedCompletion = $this->session->get('profileCompletion');
			$completionExpiry = $this->session->get('profileCompletionExpiry');

			if ($cachedCompletion === null || $completionExpiry === null || time() > $completionExpiry) {
				$svc = new \App\Services\ProfileCompletionService(
					$this->db,
					config('ProfileCompletion')
				);
				$completion = $svc->getUserCompletion($this->currentUser->id);
				$cachedCompletion = "";
				if (!empty($completion) && ($completion['percent'] ?? 0) < 100) {
					$cachedCompletion = $completion;
				}
				$this->session->set('profileCompletion', $cachedCompletion);
				$this->session->set('profileCompletionExpiry', time() + 3600);
			}
			$this->data['profileCompletion'] = $cachedCompletion;

			$this->data['agent'] 	= $this->request->getUserAgent();
			$this->phptojs 			= new PHPtoJS();
			$this->crud 			= new Crud();
		}
    }
	
	/**
     * Standard context helper used across controller.
     */
    protected function ctx(): array
    {
        $user      = auth()->user();
        $groupName = $this->userGroup ?? ($this->session->get('userGroup') ?? $user->getGroups()[0] ?? '');

        return [
            'user_id'    	=> (int) $user->id,
            'group_name' 	=> (string) $groupName,
			'user_group_id'	=> user_group_id($groupName),
            'vendor_id'  => (int) ($user->vendor_id ?? 0) ?: null,
        ];
    }
	
	public function isAjaxCall(): ?ResponseInterface
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setStatusCode(400)->setJSON([
                'error'  			=> 'Yes',
				'errors'  			=> [],
                'message' 			=> 'Invalid request type',
				'csrf_token_name'  	=> csrf_token(),
				'csrf_token_value' 	=> csrf_hash(),
            ]);
        }

        return null;
    }
	
	protected function jsonResponse(array $payload = [], int $status = 200)
	{
		// Always attach CSRF token pair
		$payload['csrf_token_name']  = csrf_token();
		$payload['csrf_token_value'] = csrf_hash();

		return $this->response
			->setStatusCode($status)
			->setJSON($payload);
	}
	
}
