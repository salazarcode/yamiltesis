<?php

namespace App\Livewire;

use App\Models\Materia;
use Livewire\Component;
use Illuminate\Support\Facades\DB;

class MateriasIndex extends Component
{
    public $selectedMateria = null;
    public $editingMateria = null;
    public $nombre = '';
    public $trayecto_id = '';
    public $modulo_id = '';
    public $showDeleteConfirm = false;
    public $materiaToDelete = null;
    public $isCreating = false;
    public $newMaterias = [];
    public $activeTab = 'manual'; // 'manual' o 'csv'
    public $csvContent = '';
    public $csvSeparator = ','; // Separador por defecto
    public $trayectos = [];
    public $modulos = [];
    public $materiasByTrayectoModulo = [];
    public $activeTabTrayecto = null;

    // Para selección múltiple
    public $selectMode = false;
    public $selectedItems = [];
    public $showBulkDeleteConfirm = false;

    public function mount()
    {
        $this->resetEditForm();

        // Ordenar trayectos con 'Trayecto Inicial' primero
        $this->trayectos = \App\Models\Trayecto::orderByRaw("
            CASE
                WHEN nombre = 'Trayecto Inicial' THEN 0
                ELSE 1
            END,
            nombre
        ")->get();

        $this->modulos = \App\Models\Modulo::orderBy('nombre')->get();
        $this->loadMateriasByTrayectoModulo();

        // Set active tab to first trayecto if available
        if ($this->trayectos->count() > 0) {
            $this->activeTabTrayecto = $this->trayectos->first()->id;
        }
    }

    private function loadMateriasByTrayectoModulo()
    {
        $this->materiasByTrayectoModulo = [];

        foreach ($this->trayectos as $trayecto) {
            $this->materiasByTrayectoModulo[$trayecto->id] = [];

            foreach ($this->modulos as $modulo) {
                $materias = Materia::where('trayecto_id', $trayecto->id)
                    ->where('modulo_id', $modulo->id)
                    ->orderBy('nombre')
                    ->get();

                if ($materias->count() > 0) {
                    $this->materiasByTrayectoModulo[$trayecto->id][$modulo->id] = $materias;
                }
            }
        }
    }

    public function render()
    {
        return view('livewire.materias-index');
    }

    public function setActiveTabTrayecto($trayectoId)
    {
        $this->activeTabTrayecto = $trayectoId;
    }

    public function createMateria()
    {
        $this->resetEditForm();
        $this->isCreating = true;
        $this->newMaterias = [
            ['nombre' => '', 'trayecto_id' => '', 'modulo_id' => '']
        ];
        $this->activeTab = 'manual';
        $this->csvContent = '';
        $this->csvSeparator = ',';
        $this->dispatch('open-modal', 'edit-materia');
    }

    public function processCsv()
    {
        if (empty(trim($this->csvContent))) {
            session()->flash('csv_error', 'Por favor ingrese contenido CSV.');
            return;
        }

        // Limpiar el array de materias existente
        $this->newMaterias = [];

        // Procesar el CSV línea por línea
        $lines = explode("\n", $this->csvContent);
        $processedMaterias = [];
        $errores = [];

        foreach ($lines as $lineNumber => $line) {
            $line = trim($line);
            if (!empty($line)) {
                // Procesar línea con formato: nombre_materia[separador]nombre_trayecto[separador]nombre_modulo
                $parts = str_getcsv($line, $this->csvSeparator);

                if (count($parts) >= 3) {
                    $nombreMateria = trim($parts[0]);
                    $nombreTrayecto = trim($parts[1]);
                    $nombreModulo = trim($parts[2]);

                    if (!empty($nombreMateria) && !empty($nombreTrayecto) && !empty($nombreModulo)) {
                        // Buscar el trayecto por nombre
                        $trayecto = \App\Models\Trayecto::where('nombre', $nombreTrayecto)->first();
                        if (!$trayecto) {
                            $errores[] = "Línea " . ($lineNumber + 1) . ": Trayecto '" . $nombreTrayecto . "' no encontrado";
                            continue;
                        }

                        // Buscar el módulo por nombre
                        $modulo = \App\Models\Modulo::where('nombre', $nombreModulo)->first();
                        if (!$modulo) {
                            $errores[] = "Línea " . ($lineNumber + 1) . ": Módulo '" . $nombreModulo . "' no encontrado";
                            continue;
                        }

                        $processedMaterias[] = [
                            'nombre' => $nombreMateria,
                            'trayecto_id' => $trayecto->id,
                            'modulo_id' => $modulo->id
                        ];
                    } else {
                        $errores[] = "Línea " . ($lineNumber + 1) . ": Campos vacíos detectados";
                    }
                } elseif (count($parts) == 1) {
                    // Si solo hay un campo, es el formato antiguo - requerir asignación manual
                    $nombreMateria = trim($parts[0]);
                    if (!empty($nombreMateria)) {
                        $processedMaterias[] = [
                            'nombre' => $nombreMateria,
                            'trayecto_id' => '',
                            'modulo_id' => ''
                        ];
                    }
                } else {
                    $errores[] = "Línea " . ($lineNumber + 1) . ": Formato incorrecto (se esperan 3 campos: materia,trayecto,módulo)";
                }
            }
        }

        if (!empty($errores)) {
            session()->flash('csv_error', 'Errores encontrados: ' . implode('; ', $errores));
        }

        if (empty($processedMaterias)) {
            session()->flash('csv_error', 'No se encontraron materias válidas en el CSV.');
            return;
        }

        $this->newMaterias = $processedMaterias;
        $this->activeTab = 'manual'; // Cambiar a la pestaña manual para mostrar los resultados

        $mensaje = count($processedMaterias) . ' materia(s) procesada(s) desde CSV.';
        if (!empty($errores)) {
            $mensaje .= ' (Con ' . count($errores) . ' errores)';
        }
        session()->flash('csv_success', $mensaje);
    }

    public function addMateriaRow()
    {
        $this->newMaterias[] = ['nombre' => '', 'trayecto_id' => '', 'modulo_id' => ''];
    }

    public function removeMateriaRow($index)
    {
        unset($this->newMaterias[$index]);
        $this->newMaterias = array_values($this->newMaterias);
    }

    public function selectMateria($materiaId)
    {
        $this->isCreating = false;
        $this->selectedMateria = Materia::find($materiaId);
        $this->editingMateria = $this->selectedMateria;
        $this->nombre = $this->selectedMateria->nombre;
        $this->trayecto_id = $this->selectedMateria->trayecto_id;
        $this->modulo_id = $this->selectedMateria->modulo_id;
        $this->dispatch('open-modal', 'edit-materia');
    }

    public function saveMateria()
    {
        if ($this->isCreating) {
            // Validación para múltiples materias
            $this->validate([
                'newMaterias.*.nombre' => 'required|string|max:255',
                'newMaterias.*.trayecto_id' => 'required|exists:trayectos,id',
                'newMaterias.*.modulo_id' => 'required|exists:modulos,id',
            ], [
                'newMaterias.*.nombre.required' => 'El nombre es requerido.',
                'newMaterias.*.trayecto_id.required' => 'El trayecto es requerido.',
                'newMaterias.*.modulo_id.required' => 'El módulo es requerido.',
            ]);

            // Verificar que no existan duplicados en la base de datos
            foreach ($this->newMaterias as $materia) {
                $exists = Materia::where('nombre', $materia['nombre'])
                    ->where('trayecto_id', $materia['trayecto_id'])
                    ->where('modulo_id', $materia['modulo_id'])
                    ->exists();

                if ($exists) {
                    session()->flash('error', "La materia {$materia['nombre']} ya existe en el trayecto y módulo seleccionados.");
                    return;
                }
            }

            // Guardar todas las materias
            DB::transaction(function () {
                foreach ($this->newMaterias as $materia) {
                    Materia::create([
                        'nombre' => $materia['nombre'],
                        'trayecto_id' => $materia['trayecto_id'],
                        'modulo_id' => $materia['modulo_id'],
                    ]);
                }
            });

            $count = count($this->newMaterias);
            session()->flash('message', "$count materia(s) creada(s) exitosamente.");

            // Recargar las materias organizadas
            $this->loadMateriasByTrayectoModulo();
        } else {
            $this->validate([
                'nombre' => 'required|string|max:255',
                'trayecto_id' => 'required|exists:trayectos,id',
                'modulo_id' => 'required|exists:modulos,id',
            ]);

            // Verificar unicidad con la combinación de campos
            $exists = Materia::where('nombre', $this->nombre)
                ->where('trayecto_id', $this->trayecto_id)
                ->where('modulo_id', $this->modulo_id)
                ->where('id', '!=', $this->editingMateria->id)
                ->exists();

            if ($exists) {
                session()->flash('error', 'Ya existe una materia con ese nombre en el trayecto y módulo seleccionados.');
                return;
            }

            $this->editingMateria->update([
                'nombre' => $this->nombre,
                'trayecto_id' => $this->trayecto_id,
                'modulo_id' => $this->modulo_id,
            ]);

            session()->flash('message', 'Materia actualizada exitosamente.');

            // Recargar las materias organizadas
            $this->loadMateriasByTrayectoModulo();
        }

        $this->dispatch('close-modal', 'edit-materia');
        $this->resetEditForm();
    }

    public function updateMateria()
    {
        $this->saveMateria();
    }

    public function confirmDelete($materiaId)
    {
        $this->materiaToDelete = Materia::find($materiaId);
        $this->showDeleteConfirm = true;
    }

    public function deleteMateria()
    {
        if ($this->materiaToDelete) {
            $this->materiaToDelete->delete();
            session()->flash('message', 'Materia eliminada exitosamente.');

            // Recargar las materias organizadas
            $this->loadMateriasByTrayectoModulo();
        }

        $this->showDeleteConfirm = false;
        $this->materiaToDelete = null;
    }

    public function cancelDelete()
    {
        $this->showDeleteConfirm = false;
        $this->materiaToDelete = null;
    }

    public function closeModal()
    {
        $this->dispatch('close-modal', 'edit-materia');
        $this->resetEditForm();
    }

    private function resetEditForm()
    {
        $this->selectedMateria = null;
        $this->editingMateria = null;
        $this->nombre = '';
        $this->trayecto_id = '';
        $this->modulo_id = '';
        $this->isCreating = false;
        $this->newMaterias = [];
        $this->activeTab = 'manual';
        $this->csvContent = '';
        $this->csvSeparator = ',';
        $this->selectedItems = [];
        $this->selectMode = false;
    }

    public function toggleSelectMode()
    {
        $this->selectMode = !$this->selectMode;
        if (!$this->selectMode) {
            $this->selectedItems = [];
        }
    }

    public function toggleItemSelection($itemId)
    {
        if (in_array($itemId, $this->selectedItems)) {
            $this->selectedItems = array_diff($this->selectedItems, [$itemId]);
        } else {
            $this->selectedItems[] = $itemId;
        }
    }

    public function confirmBulkDelete()
    {
        if (empty($this->selectedItems)) {
            session()->flash('error', 'No hay elementos seleccionados.');
            return;
        }
        $this->showBulkDeleteConfirm = true;
    }

    public function bulkDelete()
    {
        if (!empty($this->selectedItems)) {
            Materia::whereIn('id', $this->selectedItems)->delete();
            session()->flash('message', count($this->selectedItems) . ' materia(s) eliminada(s) exitosamente.');
            $this->selectedItems = [];
            $this->selectMode = false;

            // Recargar las materias organizadas
            $this->loadMateriasByTrayectoModulo();
        }
        $this->showBulkDeleteConfirm = false;
    }

    public function cancelBulkDelete()
    {
        $this->showBulkDeleteConfirm = false;
    }
}