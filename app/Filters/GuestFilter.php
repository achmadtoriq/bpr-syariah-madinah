<?php

namespace App\Filters;

use App\Libraries\UserAuthentication;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class GuestFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if ($request instanceof IncomingRequest && (new UserAuthentication())->authenticate($request)) {
            return redirect()->to('/dashboard')->withCookies();
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
