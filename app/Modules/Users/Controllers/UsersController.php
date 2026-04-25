<?php

namespace Modules\Users\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Auth\Models\UserModel;
use App\Entities\User;
use Modules\Vendors\Models\VendorsModel;
use Modules\Auth\Models\UserGroupModel;
use CodeIgniter\Shield\Models\UserIdentityModel;

class UsersController extends BaseController
{
    protected $user_model;
    protected $user_group;
    protected $vendor_model;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->user_model    = new UserModel();
        $this->user_group    = new UserGroupModel();
        $this->vendor_model  = new VendorsModel();
    }

    /* ============================================================
       Helpers
    ============================================================ */

    private function actorRole(): string
    {
        $groups = auth()->user()->getGroups();
        return strtolower($groups[0] ?? '');
    }

    private function canManageRole(string $targetRole): bool
    {
        $actorRole = $this->actorRole();

        $matrix = [
            'superadmin' => ['*'],
            'manager'    => ['*'],
            'admin'      => [
                'salesrep', 'outdoor', 'installer', 'account',
                'contractor', 'post_installer'
            ],
            'vendor'     => ['agent'],
        ];

        $allowed = $matrix[$actorRole] ?? [];
        if (in_array('*', $allowed, true)) return true;

        return in_array(strtolower($targetRole), $allowed, true);
    }

    private function vendorScopeAllowed(array $targetRow): bool
    {
        if (!auth()->user()->inGroup('vendor')) return true;
        return (int) ($targetRow['vendor_id'] ?? 0) === (int) auth()->user()->vendor_id;
    }

    private function targetPrimaryGroup(int $userId): string
    {
        $row = db_connect()->table('auth_groups_users agu')
            ->select('ag.name')
            ->join('groups ag', 'ag.name = agu.group')
            ->where('agu.user_id', $userId)
            ->get()->getRowArray();

        return strtolower((string) ($row['name'] ?? ''));
    }

    /* ============================================================
       AJAX uniqueness check
    ============================================================ */
    public function checkUnique()
    {
        $field = $this->request->getPost('field');
        $value = trim((string) $this->request->getPost('value'));
        $id    = (int) ($this->request->getPost('id') ?? 0);

        if ($value === '') return $this->response->setJSON(['ok' => true]);

        // username in users
        if ($field === 'username') {
            $q = model(UserModel::class)->where('username', $value);
            if ($id > 0) $q->where('id !=', $id);
            $taken = $q->countAllResults() > 0;
            return $this->response->setJSON([
                'ok'      => !$taken,
                'message' => $taken ? 'Username "' . esc($value) . '" is already taken.' : '',
            ]);
        }

        // alias_name in users
        if ($field === 'alias_name') {
            $q = model(UserModel::class)->where('alias_name', $value);
            if ($id > 0) $q->where('id !=', $id);
            $taken = $q->countAllResults() > 0;
            return $this->response->setJSON([
                'ok'      => !$taken,
                'message' => $taken ? 'Alias name "' . esc($value) . '" is already taken.' : '',
            ]);
        }

        // email in auth_identities.secret
        if ($field === 'email') {
            $email = strtolower($value);
            $q = model(UserIdentityModel::class)
                ->where('type', 'email_password')
                ->where('secret', $email);
            if ($id > 0) $q->where('user_id !=', $id);
            $taken = $q->countAllResults() > 0;
            return $this->response->setJSON([
                'ok'      => !$taken,
                'message' => $taken ? 'Email "' . esc($value) . '" is already registered.' : '',
            ]);
        }

        // phone_no in users
        if ($field === 'phone_no') {
            $q = model(UserModel::class)->where('phone_no', $value);
            if ($id > 0) $q->where('id !=', $id);
            $taken = $q->countAllResults() > 0;
            return $this->response->setJSON([
                'ok'      => !$taken,
                'message' => $taken ? 'Phone number is already registered to another user.' : '',
            ]);
        }

        return $this->response->setJSON(['ok' => true]);
    }

    /* ============================================================
       List users (page)
    ============================================================ */
    public function index()
    {
        // Vendors can always access to manage their own agents
        if (!auth()->user()->inGroup('vendor') && !auth()->user()->can('master.users.view')) {
            return redirect()->route('no-access');
        }

        $vendors = [];
        if ($this->vendor_model) {
            $vendors = array_key_id($this->vendor_model->findAll());
        }

        // Filter groups to only those the current user can manage
        $allGroups    = $this->user_group->where('id <>', 1)->orderBy('level', 'ASC')->findAll();
        $actorRole    = $this->actorRole();
        $allowedRoles = $this->getAllowedRoles();

        $filteredGroups = array_filter($allGroups, function($g) use ($allowedRoles) {
            return in_array('*', $allowedRoles, true) || in_array(strtolower($g['name']), $allowedRoles, true);
        });

        $this->data['title']     = 'Users';
        $this->data['vendors']   = $vendors;
        $this->data['arGroups']  = array_values($filteredGroups);
        $this->data['actorRole'] = $actorRole;

        return view('\Modules\Users\Views\index', $this->data);
    }

    private function getAllowedRoles(): array
    {
        $matrix = [
            'superadmin' => ['*'],
            'manager'    => ['*'],
            'admin'      => ['salesrep', 'outdoor', 'installer', 'account', 'contractor', 'post_installer'],
            'vendor'     => ['agent'],
        ];
        return $matrix[$this->actorRole()] ?? [];
    }

    /* ============================================================
       AJAX datatable for users list
    ============================================================ */
    public function datatable()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $b = $this->db->table('users u');
        $b->select("
            u.id,
            u.first_name,
            u.last_name,
            u.alias_name,
            u.phone_no,
            u.username,
            u.vendor_id,
            u.active,
            u.created_at,
            u.last_active,
            v.name AS vendor_name,
            agu.group AS group_name
        ", false);
        $b->join('vendor v', 'v.id = u.vendor_id', 'left');
        $b->join('auth_groups_users agu', 'agu.user_id = u.id', 'left');

        // Role scope: only show users of roles the current user can manage
        $allowed = $this->getAllowedRoles();
        if (auth()->user()->inGroup('vendor')) {
            $b->where('u.vendor_id', (int) auth()->user()->vendor_id);
            $b->where('agu.group', 'agent');
        } elseif (!in_array('*', $allowed, true)) {
            $b->whereIn('agu.group', $allowed);
        }

        // Filters from request
        $f = $this->request->getPost();

        if (!empty($f['search'])) {
            $q = trim($f['search']);
            $escaped = $this->db->escapeLikeString($q);
            $b->groupStart()
                ->like('u.first_name', $q)
                ->orLike('u.last_name', $q)
                ->orLike('u.alias_name', $q)
                ->orLike('u.phone_no', $q)
                ->orLike('u.username', $q)
                ->orWhere("CONCAT_WS(' ', u.first_name, u.last_name) LIKE '%{$escaped}%'", null, false)
            ->groupEnd();
        }

        if (!empty($f['vendor_id'])) {
            $b->where('u.vendor_id', (int) $f['vendor_id']);
        }
        if (!empty($f['group'])) {
            $b->where('agu.group', $f['group']);
        }
        if (!empty($f['status']) || $f['status'] === '0') {
            $b->where('u.active', (int) $f['status']);
        }

        $b->orderBy('u.alias_name', 'ASC');

        $rows = $b->get()->getResultArray();

        return $this->jsonResponse([
            'error' => 'No',
            'rows'  => $rows,
            'total' => count($rows),
        ]);
    }

    /* ============================================================
       Create form
    ============================================================ */
    public function create()
    {
        if (!auth()->user()->inGroup('vendor') && !auth()->user()->can('master.users.view')) {
            return redirect()->route('no-access');
        }

        $vendors = $this->vendor_model ? $this->vendor_model->findAll() : [];

        $this->data['action']          = base_url('users/store');
        $this->data['title']           = 'Create User';
        $this->data['user']            = [];
        $this->data['groups']          = $this->user_group->where('id <>', 1)->orderBy('level', 'ASC')->findAll();
        $this->data['vendors']         = $vendors;
        $this->data['moduleAccess']    = [];
        $this->data['availableModules'] = \App\Services\AppSwitcherService::allApps();

        return view('\Modules\Users\Views\user_form', $this->data);
    }

    /* ============================================================
       Store new user
    ============================================================ */
    public function store()
    {
        if ($resp = $this->isAjaxCall()) {
            return $resp;
        }

        if (!auth()->user()->inGroup('superadmin', 'manager', 'vendor')) {
            return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => "",
				'message' => 'Access denied',
			]);
        }

        $postedGroup = strtolower((string) $this->request->getPost('group'));

        if (!$this->canManageRole($postedGroup)) {
            return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => "",
				'message' => 'You cannot create this role',
			]);
        }

        $vendorId = (int) $this->request->getPost('vendor_id');
        if (auth()->user()->inGroup('vendor')) {
            $postedGroup = 'agent';
            $vendorId    = (int) auth()->user()->vendor_id;
        }

        $rules = [
            'first_name' => 'required|max_length[100]',
            'last_name'  => 'required|max_length[100]',
            'alias_name' => 'required|max_length[100]|is_unique[users.alias_name]',
            'phone_no'   => 'required|max_length[20]',
            'group'      => 'required',
            'email'      => 'required|valid_email|max_length[255]|is_unique[auth_identities.secret]',
            'username'   => 'required|min_length[3]|max_length[50]|is_unique[users.username]|regex_match[/\A[a-zA-Z0-9\.]+\z/]',
            'password'   => 'required|min_length[8]|max_length[72]',
        ];

        $messages = [
            'first_name' => [
                'required'   => 'First Name is required.',
                'max_length' => 'First Name cannot exceed 100 characters.',
            ],
            'last_name' => [
                'required'   => 'Last Name is required.',
                'max_length' => 'Last Name cannot exceed 100 characters.',
            ],
            'alias_name' => [
                'required'   => 'Alias Name is required.',
                'max_length' => 'Alias Name cannot exceed 100 characters.',
                'is_unique'  => 'This Alias Name is already taken. Please choose a different one.',
            ],
            'phone_no' => [
                'required'   => 'Phone number is required.',
                'max_length' => 'Phone number cannot exceed 20 characters.',
            ],
            'group' => [
                'required' => 'Please select a Role.',
            ],
            'email' => [
                'required'    => 'Email is required.',
                'valid_email' => 'Please enter a valid email address.',
                'max_length'  => 'Email cannot exceed 255 characters.',
                'is_unique'   => 'This email is already registered. Please use a different email.',
            ],
            'username' => [
                'required'    => 'Username is required.',
                'min_length'  => 'Username must be at least 3 characters.',
                'max_length'  => 'Username cannot exceed 50 characters.',
                'is_unique'   => 'This username is already taken. Please choose a different one.',
                'regex_match' => 'Username can only contain letters, numbers, and dots.',
            ],
            'password' => [
                'required'   => 'Password is required.',
                'min_length' => 'Password must be at least 8 characters.',
                'max_length' => 'Password must not exceed 72 characters.',
            ],
        ];

        if (!auth()->user()->inGroup('vendor')) {
            $rules['vendor_id'] = 'required|integer';
            $messages['vendor_id'] = [
                'required' => 'Please select a Vendor.',
                'integer'  => 'Vendor selection is invalid.',
            ];
        }

        if (!$this->validate($rules, $messages)) {
            return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => $this->validation->getErrors(),
				'message' => 'Please fix the errors below and try again.',
			]);
        }

        $data = [
            'first_name' => trim($this->request->getPost('first_name')),
            'last_name'  => trim($this->request->getPost('last_name')),
            'alias_name' => trim($this->request->getPost('alias_name')),
            'phone_no'   => trim($this->request->getPost('phone_no')),
            'vendor_id'  => $vendorId,
            'email'      => strtolower(trim($this->request->getPost('email'))),
            'username'   => trim($this->request->getPost('username')),
            'password'   => $this->request->getPost('password'),
            'active'     => 1,
        ];

        $user = new User($data);

        $this->db->transStart();

        $this->user_model->save($user);

        $userId = (int) $this->user_model->getInsertID();
        $user   = $this->user_model->find($userId);

        $user->addGroup($postedGroup);

        // Module access — grant heatpump.access if checked
        $modules = (array) ($this->request->getPost('modules') ?? []);
        if (in_array('heatpump', $modules, true)) {
            $user->addPermission('heatpump.access');
        }

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => [],
				'message' => 'Something went wrong while creating the user.',
			]);
        }

        return $this->jsonResponse([
			'error'   => 'No',
			'errors'  => [],
			'message' => 'User created successfully.',
		]);
    }

    /* ============================================================
       Get user data (JSON for offcanvas)
    ============================================================ */
    public function getUser(int $id)
    {
        if (!auth()->user()->inGroup('vendor') && !auth()->user()->can('master.users.view')) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Yes', 'message' => 'Access denied']);
        }

        $user = $this->user_model->asArray()->find($id);
        if (!$user) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Yes', 'message' => 'User not found']);
        }

        if (auth()->user()->inGroup('vendor')) {
            $targetRole = $this->targetPrimaryGroup($id);
            if ($targetRole !== 'agent' || !$this->vendorScopeAllowed($user)) {
                return $this->response->setStatusCode(403)->setJSON(['error' => 'Yes', 'message' => 'Access denied']);
            }
        }

        // Get email from auth_identities
        $identity = model(\CodeIgniter\Shield\Models\UserIdentityModel::class)
            ->where('type', 'email_password')
            ->where('user_id', $id)
            ->first();

        $userEntity = $this->user_model->find($id);
        $groups = $userEntity->getGroups();

        // Module access
        $modules = [];
        if ($userEntity->can('heatpump.access')) {
            $modules[] = 'heatpump';
        }

        return $this->response->setJSON([
            'error' => 'No',
            'user'  => [
                'id'         => (int) $user['id'],
                'first_name' => $user['first_name'] ?? '',
                'last_name'  => $user['last_name'] ?? '',
                'alias_name' => $user['alias_name'] ?? '',
                'username'   => $user['username'] ?? '',
                'phone_no'   => $user['phone_no'] ?? '',
                'vendor_id'  => (int) ($user['vendor_id'] ?? 0),
                'email'      => $identity ? $identity->secret : '',
                'group'      => $groups[0] ?? '',
                'active'     => (int) ($user['active'] ?? 0),
                'modules'    => $modules,
            ],
        ]);
    }

    /* ============================================================
       Edit form
    ============================================================ */
    public function edit(int $id)
    {
        if (!auth()->user()->inGroup('vendor') && !auth()->user()->can('master.users.view')) {
            return redirect()->route('no-access');
        }

        $user = $this->user_model->asArray()->find($id);
        if (!$user) {
            return redirect()->to('users')->with('error', 'User not found');
        }

        if (auth()->user()->inGroup('vendor')) {
            $targetRole = $this->targetPrimaryGroup($id);
            if ($targetRole !== 'agent' || !$this->vendorScopeAllowed($user)) {
                return redirect()->route('no-access');
            }
        }

        $userEntity = $this->user_model->find($id);

        $vendors = $this->vendor_model ? $this->vendor_model->findAll() : [];

        // Get user's direct permissions for module access checkboxes
        $userPerms   = method_exists($userEntity, 'getPermissions') ? (array) $userEntity->getPermissions() : [];
        $moduleAccess = [];
        if (in_array('heatpump.access', $userPerms, true) || $userEntity->can('heatpump.access')) {
            $moduleAccess[] = 'heatpump';
        }

        $this->data['action']          = base_url('users/update/' . $id);
        $this->data['title']           = 'Edit User';
        $this->data['user']            = $userEntity;
        $this->data['groups']          = $this->user_group->where('id <>', 1)->orderBy('level', 'ASC')->findAll();
        $this->data['userGroups']      = $userEntity->getGroups();
        $this->data['vendors']         = $vendors;
        $this->data['moduleAccess']    = $moduleAccess;
        $this->data['availableModules'] = \App\Services\AppSwitcherService::allApps();

        return view('\Modules\Users\Views\user_form', $this->data);
    }

    /* ============================================================
       Update user
    ============================================================ */
    public function update(int $id)
    {
        if ($resp = $this->isAjaxCall()) {
            return $resp;
        }

        if (!auth()->user()->inGroup('superadmin', 'manager', 'vendor')) {
            return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => [],
				'message' => 'Access denied',
			]);
        }

        $user = $this->user_model->find($id);
        if (!$user) {
            return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => [],
				'message' => 'User not found',
			]);
        }

        $targetRow  = $this->user_model->asArray()->find($id);
        $targetRole = $this->targetPrimaryGroup($id);

        if (auth()->user()->inGroup('vendor')) {
            if ($targetRole !== 'agent' || !$this->vendorScopeAllowed($targetRow)) {
                return $this->jsonResponse([
					'error'   => 'Yes',
					'errors'  => [],
					'message' => 'You can manage only your agents',
				]);
            }
        } else {
            $postedGroup = strtolower((string) $this->request->getPost('group'));
            if (!$this->canManageRole($postedGroup)) {
                return $this->jsonResponse([
					'error'   => 'Yes',
					'errors'  => [],
					'message' => 'You cannot assign this role.',
				]);
            }
        }

        $rules = [
            'first_name' => 'required|max_length[100]',
            'last_name'  => 'required|max_length[100]',
            'alias_name' => 'required|max_length[100]|is_unique[users.alias_name,id,' . $id . ']',
            'phone_no'   => 'required|max_length[20]',
            'username'   => 'required|min_length[3]|max_length[50]|is_unique[users.username,id,' . $id . ']|regex_match[/\A[a-zA-Z0-9\.]+\z/]',
            'group'      => 'required',
        ];

        $messages = [
            'first_name' => [
                'required'   => 'First Name is required.',
                'max_length' => 'First Name cannot exceed 100 characters.',
            ],
            'last_name' => [
                'required'   => 'Last Name is required.',
                'max_length' => 'Last Name cannot exceed 100 characters.',
            ],
            'alias_name' => [
                'required'   => 'Alias Name is required.',
                'max_length' => 'Alias Name cannot exceed 100 characters.',
                'is_unique'  => 'This Alias Name is already taken by another user.',
            ],
            'phone_no' => [
                'required'   => 'Phone number is required.',
                'max_length' => 'Phone number cannot exceed 20 characters.',
            ],
            'group' => [
                'required' => 'Please select a Role.',
            ],
            'username' => [
                'required'    => 'Username is required.',
                'min_length'  => 'Username must be at least 3 characters.',
                'max_length'  => 'Username cannot exceed 50 characters.',
                'is_unique'   => 'This username is already taken by another user.',
                'regex_match' => 'Username can only contain letters, numbers, and dots.',
            ],
            'email' => [
                'required'    => 'Email is required.',
                'valid_email' => 'Please enter a valid email address.',
                'max_length'  => 'Email cannot exceed 255 characters.',
                'is_unique'   => 'This email is already registered to another user.',
            ],
            'password' => [
                'min_length' => 'Password must be at least 8 characters.',
                'max_length' => 'Password must not exceed 72 characters.',
            ],
        ];

        // Email: validate only if changed
        $oldEmail = strtolower(trim((string) $this->request->getPost('old_email')));
        $newEmail = strtolower(trim((string) $this->request->getPost('email')));
        if ($newEmail !== $oldEmail) {
            $rules['email'] = 'required|valid_email|max_length[255]|is_unique[auth_identities.secret,user_id,' . $id . ']';
        }

        if (!auth()->user()->inGroup('vendor')) {
            $rules['vendor_id'] = 'required|integer';
            $messages['vendor_id'] = [
                'required' => 'Please select a Vendor.',
                'integer'  => 'Vendor selection is invalid.',
            ];
        }

        if ($this->request->getPost('password')) {
            $rules['password'] = 'min_length[8]|max_length[72]';
        }

        if (!$this->validate($rules, $messages)) {
            return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => $this->validation->getErrors(),
				'message' => 'Please fix the errors below and try again.',
			]);
        }

        $vendorId    = (int) $this->request->getPost('vendor_id');
        $postedGroup = strtolower((string) $this->request->getPost('group'));

        if (auth()->user()->inGroup('vendor')) {
            $vendorId    = (int) auth()->user()->vendor_id;
            $postedGroup = 'agent';
        }

        $updateData = [
            'id'         => $id,
            'first_name' => trim($this->request->getPost('first_name')),
            'last_name'  => trim($this->request->getPost('last_name')),
            'alias_name' => trim($this->request->getPost('alias_name')),
            'email'      => $newEmail,
            'username'   => trim($this->request->getPost('username')),
            'phone_no'   => trim($this->request->getPost('phone_no')),
            'vendor_id'  => $vendorId,
        ];

        if ($password = $this->request->getPost('password')) {
            $updateData['password'] = $password;
        }

        $this->db->transStart();

        $user->fill($updateData);
        $this->user_model->save($user);

        if (!auth()->user()->inGroup('vendor')) {
            $current        = $user->getGroups();
            $currentPrimary = strtolower($current[0] ?? '');

            if ($postedGroup !== $currentPrimary) {
                if ($currentPrimary) $user->removeGroup($currentPrimary);
                $user->addGroup($postedGroup);
            }
        }

        // Module access — sync heatpump.access permission
        $modules     = (array) ($this->request->getPost('modules') ?? []);
        $wantsHp     = in_array('heatpump', $modules, true);
        $currentPerms = method_exists($user, 'getPermissions') ? (array) $user->getPermissions() : [];
        $hasHp       = in_array('heatpump.access', $currentPerms, true);

        if ($wantsHp && !$hasHp) {
            $user->addPermission('heatpump.access');
        } elseif (!$wantsHp && $hasHp) {
            $user->removePermission('heatpump.access');
        }

        // Bump cache version so the user's session refreshes cached group/permissions
        \Modules\Auth\Models\UserModel::bumpCacheVersion((int) $user->id);

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => [],
				'message' => 'Something went wrong while updating the user.',
			]);
        }

        return $this->jsonResponse([
				'error'   => 'No',
				'errors'  => [],
				'message' => 'User updated successfully.',
			]);
    }

    /* ============================================================
       Toggle status
    ============================================================ */
    public function toggleStatus()
    {
        if ($resp = $this->isAjaxCall()) {
            return $resp;
        }

        if (!auth()->user()->inGroup('superadmin', 'manager', 'vendor')) {
            return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => [],
				'message' => 'Access denied',
			]);
        }

        $id = (int) $this->request->getPost('id');

        $targetRow = $this->user_model->asArray()->find($id);
        if (!$targetRow) {
			return $this->jsonResponse([
				'error'   => 'Yes',
				'errors'  => [],
				'message' => 'User not found',
			]);
        }

        if (auth()->user()->inGroup('vendor')) {
            $targetRole = $this->targetPrimaryGroup($id);
            if ($targetRole !== 'agent' || !$this->vendorScopeAllowed($targetRow)) {
                return $this->jsonResponse('Yes', 'You can manage only your agents.');
            }
        }

        $user = $this->user_model->find($id);
        $user->active = !$user->active;
        $this->user_model->save($user);

        $label = $user->active ? 'activated' : 'deactivated';
		return $this->jsonResponse([
			'error'   => 'No',
			'errors'  => [],
			'message' => 'User ' . $label . ' successfully.',
		]);
    }

    /* ============================================================
       Reset password (admin action)
    ============================================================ */
    public function resetPassword(int $id)
    {
        if ($resp = $this->isAjaxCall()) return $resp;

        if (!auth()->user()->inGroup('superadmin', 'manager', 'vendor')) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Access denied']);
        }

        $user = $this->user_model->find($id);
        if (!$user) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'User not found']);
        }

        $targetRow = $this->user_model->asArray()->find($id);
        if (auth()->user()->inGroup('vendor')) {
            $targetRole = $this->targetPrimaryGroup($id);
            if ($targetRole !== 'agent' || !$this->vendorScopeAllowed($targetRow)) {
                return $this->jsonResponse(['error' => 'Yes', 'message' => 'Access denied']);
            }
        }

        // Generate temp password
        $tempPassword = bin2hex(random_bytes(4)); // 8-char hex

        $user->setPassword($tempPassword);
        $this->user_model->save($user);

        // Get email
        $identity = model(UserIdentityModel::class)
            ->where('type', 'email_password')
            ->where('user_id', $id)
            ->first();
        $email = $identity ? $identity->secret : null;

        // Send email via AWS SES
        if ($email) {
            try {
                $appName = $this->data['appConfig']->company_name ?? 'LMS';
                $loginUrl = site_url('auth/login');

                $body = <<<HTML
                <div style="font-family:Arial,sans-serif;max-width:520px;margin:0 auto;padding:24px;">
                    <h2 style="color:#1e293b;margin-bottom:8px;">Password Reset</h2>
                    <p style="color:#475569;font-size:14px;line-height:1.6;">
                        Hi <strong>{$user->first_name}</strong>,<br>
                        Your password has been reset by an administrator. Please use the credentials below to log in and change your password immediately.
                    </p>
                    <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:16px;margin:16px 0;">
                        <p style="margin:0 0 6px;color:#475569;font-size:13px;"><strong>Username:</strong> {$user->username}</p>
                        <p style="margin:0;color:#475569;font-size:13px;"><strong>Temporary Password:</strong> <code style="background:#e2e8f0;padding:2px 8px;border-radius:4px;">{$tempPassword}</code></p>
                    </div>
                    <p style="text-align:center;margin:20px 0;">
                        <a href="{$loginUrl}" style="display:inline-block;padding:10px 28px;background:#4f46e5;color:#fff;text-decoration:none;border-radius:6px;font-weight:600;font-size:14px;">Log In Now</a>
                    </p>
                    <p style="color:#94a3b8;font-size:12px;">Please change your password after logging in.</p>
                    <hr style="border:none;border-top:1px solid #e2e8f0;margin:20px 0;">
                    <p style="color:#cbd5e1;font-size:11px;">{$appName}</p>
                </div>
                HTML;

                $mailer = new \App\Services\PhpMailerService();
                $mailer->send([
                    'to'      => [['email' => $email]],
                    'subject' => 'Your Password Has Been Reset',
                    'body'    => $body,
                    'isHTML'  => true,
                ]);
            } catch (\Throwable $e) {
                log_message('error', 'Password reset email failed: ' . $e->getMessage());
            }
        }

        return $this->jsonResponse([
            'error'   => 'No',
            'message' => 'Password reset successfully.' . ($email ? ' Email sent to ' . $email : ' (No email on file)'),
        ]);
    }

    /* ============================================================
       Send welcome / credentials email
    ============================================================ */
    public function sendWelcomeEmail(int $id)
    {
        if ($resp = $this->isAjaxCall()) return $resp;

        if (!auth()->user()->inGroup('superadmin', 'manager', 'vendor')) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Access denied']);
        }

        $user = $this->user_model->find($id);
        if (!$user) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'User not found']);
        }

        $identity = model(UserIdentityModel::class)
            ->where('type', 'email_password')
            ->where('user_id', $id)
            ->first();
        $email = $identity ? $identity->secret : null;

        if (!$email) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'No email address found for this user']);
        }

        try {
            $appName  = $this->data['appConfig']->company_name ?? 'LMS';
            $loginUrl = site_url('auth/login');
            $groups   = $user->getGroups();
            $role     = !empty($groups) ? ucfirst($groups[0]) : 'User';

            $body = <<<HTML
            <div style="font-family:Arial,sans-serif;max-width:520px;margin:0 auto;padding:24px;">
                <h2 style="color:#1e293b;margin-bottom:8px;">Welcome to {$appName}!</h2>
                <p style="color:#475569;font-size:14px;line-height:1.6;">
                    Hi <strong>{$user->first_name}</strong>,<br>
                    Your account has been created. Here are your login details:
                </p>
                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:16px;margin:16px 0;">
                    <p style="margin:0 0 6px;color:#475569;font-size:13px;"><strong>Role:</strong> {$role}</p>
                    <p style="margin:0 0 6px;color:#475569;font-size:13px;"><strong>Username:</strong> {$user->username}</p>
                    <p style="margin:0;color:#475569;font-size:13px;"><strong>Email:</strong> {$email}</p>
                </div>
                <p style="color:#475569;font-size:13px;">Please use the forgot password option to set your password if you haven't received one.</p>
                <p style="text-align:center;margin:20px 0;">
                    <a href="{$loginUrl}" style="display:inline-block;padding:10px 28px;background:#4f46e5;color:#fff;text-decoration:none;border-radius:6px;font-weight:600;font-size:14px;">Log In</a>
                </p>
                <hr style="border:none;border-top:1px solid #e2e8f0;margin:20px 0;">
                <p style="color:#cbd5e1;font-size:11px;">{$appName}</p>
            </div>
            HTML;

            $mailer = new \App\Services\PhpMailerService();
            $mailer->send([
                'to'      => [['email' => $email]],
                'subject' => "Welcome to {$appName} - Your Account Details",
                'body'    => $body,
                'isHTML'  => true,
            ]);

            return $this->jsonResponse([
                'error'   => 'No',
                'message' => 'Welcome email sent to ' . $email,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Welcome email failed: ' . $e->getMessage());
            return $this->jsonResponse([
                'error'   => 'Yes',
                'message' => 'Failed to send email: ' . $e->getMessage(),
            ]);
        }
    }
}
