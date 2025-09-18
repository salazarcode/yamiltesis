<?php

namespace App\Http\Controllers;

use App\Models\Trayecto;
use Illuminate\Http\Request;

class TrayectoController extends Controller
{
    public function index()
    {
        return view('trayectos.index');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string|max:255|unique:trayectos,nombre',
        ]);

        Trayecto::create([
            'nombre' => $request->nombre,
        ]);

        return redirect()->route('trayectos.index')->with('success', 'Trayecto creado exitosamente');
    }

    public function update(Request $request, Trayecto $trayecto)
    {
        $request->validate([
            'nombre' => 'required|string|max:255|unique:trayectos,nombre,' . $trayecto->id,
        ]);

        $trayecto->update([
            'nombre' => $request->nombre,
        ]);

        return redirect()->route('trayectos.index')->with('success', 'Trayecto actualizado exitosamente');
    }

    public function destroy(Trayecto $trayecto)
    {
        $trayecto->delete();

        return redirect()->route('trayectos.index')->with('success', 'Trayecto eliminado exitosamente');
    }
}