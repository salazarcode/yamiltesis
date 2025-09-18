<?php

namespace App\Http\Controllers;

use App\Models\Modulo;
use Illuminate\Http\Request;

class ModuloController extends Controller
{
    public function index()
    {
        return view('modulos.index');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string|max:255|unique:modulos,nombre',
        ]);

        Modulo::create([
            'nombre' => $request->nombre,
        ]);

        return redirect()->route('modulos.index')->with('success', 'Módulo creado exitosamente');
    }

    public function update(Request $request, Modulo $modulo)
    {
        $request->validate([
            'nombre' => 'required|string|max:255|unique:modulos,nombre,' . $modulo->id,
        ]);

        $modulo->update([
            'nombre' => $request->nombre,
        ]);

        return redirect()->route('modulos.index')->with('success', 'Módulo actualizado exitosamente');
    }

    public function destroy(Modulo $modulo)
    {
        $modulo->delete();

        return redirect()->route('modulos.index')->with('success', 'Módulo eliminado exitosamente');
    }
}