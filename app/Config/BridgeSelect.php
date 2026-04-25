<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class BridgeSelect extends BaseConfig
{
    /**
     * Bridge Select account configurations.
     * Each account has: name, key, salt, base_url, user_agent, timeout
     */
    public array $accounts = [
        'gosolar' => [
            'name'       => 'GoSolar',
            'key'        => '3451caed19c987059194b9316649339537cee5e6c91ba20d8db3bd923ec93089api',
            'salt'       => '9F3C7A6E1B2D4F5A8C0E7D1A6B9F3E2C4D8A1B7C5E9F2A6D3C4B8E1F7A2D6C9',
            'base_url'   => 'https://e2rzenvycd.execute-api.ap-southeast-2.amazonaws.com/prodb/connector/',
            'user_agent' => 'Bridge Select',
            'timeout'    => 30,
        ],
        'startsolar' => [
            'name'       => 'Start Solar',
            'key'        => '0498a8092e5208ade52d427122224adf63ac65a17b8cb1bf911392a7f50c50a9ret',
            'salt'       => '80C813A21284E65C53CBB2118617A76D4570D4A6E2B16D6487DEC6C65D809E15',
            'base_url'   => 'https://e2rzenvycd.execute-api.ap-southeast-2.amazonaws.com/prodb/connector/',
            'user_agent' => 'Bridge Select',
            'timeout'    => 30,
        ],
    ];

    /**
     * Green Deal API credentials.
     */
    public string $gdClientId     = '8e3568861dd733297d633dbe1538ca983e7e51b446d2529c3916b366f7523da2';
    public string $gdClientSecret = 'de9042aba680a488270d088e549322efe0fd8b6ac15e8439e572c814ad800b5e';
    public string $gdBaseUrl      = 'https://www.greendeal.com.au/rapi/v1/';

    /**
     * Google Maps API key for geocoding (used by Bridge Select payload builder).
     */
    public string $googleApiKey = 'AIzaSyACNvE-EHhM_StPO1Xp2PyBwcE1KF1x1AA';
}
