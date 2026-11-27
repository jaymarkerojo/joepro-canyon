<?php

namespace App\Http\Controllers;

use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    protected function requireRole(string ...$roles): void
    {
        abort_unless(auth()->check() && in_array(auth()->user()->role, $roles, true), 403);
    }
}
