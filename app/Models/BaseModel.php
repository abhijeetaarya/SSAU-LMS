<?php

namespace App\Models;

use CodeIgniter\Model;
use App\Models\Traits\AutoTimestampUserTrait;

class BaseModel extends Model
{
	
	use AutoTimestampUserTrait;

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $dateFormat    = 'datetime';
	
	protected $user;
	protected $user_group;
	protected $user_group_id;
	protected $dCond	= [];
	protected $dOrCond 	= [];
	protected $request;
	
	protected function initialize(): void
    {
        parent::initialize();
		
		$this->initializeAutoStamps();
		
		$this->request 			= \Config\Services::request();
		
		helper(["inflector", "security_helper"]);
		
		if (function_exists('current_user') && current_user()) {
            
			$this->user = current_user()->alias_name ?? null;

            $groups = method_exists(current_user(), 'getGroups') ? current_user()->getGroups() : [];
            $this->user_group = $groups[0] ?? null;

            if (! empty($this->user_group) && function_exists('user_group_id')) {
                $this->user_group_id = user_group_id($this->user_group);
            }
        }
		
	}
	
	/**
     * Standard context helper used across controller.
     */
    protected function ctx(): array
    {
        $user   = auth()->user();
        $groups = $user->getGroups();

        return [
            'user_id'    	=> (int) $user->id,
            'group_name' 	=> (string) ($groups[0] ?? ''),
			'user_group_id'	=> user_group_id(($groups[0] ?? '')),
            'vendor_id'  => (int) ($user->vendor_id ?? 0) ?: null,
        ];
    }
	
}
