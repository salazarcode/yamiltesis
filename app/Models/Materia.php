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
}
