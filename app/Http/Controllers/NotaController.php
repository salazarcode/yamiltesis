<?php

namespace App\Http\Controllers;

use App\Models\Nota;
use App\Models\Estudiante;
use App\Models\Materia;
use Illuminate\Http\Request;

class NotaController extends Controller
{
    public function index()
    {
        return view('notas.index');
    }

    public function store(Request $request)
    {
        $request->validate([
            'estudiante_id' => 'required|exists:estudiantes,id',
            'materia_id' => 'required|exists:materias,id',
            'trayecto_id' => 'required|exists:trayectos,id',
            'modulo_id' => 'required|exists:modulos,id',
            'fecha' => 'required|date',
            'valor' => 'required|numeric|min:0|max:20',
        ]);

        Nota::create($request->all());

        return redirect()->route('notas.index')->with('success', 'Nota creada exitosamente');
    }

    public function update(Request $request, Nota $nota)
    {
        $request->validate([
            'estudiante_id' => 'required|exists:estudiantes,id',
            'materia_id' => 'required|exists:materias,id',
            'trayecto_id' => 'required|exists:trayectos,id',
            'modulo_id' => 'required|exists:modulos,id',
            'fecha' => 'required|date',
            'valor' => 'required|numeric|min:0|max:20',
        ]);

        $nota->update($request->all());

        return redirect()->route('notas.index')->with('success', 'Nota actualizada exitosamente');
    }

    public function destroy(Nota $nota)
    {
        $nota->delete();

        return redirect()->route('notas.index')->with('success', 'Nota eliminada exitosamente');
    }
}