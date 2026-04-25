<?php

namespace Modules\Master\Controllers;

use App\Controllers\BaseController;

class MasterController extends BaseController
{
    public function index()
    {
		if (!auth()->user()->can('master.access')) {
			return redirect()->route('no-access');
		}
        return view("\Modules\Master\Views\index", $this->data);
    }
	
	
	
}
