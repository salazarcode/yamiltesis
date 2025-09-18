<?php

namespace App\Http\Controllers;

use App\Models\Materia;
use Illuminate\Http\Request;

class MateriaController extends Controller
{
    public function index()
    {
        return view('materias.index');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string|max:255|unique:materias,nombre',
        ]);

        Materia::create([
            'nombre' => $request->nombre,
        ]);

        return redirect()->route('materias.index')->with('success', 'Materia creada exitosamente');
    }

    public function update(Request $request, Materia $materia)
    {
        $request->validate([
            'nombre' => 'required|string|max:255|unique:materias,nombre,' . $materia->id,
        ]);

        $materia->update([
            'nombre' => $request->nombre,
        ]);

        return redirect()->route('materias.index')->with('success', 'Materia actualizada exitosamente');
    }

    public function destroy(Materia $materia)
    {
        $materia->delete();

        return redirect()->route('materias.index')->with('success', 'Materia eliminada exitosamente');
    }
}