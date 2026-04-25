<?php

namespace Modules\Api\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Base controller for all API v1 endpoints.
 *
 * - Stateless: no session, no CSRF
 * - Auth: Shield AccessToken (Authorization: Bearer <token>)
 * - Standardized JSON responses
 */
abstract class BaseApiController extends Controller
{
    protected $helpers = ['url', 'form', 'global_helper', 'security_helper'];

    protected $db;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->db = db_connect();
    }

    /**
     * Get the authenticated user (via Shield token auth).
     */
    protected function apiUser()
    {
        return auth('tokens')->user();
    }

    /**
     * Success response.
     */
    protected function success($data = [], string $message = 'Success', int $status = 200): ResponseInterface
    {
        return $this->response
            ->setStatusCode($status)
            ->setJSON([
                'status'  => 'success',
                'message' => $message,
                'data'    => $data,
            ]);
    }

    /**
     * Error response.
     */
    protected function error(string $message = 'Error', int $status = 400, array $errors = []): ResponseInterface
    {
        $payload = [
            'status'  => 'error',
            'message' => $message,
        ];

        if (!empty($errors)) {
            $payload['errors'] = $errors;
        }

        return $this->response
            ->setStatusCode($status)
            ->setJSON($payload);
    }

    /**
     * Validation failed response.
     */
    protected function validationError(array $errors): ResponseInterface
    {
        return $this->error('Validation failed.', 422, $errors);
    }
}
