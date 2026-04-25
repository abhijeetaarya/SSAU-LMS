<?php

namespace App\Entities;

use CodeIgniter\Entity\Entity;

class AppSetting extends Entity
{
	
	/**
     * Map of fields => default values (optional)
     */
    protected $attributes = [];

    /**
     * Tell CI4 which fields/dates should be converted to Time objects.
     */
    protected $dates = [];
	
}
