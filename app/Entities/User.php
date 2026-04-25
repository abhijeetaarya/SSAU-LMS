<?php

namespace App\Entities;

use CodeIgniter\Shield\Entities\User as ShieldUser;
use Modules\Auth\Models\UserGroupModel;

class User extends ShieldUser
{
    // Optional convenience getters/setters:
    public function getAliasName()
    {
        return $this->attributes['alias_name'] ?? null;
    }

    public function setAliasName(string $alias = null)
    {
        $this->attributes['alias_name'] = $alias;
        return $this;
    }

    public function getVendorId()
    {
        return $this->attributes['vendor_id'] ?? null;
    }

    public function setVendorId($vendorId)
    {
        $this->attributes['vendor_id'] = $vendorId;
        return $this;
    }
	
	public function getPhoneNo()
    {
        return $this->attributes['phone_no'] ?? null;
    }

    public function setPhoneNo($phone_no)
    {
        $this->attributes['phone_no'] = $phone_no;
        return $this;
    }
	
	public function getProfilePic()
    {
        return $this->attributes['profile_pic'] ?? null;
    }

    public function setProfilePic($profile_pic)
    {
        $this->attributes['profile_pic'] = $profile_pic;
        return $this;
    }
	
	public function getUserGroup()
    {
		if(auth()->user()){
			$userGroupModel = new UserGroupModel();
			$user_group		= $userGroupModel->where('name', auth()->user()->getGroups()[0])->first();
			return $user_group['display_name'] ?? null;
		}
		return null;
    }
	
}
