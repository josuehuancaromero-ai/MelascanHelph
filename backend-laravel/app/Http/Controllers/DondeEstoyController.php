<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DondeEstoyController extends Controller
{
    public function index()
    {
        return view('donde_estoy');
    }
}
