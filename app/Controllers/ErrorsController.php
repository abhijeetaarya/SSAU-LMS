<?php

namespace App\Controllers;

use App\Controllers\BaseController;

class ErrorsController extends BaseController
{
    public function noAccess()
    {
        // Optionally pass reason or feature name from session/flashdata
        $this->data['title'] 	= 'Access Denied';
        $this->data['message'] 	= session()->getFlashdata('no_access_message') ?? 'You don’t have permission to view this page.';
		
        // Use your main layout if you want
        return view('errors/no_access_customer', $this->data);
    }
}
