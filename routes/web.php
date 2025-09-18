<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

Route::middleware(['auth', 'verified'])->group(function () {
    // Rutas de Estudiantes
    Route::get('/estudiantes', [App\Http\Controllers\EstudianteController::class, 'index'])->name('estudiantes.index');
    Route::post('/estudiantes', [App\Http\Controllers\EstudianteController::class, 'store'])->name('estudiantes.store');
    Route::put('/estudiantes/{estudiante}', [App\Http\Controllers\EstudianteController::class, 'update'])->name('estudiantes.update');
    Route::delete('/estudiantes/{estudiante}', [App\Http\Controllers\EstudianteController::class, 'destroy'])->name('estudiantes.destroy');

    // Rutas de Materias
    Route::get('/materias', [App\Http\Controllers\MateriaController::class, 'index'])->name('materias.index');
    Route::post('/materias', [App\Http\Controllers\MateriaController::class, 'store'])->name('materias.store');
    Route::put('/materias/{materia}', [App\Http\Controllers\MateriaController::class, 'update'])->name('materias.update');
    Route::delete('/materias/{materia}', [App\Http\Controllers\MateriaController::class, 'destroy'])->name('materias.destroy');

    // Rutas de Trayectos
    Route::get('/trayectos', [App\Http\Controllers\TrayectoController::class, 'index'])->name('trayectos.index');
    Route::post('/trayectos', [App\Http\Controllers\TrayectoController::class, 'store'])->name('trayectos.store');
    Route::put('/trayectos/{trayecto}', [App\Http\Controllers\TrayectoController::class, 'update'])->name('trayectos.update');
    Route::delete('/trayectos/{trayecto}', [App\Http\Controllers\TrayectoController::class, 'destroy'])->name('trayectos.destroy');

    // Rutas de Módulos
    Route::get('/modulos', [App\Http\Controllers\ModuloController::class, 'index'])->name('modulos.index');
    Route::post('/modulos', [App\Http\Controllers\ModuloController::class, 'store'])->name('modulos.store');
    Route::put('/modulos/{modulo}', [App\Http\Controllers\ModuloController::class, 'update'])->name('modulos.update');
    Route::delete('/modulos/{modulo}', [App\Http\Controllers\ModuloController::class, 'destroy'])->name('modulos.destroy');

    // Rutas de Notas
    Route::get('/notas', [App\Http\Controllers\NotaController::class, 'index'])->name('notas.index');
    Route::post('/notas', [App\Http\Controllers\NotaController::class, 'store'])->name('notas.store');
    Route::put('/notas/{nota}', [App\Http\Controllers\NotaController::class, 'update'])->name('notas.update');
    Route::delete('/notas/{nota}', [App\Http\Controllers\NotaController::class, 'destroy'])->name('notas.destroy');
});

require __DIR__.'/auth.php';
