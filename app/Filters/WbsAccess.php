<?php

namespace App\Filters;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class WbsAccess extends AuthFilter
{
    public function before(RequestInterface $request, $arguments = null)
    {
        service('response')->setHeader('Referrer-Policy', 'no-referrer')->setHeader('X-Robots-Tag', 'noindex, nofollow');
        return parent::before($request, ['wbs']);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        parent::after($request, $response, $arguments);
        $response->setHeader('Referrer-Policy', 'no-referrer');
    }
}
