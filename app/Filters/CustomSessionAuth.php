<?php

namespace App\Filters;

use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\Shield\Filters\SessionAuth;

class CustomSessionAuth extends SessionAuth
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if ($request instanceof IncomingRequest && ! auth('session')->loggedIn()) {
            $isAjax = $request->isAJAX()
                || $request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest'
                || $request->getHeaderLine('Accept') === 'application/json';

            if ($isAjax) {
                session()->removeTempdata('beforeLoginUrl');
                return redirect()->route('login');
            }
        }

        return parent::before($request, $arguments);
    }
}
