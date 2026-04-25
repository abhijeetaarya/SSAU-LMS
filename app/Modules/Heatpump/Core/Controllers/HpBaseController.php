<?php

namespace Modules\Heatpump\Core\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Base controller for all Heatpump module controllers.
 *
 * Extends the main BaseController (auth, session, primary DB)
 * and adds a dedicated connection to the heatpump database.
 *
 * Usage:
 *   $this->db    → primary database (users, auth, shared tables)
 *   $this->hpDb  → heatpump database (leads, invoices, products, …)
 *   auth()       → works as normal (Shield, primary DB)
 */
abstract class HpBaseController extends BaseController
{
    /** @var \CodeIgniter\Database\BaseConnection Heatpump DB connection */
    protected $hpDb;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->hpDb = db_connect('heatpump');
    }
}
