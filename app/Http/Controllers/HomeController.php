<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class HomeController extends Controller
{
    /** A landing usa apenas um exemplo fictício fixo: nada é lido do banco. */
    public function __invoke(): View
    {
        return view('welcome');
    }
}
