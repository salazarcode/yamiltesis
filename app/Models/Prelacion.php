<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Prelacion extends Model
{
    use HasFactory;

    protected $table = 'prelaciones';

    protected $fillable = [
        'materia_id',
        'prelada_por_materia_id'
    ];

    /**
     * Obtiene la materia que tiene esta prelación
     */
    public function materia()
    {
        return $this->belongsTo(Materia::class, 'materia_id');
    }

    /**
     * Obtiene la materia que es requisito (que prela)
     */
    public function preladaPor()
    {
        return $this->belongsTo(Materia::class, 'prelada_por_materia_id');
    }
}