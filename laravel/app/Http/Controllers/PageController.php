<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    /**
     * Show the static about page.
     */
    public function about(): View
    {
        return view('pages.about');
    }
}
