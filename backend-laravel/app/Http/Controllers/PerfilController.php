<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Perfil;
use Illuminate\Support\Facades\Auth;

class PerfilController extends Controller
{
    public function create()
    {
        if (Perfil::where('user_id', Auth::id())->exists()) {
            return redirect()->route('dashboard');
        }

        return view('perfil');
    }

    /**
     * Display the user's profile information (view only).
     */
    public function show()
    {
        $perfil = Perfil::where('user_id', Auth::id())->first();
        
        if (!$perfil) {
            return redirect()->route('perfil.create')->with('warning', 'Por favor, completa tu perfil primero.');
        }
        
        // Mapeo de colores de cabello a códigos hex
        $colorMap = [
            'Negro' => '#1a1a1a',
            'Castaño Oscuro' => '#5c4a3d',
            'Castaño' => '#8b6f47',
            'Rubio Oscuro' => '#a68960',
            'Rubio' => '#d4a574',
            'Rubio Claro' => '#e8d4b8',
            'Rojo' => '#c64d3d',
            'Blanco' => '#e8e8e8',
            'Gris' => '#808080',
            'Otros' => '#999999'
        ];
        
        return view('perfil_show', compact('perfil', 'colorMap'));
    }

    public function store(Request $request)
    {
        if (Perfil::where('user_id', Auth::id())->exists()) {
            return redirect()->route('dashboard');
        }

        $data = $request->validate([
            'nombre_completo' => ['required', 'string', 'max:255'],
            'edad' => ['required', 'integer', 'between:1,120'],
            'donde_nacio' => ['required', 'string', 'max:255'],
            'ubicacion_actual' => ['required', 'string', 'max:255'],
            'plataforma' => ['required', 'in:WhatsApp,Amigo,Publicidad'],
            'color_cabello' => ['required', 'in:Negro,Castaño,Rubio / Pelirrojo,Cano / Gris'],
            'color_piel' => ['required', 'in:Muy Clara,Trigueña,Morena,Oscura'],
        ]);

        Perfil::firstOrCreate(
            ['user_id' => Auth::id()],
            $data
        );

        return redirect()->route('dashboard');
    }
}
