<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Materia extends Model
{
    use HasFactory;

    protected $fillable = ['nombre', 'trayecto_id', 'modulo_id'];

    public function notas()
    {
        return $this->hasMany(Nota::class);
    }

    public function trayecto()
    {
        return $this->belongsTo(Trayecto::class);
    }

    public function modulo()
    {
        return $this->belongsTo(Modulo::class);
    }

    /**
     * Obtiene las prelaciones de esta materia (materias que son requisito para cursarla)
     */
    public function preladaPor()
    {
        return $this->hasMany(Prelacion::class, 'materia_id');
    }

    /**
     * Obtiene las materias que son requisito para cursar esta materia
     */
    public function materiasRequisito()
    {
        return $this->belongsToMany(
            Materia::class,
            'prelaciones',
            'materia_id',
            'prelada_por_materia_id'
        )->withTimestamps();
    }

    /**
     * Obtiene las materias que tienen a esta materia como requisito
     */
    public function materiasQuePrelaSobre()
    {
        return $this->belongsToMany(
            Materia::class,
            'prelaciones',
            'prelada_por_materia_id',
            'materia_id'
        )->withTimestamps();
    }

    /**
     * Verifica si un estudiante cumple con las prelaciones para cursar esta materia
     */
    public function tienePrelacionesAprobadas($estudianteId)
    {
        $materiasRequisito = $this->materiasRequisito;

        if ($materiasRequisito->isEmpty()) {
            return true;
        }

        foreach ($materiasRequisito as $requisito) {
            $nota = Nota::where('estudiante_id', $estudianteId)
                ->where('materia_id', $requisito->id)
                ->first();

            if (!$nota || $nota->valor < 10) {
                return false;
            }
        }

        return true;
    }

    /**
     * Obtiene las materias requisito no aprobadas para un estudiante
     */
    public function getPrelacionesPendientes($estudianteId)
    {
        $pendientes = [];
        $materiasRequisito = $this->materiasRequisito;

        foreach ($materiasRequisito as $requisito) {
            $nota = Nota::where('estudiante_id', $estudianteId)
                ->where('materia_id', $requisito->id)
                ->first();

            if (!$nota || $nota->valor < 10) {
                $pendientes[] = $requisito;
            }
        }

        return collect($pendientes);
    }
}
