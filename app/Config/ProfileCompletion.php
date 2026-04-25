<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class ProfileCompletion extends BaseConfig
{
    /**
     * Weights must sum to 100 (recommended).
     * Grouping is only for UI display.
     */
    public array $weights = [

        'basic' => [
            'first_name'    => 6,
            'last_name'     => 6,
            'phone_no'      => 6,
            'email'         => 6,
            'alias_name'    => 3,
            'profile_pic'   => 4,
        ],

        'address' => [
            'address'   => 5,
            'suburb'    => 3,
            'state'     => 3,
            'postcode'  => 3,
        ],

        'personal' => [
            'presonal_email'          => 4,
            'emergency_contact_name'  => 4,
            'emergency_contact_no'    => 4,
            'date_of_birth'           => 3,
            'marriage_anniversary'    => 2, // optional-ish
        ],

        'bank' => [
            'bank_name'    => 5,
            'account_name' => 5,
            'account_no'   => 6,
            'bsb'          => 4,
        ],

        /**
         * Documents (handled via document flags, not columns)
         * Each doc type is a boolean: true if uploaded (or verified if you want)
         */
        'documents' => [
            'id_proof'      => 10,
            'address_proof' => 5,
            'bank_proof'    => 10,
        ],
    ];

    /**
     * If you want some fields to be “conditionally required”
     * (example: marriage_anniversary only if married flag exists)
     */
    public array $conditionalRules = [
        'marriage_anniversary' => ['dependsOn' => 'married', 'when' => 'Yes']
    ];
}
