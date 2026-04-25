<?php

namespace Modules\Users\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Users\Models\UserProfileModel;
use Modules\Leads\Services\LeadOptionsService;
use Modules\Auth\Models\UserModel;
use App\Services\S3Service;

class UserProfileController extends BaseController
{
	
	protected $user_model;
	protected $user_profile_model;
	
	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
		
		parent::initController($request, $response, $logger);
		
		$this->user_model  			= new UserModel();
		$this->user_profile_model  	= new UserProfileModel();
		
    }
	
	protected function resolveUserId(?int $userIdFromUrl = null): ?int
    {
        $loggedUser = auth()->user();

        // If admin & user_id passed → allow
        if ($userIdFromUrl && $loggedUser->inGroup('superadmin', 'admin')) {
            return $userIdFromUrl;
        }

        // Vendor can view their own agents' profiles
        if ($userIdFromUrl && $loggedUser->inGroup('vendor')) {
            $target = model(\Modules\Auth\Models\UserModel::class)->asArray()->find($userIdFromUrl);
            if ($target && (int) ($target['vendor_id'] ?? 0) === (int) $loggedUser->vendor_id) {
                // Verify the target is an agent
                $targetGroup = db_connect()->table('auth_groups_users')
                    ->where('user_id', $userIdFromUrl)
                    ->get()->getRowArray();
                if ($targetGroup && strtolower($targetGroup['group'] ?? '') === 'agent') {
                    return $userIdFromUrl;
                }
            }
            return null;
        }

		if ($userIdFromUrl && !$loggedUser->inGroup( 'superadmin', 'manager', 'admin' )) {
			return null;
		}

        // Otherwise always fallback to logged-in user
        return (int) $loggedUser->id;
    }
	
    public function index( $userId = null )
    {
		$userId = $this->resolveUserId($userId);
		
		if ($userId === null) {
			session()->setFlashdata( 'no_access_message', 'You do not have permission to access this profile.');
			return redirect()->route('no-access');
		}
		$opt = new LeadOptionsService();
		$this->data['arStates']     = $opt->states();
		$this->data['arUserInfo'] 	= $this->user_profile_model->user_information( $userId );
		$this->data['page'] 		= "user-profile";
		
        return view('\Modules\Users\Views\user_profile', $this->data);
    }
	
	public function bank_detail( $userId = null )
    {
		$userId = $this->resolveUserId($userId);
		
		$this->data['arUserInfo'] = $this->user_profile_model->user_information( $userId );
		$this->data['page'] 		= "bank-detail";
		
        return view('\Modules\Users\Views\user_profile_bank_detail', $this->data);
    }
	
	public function employment_status( $userId = null ){
		
		$userId = $this->resolveUserId($userId);
		
		if ( !auth()->user()->inGroup( 'superadmin', 'manager', 'admin' )) {
			session()->setFlashdata( 'no_access_message', 'You do not have permission to access this page.');
			return redirect()->route('no-access');
		}
		
		
		$this->data['arUserInfo'] = $this->user_profile_model->user_information( $userId );
		$this->data['page'] 		= "employment-status";
		
        return view('\Modules\Users\Views\user_profile_employment_status', $this->data);
    }
	
	public function documents( $userId = null ){
		
		$userId = $this->resolveUserId($userId);
		
		$opt = new LeadOptionsService();
		$this->data['arDocType']     = $opt->employeeDocType();
		
		$this->data['arUserInfo'] = $this->user_profile_model->user_information( $userId );
		$this->data['page'] 		= "documents";
		
        return view('\Modules\Users\Views\user_profile_documents', $this->data);
    }
	
	public function user_detail_post(){
		
		if ($resp = $this->isAjaxCall()) {
            return $resp;
        }
		
		$this->validation->setRule('first_name', 'first name', 'required');
		$this->validation->setRule('last_name', 'last name', 'required');
		$this->validation->setRule('phone_no', 'phone no', 'required');
		$this->validation->setRule('address', 'address', 'required');
		$this->validation->setRule('suburb', 'suburb', 'required');
		$this->validation->setRule('state', 'state', 'required');
		$this->validation->setRule('postcode', 'postcode', 'required');
		$this->validation->setRule('presonal_email', 'presonal email', 'required');
		$this->validation->setRule('emergency_contact_name', 'emergency contact name', 'required');
		$this->validation->setRule('emergency_contact_no', 'emergency contact no', 'required');
		$this->validation->setRule('date_of_birth', 'dob', 'required');
		$this->validation->setRule('married', 'married', 'required');
		
		$married = $this->request->getPost('married');
		if($married == "Yes"){
			$this->validation->setRule('marriage_anniversary', 'Required', 'required',[
				"required" => "Marriage anniversary is required"
			]);
		}
		
		$is_valid = $this->validation->withRequest($this->request)->run();
		if(!$is_valid){
			
			return $this->response->setJSON([
				'error'            => 'Yes',
				'errors'           => $this->validation->getErrors(),
				'message'          => 'Please provide all required fields.',
				'csrf_token_name'  => csrf_token(),
				'csrf_token_value' => csrf_hash(),
			]);	
		}
		
		$user_id 	= (int)$this->request->getPost('user_id');
		$user 		= $this->user_model->find($user_id);
		
		if (! $user) {
			return $this->response->setJSON([
				'error'            => 'Yes',
				'errors'           => [],
				'message'          => 'User not found',
				'csrf_token_name'  => csrf_token(),
				'csrf_token_value' => csrf_hash(),
			]);	
		}
		
		$this->db->transStart();
		
		$user->fill([
			'first_name' 	=> $this->request->getPost('first_name'),
			'last_name'  	=> $this->request->getPost('last_name'),
			'phone_no'   	=> $this->request->getPost('phone_no'),
			'email' 		=> $this->request->getPost('email'),
		]);
		$okUser = $this->user_model->save($user);
		
		if (! $okUser) {
			$this->db->transRollback();
			return $this->response->setJSON([
				'error'   => 'Yes',
				'errors'  => $this->user_model->errors(),
				'message' => 'User save failed',
				'csrf_token_name'  => csrf_token(),
				'csrf_token_value' => csrf_hash(),
			]);
		}
		
		$okProfile = $this->user_profile_model->save([
			'user_id' 					=> $user_id,
			'address' 					=> $this->request->getPost('address'),
			'suburb'  					=> $this->request->getPost('suburb'),
			'state'   					=> $this->request->getPost('state'),
			'postcode' 					=> $this->request->getPost('postcode'),
			'presonal_email' 			=> $this->request->getPost('presonal_email'),
			'emergency_contact_name' 	=> $this->request->getPost('emergency_contact_name'),
			'emergency_contact_no' 		=> $this->request->getPost('emergency_contact_no'),
			'date_of_birth' 			=> $this->request->getPost('date_of_birth'),
			'married' 					=> $this->request->getPost('married'),
			'marriage_anniversary' 		=> $this->request->getPost('marriage_anniversary'),
		]);
		
		
		if (! $okProfile) {
			$this->db->transRollback();
			return $this->response->setJSON([
				'error'   			=> 'Yes',
				'errors'  			=> $this->user_profile_model->errors(),
				'message' 			=> 'Profile save failed',
				'dbError' 			=> $this->user_profile_model->db->error(), // super useful
				'csrf_token_name'  	=> csrf_token(),
				'csrf_token_value' 	=> csrf_hash(),
			]);
		}
		
		$this->db->transComplete();

		return $this->response->setJSON([
			'error'  => 'No',
			'errors' => '',
			'message'=> "User profile has been updated successfully.",
			'csrf_token_name'  => csrf_token(),
			'csrf_token_value' => csrf_hash(),
		]);
		
	}
	
	public function bank_detail_post(){
		
		if ($resp = $this->isAjaxCall()) {
            return $resp;
        }
		
		$this->validation->setRule('bank_name', 'bank name', 'required');
		$this->validation->setRule('account_name', 'account name', 'required');
		$this->validation->setRule('account_no', 'account no', 'required');
		$this->validation->setRule('bsb', 'BSB', 'required');
		
		$is_valid = $this->validation->withRequest($this->request)->run();
		if(!$is_valid){
			
			return $this->response->setJSON([
				'error'            => 'Yes',
				'errors'           => $this->validation->getErrors(),
				'message'          => 'Please provide all required fields.',
				'csrf_token_name'  => csrf_token(),
				'csrf_token_value' => csrf_hash(),
			]);	
		}
		
		$user_id 	= (int)$this->request->getPost('user_id');
		$user 		= $this->user_model->find($user_id);
		
		if (! $user) {
			return $this->response->setJSON([
				'error'            => 'Yes',
				'errors'           => [],
				'message'          => 'User not found',
				'csrf_token_name'  => csrf_token(),
				'csrf_token_value' => csrf_hash(),
			]);	
		}
		
		$this->db->transStart();
		
		$okProfile = $this->user_profile_model->save([
			'user_id' 		=> $user_id,
			'bank_name' 	=> $this->request->getPost('bank_name'),
			'account_name'  => $this->request->getPost('account_name'),
			'account_no'   	=> $this->request->getPost('account_no'),
			'bsb' 			=> $this->request->getPost('bsb')
		]);
		
		
		if (! $okProfile) {
			$this->db->transRollback();
			return $this->response->setJSON([
				'error'   			=> 'Yes',
				'errors'  			=> $this->user_profile_model->errors(),
				'message' 			=> 'Bank detail save failed',
				'dbError' 			=> $this->user_profile_model->db->error(), // super useful
				'csrf_token_name'  	=> csrf_token(),
				'csrf_token_value' 	=> csrf_hash(),
			]);
		}
		
		$this->db->transComplete();

		return $this->response->setJSON([
			'error'  => 'No',
			'errors' => '',
			'message'=> "User profile has been updated successfully.",
			'csrf_token_name'  => csrf_token(),
			'csrf_token_value' => csrf_hash(),
		]);
		
	}
	
	public function getDocumentsList(){
		
		$docTypeId = (int) $this->request->getPost('doc_type');
		$userId    = auth()->user()->id;

		$files = $this->db->table('tbl_user_documents')
			->where([
				'user_id' 	=> $userId,
				'doc_type' 	=> $docTypeId
			])
			->orderBy('uploaded_on', 'DESC')
			->get()
			->getResultArray();

		return $this->response->setJSON([
			'status' => 'success',
			'files'  => $files
		]);
	}
	
	public function documents_post(){
		
		if ($resp = $this->isAjaxCall()) {
            return $resp;
        }
		
		$docTypeId 	= (int) $this->request->getPost('doc_type');
		$userId 	= (int) $this->request->getPost('user_id');
		
        if ($docTypeId <= 0) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Document type is required'
            ])->setStatusCode(422);
        }

        $files = $this->request->getFiles();
        if (!isset($files['files'])) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'No files uploaded'
            ])->setStatusCode(422);
        }
		
		$allowed = ['jpg','jpeg','png','pdf','doc','docx'];

		$upload_folder 	= 'uploads/documents/employee_document/' . $userId;
		$filePath 		= WRITEPATH.$upload_folder;
		if( ! is_dir($filePath)){
			mkdir($filePath, 0755, TRUE);
		}

        $uploaded = [];
        $errors   = [];

        foreach ($files['files'] as $file) {
			
            if (!$file->isValid()) {
                $errors[] = $file->getErrorString();
                continue;
            }

            $ext = strtolower($file->getExtension());
            if (!in_array($ext, $allowed, true)) {
                $errors[] = "File type not allowed: " . $file->getClientName();
                continue;
            }

            $file->move($filePath);
			$filename = $file->getName();
            
			$s3 = new S3Service();
				
			$s3_uploaded = $s3->upload_file_aws_s3( [
				'filename' 		=> $filename,
				'filepath' 		=> $filePath,
				'upload_folder' => $upload_folder,
				'extension' 	=> $file->getClientExtension(),
				'file'			=> $filePath.'/'.$filename
			]);
			
			if( $s3_uploaded['error'] == 'No'){
				
				$this->db->table('tbl_user_documents')->insert([
					'user_id' 	=> $userId,
					'doc_type' 	=> $docTypeId,
					'filename' 	=> $filename,
					'filesize'  => $file->getSize(),
					'filepath' 	=> $filePath,
					'fileurl' 	=> $s3_uploaded['file_url'],
				]);
				
				$uploaded[] = $filename." uploaded successfully.";
				
			}else{
				
				$errors[] = "Error while uploading ".$filename.' - '.$s3_uploaded['message'];
			}
			
			gc_collect_cycles();
			unlink($filePath.'/'.$filename);
			
        }

        if ($errors) {
            return $this->response->setJSON([
                'status' => 'error',
                'errors' => $errors,
                'files'  => $uploaded,
            ])->setStatusCode(422);
        }

        return $this->response->setJSON([
            'status' => 'success',
            'files'  => $uploaded
        ]);
		
	}
	
	public function delete_document(){
		
		$id = (int) $this->request->getPost('id');
		$userId = auth()->user()->id;

		$doc = $this->db->table('tbl_user_documents')
			->where(['id' => $id, 'user_id' => $userId])
			->get()
			->getRowArray();

		if (!$doc) {
			return $this->response->setJSON(['status' => 'error']);
		}

		$this->db->table('tbl_user_documents')->delete(['id' => $id]);

		return $this->response->setJSON(['status' => 'success']);
	}
	
	public function upload_profile_photo(){
		
		$file 	= $this->request->getFile('profile_photo');
		$userId = auth()->user()->id;
		
		if (!$file || !$file->isValid()) {
			return $this->response->setJSON([
				'status' => 'error',
				'message' => 'Invalid file',
				'csrf_token_name'  => csrf_token(),
				'csrf_token_value' => csrf_hash(),
			]);
		}

		if (!in_array($file->getMimeType(), ['image/jpeg','image/png'])) {
			return $this->response->setJSON([
				'status' => 'error',
				'message' => 'Invalid image type',
				'csrf_token_name'  => csrf_token(),
				'csrf_token_value' => csrf_hash(),
			]);
		}
		
		$upload_folder 	= 'uploads/documents/employee_document/' . $userId;
		$filePath 		= WRITEPATH.$upload_folder;
		if( ! is_dir($filePath)){
			mkdir($filePath, 0755, TRUE);
		}

		$file->move($filePath);
		$filename = $file->getName();
		
		$s3 = new S3Service();
				
		$s3_uploaded = $s3->upload_file_aws_s3( [
			'filename' 		=> $filename,
			'filepath' 		=> $filePath,
			'upload_folder' => $upload_folder,
			'extension' 	=> $file->getClientExtension(),
			'file'			=> $filePath.'/'.$filename
		]);
		
		if( $s3_uploaded['error'] == 'Yes'){
			return $this->response->setJSON([
				'error'  			=> 'Yes',
				'message' 			=> "Error while uploading ".$filename.' - '.$s3_uploaded['message'],
				'csrf_token_name'  => csrf_token(),
				'csrf_token_value' => csrf_hash(),
			]);
		}
		
		$user = $this->user_model->find($userId);
			
		$user->fill([
			'profile_pic' 	=> $s3_uploaded['file_url']
		]);
		$okUser = $this->user_model->save($user);
		
		if (! $okUser) {
			
			return $this->response->setJSON([
				'error'  			=> 'Yes',
				'message' 			=> 'Something went wrong.',
				'csrf_token_name'  => csrf_token(),
				'csrf_token_value' => csrf_hash(),
			]);
		}
		
		gc_collect_cycles();
		unlink($filePath.'/'.$filename);
		
		return $this->response->setJSON([
			'error'  			=> 'No',
			'message' 			=> 'Profile pic updated successfully.',
			'csrf_token_name'  => csrf_token(),
			'csrf_token_value' => csrf_hash(),
		]);
		
	}
	
	public function change_password( $userId = null ){
		
		$userId = $this->resolveUserId($userId);
		
		$opt = new LeadOptionsService();
		$this->data['arDocType']     = $opt->employeeDocType();
		
		$this->data['arUserInfo'] = $this->user_profile_model->user_information( $userId );
		$this->data['page'] 		= "change-password";
		
        return view('\Modules\Users\Views\change_password', $this->data);
    }
	
	public function changePasswordSave(): ResponseInterface
    {
        $rules = [
            'current_password' => 'required|min_length[8]',
            'new_password'     => 'required|min_length[8]|max_length[72]',
            'confirm_password' => 'required|matches[new_password]',
        ];

        if (!$this->validate($rules)) {
            return $this->response->setJSON([
                'status' => 'error',
                'errors' => $this->validator->getErrors(),
				'message'=> "Please provide all required fileds."
				
            ])->setStatusCode(422);
        }

        $current = (string) $this->request->getPost('current_password');
        $new     = (string) $this->request->getPost('new_password');

        $user = auth()->user(); // Shield user entity
        if (!$user) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Unauthorized'
            ])->setStatusCode(401);
        }

        // 1) Verify current password
        // Shield uses passwords service to verify hash
        $passwords = service('passwords');
        $hashed    = $user->getPasswordHash(); // works with Shield entities

        if (!$passwords->verify($current, $hashed)) {
            return $this->response->setJSON([
                'status' => 'error',
                'errors' => ['current_password' => 'Current password is incorrect.'],
				'message'=> "Current password is incorrect."
            ])->setStatusCode(422);
        }

        // 2) Prevent setting same password (optional but recommended)
        if ($passwords->verify($new, $hashed)) {
            return $this->response->setJSON([
                'status' => 'error',
                'errors' => ['new_password' => 'New password must be different from current password.'],
				'message'=> "New password must be different from current password."
            ])->setStatusCode(422);
        }

        // 3) Update password
        $userProvider = auth()->getProvider(); // UserModel
        $user->setPassword($new);              // Shield will hash

        $userProvider->save($user);

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Password updated successfully.'
        ]);
    }

    // ---------------------------------------------------------------
    //  API Tokens
    // ---------------------------------------------------------------

    /**
     * GET /user-profile/api-tokens — Token management page.
     */
    public function apiTokens()
    {
        $user = auth()->user();

        $tokens = $this->db->table('auth_identities')
            ->select('id, name, last_used_at, created_at')
            ->where('user_id', $user->id)
            ->where('type', 'access_token')
            ->orderBy('created_at', 'DESC')
            ->get()->getResultArray();

        $this->data['arUserInfo'] = $this->user_profile_model->user_information((int)$user->id);
        $this->data['page']      = 'api-tokens';
        $this->data['tokens']    = $tokens;

        return view('\Modules\Users\Views\api_tokens', $this->data);
    }

    /**
     * POST /user-profile/api-tokens/generate — Generate a new token.
     */
    public function generateToken()
    {
        if ($resp = $this->isAjaxCall()) {
            return $resp;
        }

        $name = trim($this->request->getPost('token_name') ?? '');
        if ($name === '') {
            return $this->jsonResponse(['status' => 'error', 'message' => 'Token name is required.'], 400);
        }

        $user  = auth()->user();
        $token = $user->generateAccessToken($name);

        return $this->jsonResponse([
            'status' => 'success',
            'data'   => [
                'id'         => $token->id,
                'raw_token'  => $token->raw_token,
                'created_at' => date('d-M-Y'),
            ],
        ]);
    }

    /**
     * POST /user-profile/api-tokens/revoke — Revoke (delete) a token.
     */
    public function revokeToken()
    {
        if ($resp = $this->isAjaxCall()) {
            return $resp;
        }

        $tokenId = (int)$this->request->getPost('token_id');
        $user    = auth()->user();

        // Ensure the token belongs to the logged-in user
        $identity = $this->db->table('auth_identities')
            ->where(['id' => $tokenId, 'user_id' => $user->id, 'type' => 'access_token'])
            ->get()->getRowArray();

        if (empty($identity)) {
            return $this->jsonResponse(['status' => 'error', 'message' => 'Token not found.'], 404);
        }

        $this->db->table('auth_identities')->where('id', $tokenId)->delete();

        return $this->jsonResponse(['status' => 'success', 'message' => 'Token revoked.']);
    }

}
