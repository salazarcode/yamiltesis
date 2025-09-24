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

    // Para prelaciones
    public $prelaciones = [];
    public $prelacionesTemporales = [];
    public $materiasPrelatorias = [];
    public $searchPrelaciones = '';
    public $activeTabPrelaciones = null;
    public $expandedModules = [];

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
            ['nombre' => '', 'trayecto_id' => '', 'modulo_id' => '', 'prelaciones' => []]
        ];
        $this->prelacionesTemporales = [];
        $this->loadMateriasPrelatorias();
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


    public function selectMateria($materiaId)
    {
        $this->isCreating = false;
        $this->selectedMateria = Materia::find($materiaId);
        $this->editingMateria = $this->selectedMateria;
        $this->nombre = $this->selectedMateria->nombre;
        $this->trayecto_id = $this->selectedMateria->trayecto_id;
        $this->modulo_id = $this->selectedMateria->modulo_id;

        // Cargar prelaciones existentes
        $this->prelacionesTemporales = $this->selectedMateria->materiasRequisito->pluck('id')->toArray();
        $this->loadMateriasPrelatorias();

        $this->dispatch('open-modal', 'edit-materia');
    }

    public function saveMateria()
    {
        if ($this->isCreating) {
            // Validación para una sola materia
            $this->validate([
                'newMaterias.0.nombre' => 'required|string|max:255',
                'newMaterias.0.trayecto_id' => 'required|exists:trayectos,id',
                'newMaterias.0.modulo_id' => 'required|exists:modulos,id',
            ], [
                'newMaterias.0.nombre.required' => 'El nombre es requerido.',
                'newMaterias.0.trayecto_id.required' => 'El trayecto es requerido.',
                'newMaterias.0.modulo_id.required' => 'El módulo es requerido.',
            ]);

            // Verificar que no exista duplicado en la base de datos
            $materia = $this->newMaterias[0];
            $exists = Materia::where('nombre', $materia['nombre'])
                ->where('trayecto_id', $materia['trayecto_id'])
                ->where('modulo_id', $materia['modulo_id'])
                ->exists();

            if ($exists) {
                session()->flash('error', "La materia {$materia['nombre']} ya existe en el trayecto y módulo seleccionados.");
                return;
            }

            // Guardar la materia
            DB::transaction(function () {
                $materia = $this->newMaterias[0];
                $nuevaMateria = Materia::create([
                    'nombre' => $materia['nombre'],
                    'trayecto_id' => $materia['trayecto_id'],
                    'modulo_id' => $materia['modulo_id'],
                ]);

                // Guardar prelaciones si existen
                if (!empty($materia['prelaciones'])) {
                    $nuevaMateria->materiasRequisito()->attach($materia['prelaciones']);
                }
            });

            session()->flash('message', "Materia creada exitosamente.");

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

            // Actualizar prelaciones
            $this->editingMateria->materiasRequisito()->sync($this->prelacionesTemporales);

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
        $this->prelacionesTemporales = [];
        $this->materiasPrelatorias = [];
        $this->searchPrelaciones = '';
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

    public function loadMateriasPrelatorias()
    {
        // Cargar todas las materias disponibles para prelaciones
        // Excluir la materia actual si está en edición
        $query = Materia::with(['trayecto', 'modulo'])->orderBy('nombre');

        if ($this->editingMateria) {
            $query->where('id', '!=', $this->editingMateria->id);
        }

        $this->materiasPrelatorias = $query->get();

        // Set active tab to first trayecto if not set
        if ($this->activeTabPrelaciones === null && $this->trayectos->count() > 0) {
            $this->activeTabPrelaciones = $this->trayectos->first()->id;
        }
    }

    public function getMateriasPorTrayectoModulo()
    {
        $result = [];

        foreach ($this->trayectos as $trayecto) {
            $result[$trayecto->id] = [];

            foreach ($this->modulos as $modulo) {
                $materias = $this->materiasPrelatorias
                    ->where('trayecto_id', $trayecto->id)
                    ->where('modulo_id', $modulo->id);

                if ($materias->count() > 0) {
                    $result[$trayecto->id][$modulo->id] = $materias;
                }
            }
        }

        return $result;
    }

    public function getPrelacionesCountByTrayecto($trayectoId)
    {
        return $this->materiasPrelatorias
            ->where('trayecto_id', $trayectoId)
            ->filter(function ($materia) {
                return in_array($materia->id, $this->prelacionesTemporales);
            })
            ->count();
    }

    public function getPrelacionesCountByModulo($trayectoId, $moduloId)
    {
        return $this->materiasPrelatorias
            ->where('trayecto_id', $trayectoId)
            ->where('modulo_id', $moduloId)
            ->filter(function ($materia) {
                return in_array($materia->id, $this->prelacionesTemporales);
            })
            ->count();
    }

    public function toggleModuleExpansion($key)
    {
        if (in_array($key, $this->expandedModules)) {
            $this->expandedModules = array_diff($this->expandedModules, [$key]);
        } else {
            $this->expandedModules[] = $key;
        }
    }

    public function getFilteredMateriasPrelatorias()
    {
        $materias = $this->materiasPrelatorias;

        // Filtrar por búsqueda si existe
        if (!empty($this->searchPrelaciones)) {
            $search = strtolower($this->searchPrelaciones);

            $materias = $materias->filter(function ($materia) use ($search) {
                return str_contains(strtolower($materia->nombre), $search) ||
                       str_contains(strtolower($materia->trayecto->nombre ?? ''), $search) ||
                       str_contains(strtolower($materia->modulo->nombre ?? ''), $search);
            });
        }

        // Ordenar: primero las seleccionadas, luego el resto alfabéticamente
        return $materias->sortBy(function ($materia) {
            $isSelected = in_array($materia->id, $this->prelacionesTemporales);
            // Las seleccionadas obtienen prioridad 0, las demás prioridad 1
            // Dentro de cada grupo se ordena alfabéticamente
            return ($isSelected ? '0' : '1') . $materia->nombre;
        })->values();
    }

    public function togglePrelacion($materiaId)
    {
        if (in_array($materiaId, $this->prelacionesTemporales)) {
            $this->prelacionesTemporales = array_diff($this->prelacionesTemporales, [$materiaId]);
        } else {
            $this->prelacionesTemporales[] = $materiaId;
        }
    }

    public function togglePrelacionForNewMateria($index, $materiaId)
    {
        if (!isset($this->newMaterias[$index]['prelaciones'])) {
            $this->newMaterias[$index]['prelaciones'] = [];
        }

        if (in_array($materiaId, $this->newMaterias[$index]['prelaciones'])) {
            $this->newMaterias[$index]['prelaciones'] = array_diff($this->newMaterias[$index]['prelaciones'], [$materiaId]);
        } else {
            $this->newMaterias[$index]['prelaciones'][] = $materiaId;
        }
    }

    public function toggleAllInModule($trayectoId, $moduloId)
    {
        if (isset($this->materiasByTrayectoModulo[$trayectoId][$moduloId])) {
            $materiasIds = $this->materiasByTrayectoModulo[$trayectoId][$moduloId]->pluck('id')->toArray();

            // Verificar si todas están seleccionadas
            $todasSeleccionadas = count(array_intersect($materiasIds, $this->selectedItems)) == count($materiasIds);

            if ($todasSeleccionadas) {
                // Deseleccionar todas
                $this->selectedItems = array_diff($this->selectedItems, $materiasIds);
            } else {
                // Seleccionar todas
                $this->selectedItems = array_unique(array_merge($this->selectedItems, $materiasIds));
            }
        }
    }

    public function getSortedMateriasForNewForm($index)
    {
        $prelacionesSeleccionadas = isset($this->newMaterias[$index]['prelaciones']) ? $this->newMaterias[$index]['prelaciones'] : [];

        // Ordenar: primero las seleccionadas, luego el resto alfabéticamente
        return $this->materiasPrelatorias->sortBy(function ($materia) use ($prelacionesSeleccionadas) {
            $isSelected = in_array($materia->id, $prelacionesSeleccionadas);
            return ($isSelected ? '0' : '1') . $materia->nombre;
        })->values();
    }
}