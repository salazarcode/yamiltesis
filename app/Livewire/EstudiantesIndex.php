<?php

namespace App\Livewire;

use App\Models\Estudiante;
use Livewire\Component;
use Illuminate\Support\Facades\DB;

class EstudiantesIndex extends Component
{
    public $search = '';
    public $selectedEstudiante = null;
    public $editingEstudiante = null;
    public $cedula = '';
    public $nombre = '';
    public $showDeleteConfirm = false;
    public $estudianteToDelete = null;
    public $isCreating = false;
    public $newEstudiantes = [];
    public $activeTab = 'manual'; // 'manual' o 'csv'
    public $csvContent = '';
    public $csvSeparator = ','; // Separador por defecto

    // Para selección múltiple
    public $selectMode = false;
    public $selectedItems = [];
    public $showBulkDeleteConfirm = false;

    public function mount()
    {
        $this->resetEditForm();
    }

    public function render()
    {
        $estudiantes = Estudiante::where(function($query) {
            $query->where('nombre', 'like', '%' . $this->search . '%')
                  ->orWhere('cedula', 'like', '%' . $this->search . '%');
        })
        ->orderBy('nombre')
        ->get();

        return view('livewire.estudiantes-index', [
            'estudiantes' => $estudiantes
        ]);
    }

    public function createEstudiante()
    {
        $this->resetEditForm();
        $this->isCreating = true;
        $this->newEstudiantes = [
            ['cedula' => '', 'nombre' => '']
        ];
        $this->activeTab = 'manual';
        $this->csvContent = '';
        $this->csvSeparator = ',';
        $this->dispatch('open-modal', 'edit-estudiante');
    }

    public function processCsv()
    {
        if (empty(trim($this->csvContent))) {
            session()->flash('csv_error', 'Por favor ingrese contenido CSV.');
            return;
        }

        // Limpiar el array de estudiantes existente
        $this->newEstudiantes = [];

        // Procesar el CSV línea por línea
        $lines = explode("\n", $this->csvContent);
        $processedEstudiantes = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if (!empty($line)) {
                // Procesar línea con formato: cedula[separador]nombre
                $parts = str_getcsv($line, $this->csvSeparator);
                if (count($parts) >= 2) {
                    $cedula = trim($parts[0]);
                    $nombre = trim($parts[1]);
                    if (!empty($cedula) && !empty($nombre)) {
                        $processedEstudiantes[] = [
                            'cedula' => $cedula,
                            'nombre' => $nombre
                        ];
                    }
                } elseif (count($parts) == 1) {
                    // Si solo hay un campo, asumimos que falta información
                    session()->flash('csv_error', 'Formato incorrecto. Use: cédula,nombre completo');
                    return;
                }
            }
        }

        if (empty($processedEstudiantes)) {
            session()->flash('csv_error', 'No se encontraron estudiantes válidos en el CSV.');
            return;
        }

        $this->newEstudiantes = $processedEstudiantes;
        $this->activeTab = 'manual'; // Cambiar a la pestaña manual para mostrar los resultados
        session()->flash('csv_success', count($processedEstudiantes) . ' estudiante(s) procesado(s) desde CSV.');
    }

    public function addEstudianteRow()
    {
        $this->newEstudiantes[] = ['cedula' => '', 'nombre' => ''];
    }

    public function removeEstudianteRow($index)
    {
        unset($this->newEstudiantes[$index]);
        $this->newEstudiantes = array_values($this->newEstudiantes);
    }

    public function selectEstudiante($estudianteId)
    {
        $this->isCreating = false;
        $this->selectedEstudiante = Estudiante::find($estudianteId);
        $this->editingEstudiante = $this->selectedEstudiante;
        $this->cedula = $this->selectedEstudiante->cedula;
        $this->nombre = $this->selectedEstudiante->nombre;
        $this->dispatch('open-modal', 'edit-estudiante');
    }

    public function saveEstudiante()
    {
        if ($this->isCreating) {
            // Validación para múltiples estudiantes
            $this->validate([
                'newEstudiantes.*.cedula' => 'required|string|max:255|distinct',
                'newEstudiantes.*.nombre' => 'required|string|max:255',
            ], [
                'newEstudiantes.*.cedula.required' => 'La cédula es requerida.',
                'newEstudiantes.*.cedula.distinct' => 'Las cédulas deben ser únicas.',
                'newEstudiantes.*.nombre.required' => 'El nombre es requerido.',
            ]);

            // Verificar que no existan cédulas duplicadas en la base de datos
            $cedulas = array_column($this->newEstudiantes, 'cedula');
            $existingCedulas = Estudiante::whereIn('cedula', $cedulas)->pluck('cedula')->toArray();

            if (!empty($existingCedulas)) {
                session()->flash('error', 'Las siguientes cédulas ya existen: ' . implode(', ', $existingCedulas));
                return;
            }

            // Guardar todos los estudiantes
            DB::transaction(function () {
                foreach ($this->newEstudiantes as $estudiante) {
                    Estudiante::create([
                        'cedula' => $estudiante['cedula'],
                        'nombre' => $estudiante['nombre'],
                    ]);
                }
            });

            $count = count($this->newEstudiantes);
            session()->flash('message', "$count estudiante(s) creado(s) exitosamente.");
        } else {
            $this->validate([
                'cedula' => 'required|string|max:255|unique:estudiantes,cedula,' . $this->editingEstudiante->id,
                'nombre' => 'required|string|max:255',
            ]);

            $this->editingEstudiante->update([
                'cedula' => $this->cedula,
                'nombre' => $this->nombre,
            ]);

            session()->flash('message', 'Estudiante actualizado exitosamente.');
        }

        $this->dispatch('close-modal', 'edit-estudiante');
        $this->resetEditForm();
    }

    public function confirmDelete($estudianteId)
    {
        $this->estudianteToDelete = Estudiante::find($estudianteId);
        $this->showDeleteConfirm = true;
    }

    public function deleteEstudiante()
    {
        if ($this->estudianteToDelete) {
            $this->estudianteToDelete->delete();
            session()->flash('message', 'Estudiante eliminado exitosamente.');
        }

        $this->showDeleteConfirm = false;
        $this->estudianteToDelete = null;
    }

    public function cancelDelete()
    {
        $this->showDeleteConfirm = false;
        $this->estudianteToDelete = null;
    }

    public function closeModal()
    {
        $this->dispatch('close-modal', 'edit-estudiante');
        $this->resetEditForm();
    }

    private function resetEditForm()
    {
        $this->selectedEstudiante = null;
        $this->editingEstudiante = null;
        $this->cedula = '';
        $this->nombre = '';
        $this->isCreating = false;
        $this->newEstudiantes = [];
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
            Estudiante::whereIn('id', $this->selectedItems)->delete();
            session()->flash('message', count($this->selectedItems) . ' estudiante(s) eliminado(s) exitosamente.');
            $this->selectedItems = [];
            $this->selectMode = false;
        }
        $this->showBulkDeleteConfirm = false;
    }

    public function cancelBulkDelete()
    {
        $this->showBulkDeleteConfirm = false;
    }

    public function updatedSearch()
    {
        // La búsqueda se actualiza automáticamente al cambiar el valor
    }
}