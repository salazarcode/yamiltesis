<?php

namespace App\Livewire;

use App\Models\Estudiante;
use App\Models\Materia;
use App\Models\Nota;
use App\Models\Trayecto;
use App\Models\Modulo;
use Livewire\Component;
use Illuminate\Support\Facades\DB;

class NotasIndex extends Component
{
    public $search = '';
    public $selectedEstudiante = null;
    public $notas = [];
    public $showModal = false;
    public $activeTab = null;
    public $expandedModules = [];

    // Para los datos
    public $trayectos = [];
    public $modulos = [];
    public $materiasByTrayectoModulo = [];

    public function mount()
    {
        // Ordenar trayectos con 'Trayecto Inicial' primero
        $this->trayectos = Trayecto::orderByRaw("
            CASE
                WHEN nombre = 'Trayecto Inicial' THEN 0
                ELSE 1
            END,
            nombre
        ")->get();

        $this->modulos = Modulo::orderBy('nombre')->get();
        $this->loadMaterias();
    }

    private function loadMaterias()
    {
        $this->materiasByTrayectoModulo = [];

        foreach ($this->trayectos as $trayecto) {
            $this->materiasByTrayectoModulo[$trayecto->id] = [];

            foreach ($this->modulos as $modulo) {
                $materias = Materia::with('materiasRequisito')
                    ->where('trayecto_id', $trayecto->id)
                    ->where('modulo_id', $modulo->id)
                    ->orderBy('nombre')
                    ->get();

                if ($materias->count() > 0) {
                    $this->materiasByTrayectoModulo[$trayecto->id][$modulo->id] = $materias;
                }
            }
        }

        // Set active tab to first trayecto if available
        if ($this->trayectos->count() > 0) {
            $this->activeTab = $this->trayectos->first()->id;
        }
    }

    public function render()
    {
        $estudiantes = Estudiante::where(function($query) {
            $query->where('nombre', 'like', '%' . $this->search . '%')
                  ->orWhere('cedula', 'like', '%' . $this->search . '%');
        })
        ->orderBy('nombre')
        ->get();

        return view('livewire.notas-index', [
            'estudiantes' => $estudiantes
        ]);
    }

    public function selectEstudiante($estudianteId)
    {
        $this->selectedEstudiante = Estudiante::find($estudianteId);
        $this->loadNotas();
        $this->showModal = true;
        $this->dispatch('open-modal', 'notas-estudiante');
    }

    public function loadNotas()
    {
        if (!$this->selectedEstudiante) {
            return;
        }

        $this->notas = [];

        foreach ($this->trayectos as $trayecto) {
            foreach ($this->modulos as $modulo) {
                if (!isset($this->materiasByTrayectoModulo[$trayecto->id][$modulo->id])) {
                    continue;
                }

                foreach ($this->materiasByTrayectoModulo[$trayecto->id][$modulo->id] as $materia) {
                    $nota = Nota::where('estudiante_id', $this->selectedEstudiante->id)
                                ->where('materia_id', $materia->id)
                                ->where('trayecto_id', $trayecto->id)
                                ->where('modulo_id', $modulo->id)
                                ->first();

                    $key = $trayecto->id . '_' . $modulo->id . '_' . $materia->id;
                    $this->notas[$key] = [
                        'materia_id' => $materia->id,
                        'trayecto_id' => $trayecto->id,
                        'modulo_id' => $modulo->id,
                        'materia_nombre' => $materia->nombre,
                        'valor' => $nota ? $nota->valor : null,
                        'nota_id' => $nota ? $nota->id : null,
                        'prelaciones_aprobadas' => $materia->tienePrelacionesAprobadas($this->selectedEstudiante->id),
                        'prelaciones_pendientes' => $materia->getPrelacionesPendientes($this->selectedEstudiante->id)
                    ];
                }
            }
        }
    }

    public function saveNotas()
    {
        if (!$this->selectedEstudiante) {
            session()->flash('error', 'Debe seleccionar un estudiante.');
            return;
        }

        // Validar notas
        $this->validate([
            'notas.*.valor' => 'nullable|numeric|min:0|max:20'
        ], [
            'notas.*.valor.numeric' => 'La nota debe ser un número.',
            'notas.*.valor.min' => 'La nota no puede ser menor a 0.',
            'notas.*.valor.max' => 'La nota no puede ser mayor a 20.',
        ]);

        // Validar prelaciones
        $erroresPrelaciones = [];
        foreach ($this->notas as $key => $notaData) {
            if ($notaData['valor'] !== null && $notaData['valor'] !== '') {
                $materia = Materia::find($notaData['materia_id']);
                if (!$materia->tienePrelacionesAprobadas($this->selectedEstudiante->id)) {
                    $pendientes = $materia->getPrelacionesPendientes($this->selectedEstudiante->id);
                    $nombresPendientes = $pendientes->pluck('nombre')->implode(', ');
                    $erroresPrelaciones[] = "No puede cargar nota para {$materia->nombre}. Debe aprobar primero: {$nombresPendientes}";
                }
            }
        }

        if (!empty($erroresPrelaciones)) {
            session()->flash('error', implode(' | ', $erroresPrelaciones));
            return;
        }

        DB::transaction(function () {
            foreach ($this->notas as $key => $notaData) {
                if ($notaData['valor'] !== null && $notaData['valor'] !== '') {
                    if ($notaData['nota_id']) {
                        // Actualizar nota existente
                        Nota::where('id', $notaData['nota_id'])->update([
                            'valor' => $notaData['valor'],
                            'fecha' => now()
                        ]);
                    } else {
                        // Crear nueva nota
                        Nota::create([
                            'estudiante_id' => $this->selectedEstudiante->id,
                            'materia_id' => $notaData['materia_id'],
                            'trayecto_id' => $notaData['trayecto_id'],
                            'modulo_id' => $notaData['modulo_id'],
                            'fecha' => now(),
                            'valor' => $notaData['valor']
                        ]);
                    }
                } elseif ($notaData['nota_id'] && ($notaData['valor'] === null || $notaData['valor'] === '')) {
                    // Eliminar nota si se borra el valor
                    Nota::where('id', $notaData['nota_id'])->delete();
                }
            }
        });

        session()->flash('message', 'Notas guardadas exitosamente.');
        $this->closeModal();
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->selectedEstudiante = null;
        $this->notas = [];
        $this->dispatch('close-modal', 'notas-estudiante');
    }

    public function setActiveTab($trayectoId)
    {
        $this->activeTab = $trayectoId;
    }

    public function toggleModuleExpansion($key)
    {
        if (in_array($key, $this->expandedModules)) {
            $this->expandedModules = array_diff($this->expandedModules, [$key]);
        } else {
            $this->expandedModules[] = $key;
        }
    }

    public function getMateriasConPrelacionesCount($trayectoId, $moduloId)
    {
        if (!isset($this->materiasByTrayectoModulo[$trayectoId][$moduloId])) {
            return 0;
        }

        return collect($this->materiasByTrayectoModulo[$trayectoId][$moduloId])
            ->filter(function ($materia) {
                return $materia->materiasRequisito && $materia->materiasRequisito->count() > 0;
            })
            ->count();
    }
}