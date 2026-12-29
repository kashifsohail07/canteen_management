<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class HubController extends Controller
{
    public function index(): View
    {
        return view('hub.index');
    }
}
