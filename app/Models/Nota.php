<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Nota extends Model
{
    use HasFactory;

    protected $fillable = [
        'estudiante_id',
        'materia_id',
        'trayecto_id',
        'modulo_id',
        'fecha',
        'valor',
    ];

    public function estudiante()
    {
        return $this->belongsTo(Estudiante::class);
    }

    public function materia()
    {
        return $this->belongsTo(Materia::class);
    }

    public function trayecto()
    {
        return $this->belongsTo(Trayecto::class);
    }

    public function modulo()
    {
        return $this->belongsTo(Modulo::class);
    }
}