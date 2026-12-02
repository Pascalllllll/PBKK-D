<?php

namespace App\Filters;

use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * 'auth'            : wajib login
 * 'auth:admin,...'  : wajib login dan role cocok. Role lain mendapat 404,
 *                     supaya keberadaan halaman manajemen tidak ketahuan.
 */
class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $user = service('autentikasi')->user();

        if ($user === null) {
            if ($request->getMethod() === 'GET') {
                session()->set('tujuan', current_url(true)->__toString());
            }
            $r = redirect()->route('masuk');

            return session('warning') ? $r : $r->with('info', 'Silakan masuk terlebih dahulu.');
        }

        if (! empty($arguments) && ! in_array($user['role'], $arguments, true)) {
            throw PageNotFoundException::forPageNotFound();
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
