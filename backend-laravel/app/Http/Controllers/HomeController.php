<?php

namespace App\Http\Controllers;

use App\Models\Perfil;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        if (auth()->user()->role === 'doctor') {
            return redirect()->route('specialist.dashboard');
        }

        if (! Perfil::where('user_id', auth()->id())->exists()) {
            return redirect()->route('perfil.create');
        }

        return redirect()->route('dashboard');
    }
    
}
