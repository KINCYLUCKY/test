<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    /**
     * Gives every controller $this->authorize('ability', $model) for the
     * policy checks that guard destructive actions.
     */
    use AuthorizesRequests;
}
