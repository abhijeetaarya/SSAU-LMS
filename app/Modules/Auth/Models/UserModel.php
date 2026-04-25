<?php

namespace Modules\Auth\Models;

use CodeIgniter\Shield\Models\UserModel as ShieldUserModel;
use App\Entities\User;

class UserModel extends ShieldUserModel
{
    protected $returnType = User::class;

    // Add your custom fields to allowedFields
    protected $allowedFields = [
        'username',
        'email',
        'password',
        'active',
        'last_active',
		'first_name',
		'last_name',
		'phone_no',
		'alias_name',
		'vendor_id',
		'profile_pic',
		'force_password_reset',
		'cache_version',
    ];
	
	
	/**
	 * Bump cache_version for a user so their session refreshes cached data
	 * (group, permissions, etc.) on the next request.
	 */
	public static function bumpCacheVersion(int $userId): void
	{
		db_connect()->table('users')
			->where('id', $userId)
			->set('cache_version', 'cache_version + 1', false)
			->update();
	}

	public function getVendorAgents(int $vendorId): array
	{
		$userModel = new UserModel();

		return $userModel
			->select('users.*')
			->join('auth_groups_users agu', 'agu.user_id = users.id')
			->join('`groups` g', 'g.name = agu.group')
			->where('g.name', 'agent')
			->where('users.vendor_id', $vendorId)
			->asObject(User::class)   // ✅ return User entity objects
			->findAll();
	}
}
