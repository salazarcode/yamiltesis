<?php

namespace App\Http\Controllers;

use App\Models\Estudiante;
use Illuminate\Http\Request;

class EstudianteController extends Controller
{
    public function index()
    {
        return view('estudiantes.index');
    }

    public function store(Request $request)
    {
        $request->validate([
            'cedula' => 'required|string|max:255|unique:estudiantes,cedula',
            'nombre' => 'required|string|max:255',
        ]);

        Estudiante::create([
            'cedula' => $request->cedula,
            'nombre' => $request->nombre,
        ]);

        return redirect()->route('estudiantes.index')->with('success', 'Estudiante creado exitosamente');
    }

    public function update(Request $request, Estudiante $estudiante)
    {
        $request->validate([
            'cedula' => 'required|string|max:255|unique:estudiantes,cedula,' . $estudiante->id,
            'nombre' => 'required|string|max:255',
        ]);

        $estudiante->update([
            'cedula' => $request->cedula,
            'nombre' => $request->nombre,
        ]);

        return redirect()->route('estudiantes.index')->with('success', 'Estudiante actualizado exitosamente');
    }

    public function destroy(Estudiante $estudiante)
    {
        $estudiante->delete();

        return redirect()->route('estudiantes.index')->with('success', 'Estudiante eliminado exitosamente');
    }
}