<?php

namespace App\Livewire;

use App\Models\Trayecto;
use Livewire\Component;
use Illuminate\Support\Facades\DB;

class TrayectosIndex extends Component
{
    public $search = '';
    public $selectedTrayecto = null;
    public $editingTrayecto = null;
    public $nombre = '';
    public $showDeleteConfirm = false;
    public $trayectoToDelete = null;
    public $isCreating = false;
    public $newTrayectos = [];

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
        $trayectos = Trayecto::where('nombre', 'like', '%' . $this->search . '%')
            ->orderBy('nombre')
            ->get();

        return view('livewire.trayectos-index', [
            'trayectos' => $trayectos
        ]);
    }

    public function createTrayecto()
    {
        $this->resetEditForm();
        $this->isCreating = true;
        $this->newTrayectos = [
            ['nombre' => '']
        ];
        $this->dispatch('open-modal', 'edit-trayecto');
    }

    public function addTrayectoRow()
    {
        $this->newTrayectos[] = ['nombre' => ''];
    }

    public function removeTrayectoRow($index)
    {
        unset($this->newTrayectos[$index]);
        $this->newTrayectos = array_values($this->newTrayectos);
    }

    public function selectTrayecto($trayectoId)
    {
        $this->isCreating = false;
        $this->selectedTrayecto = Trayecto::find($trayectoId);
        $this->editingTrayecto = $this->selectedTrayecto;
        $this->nombre = $this->selectedTrayecto->nombre;
        $this->dispatch('open-modal', 'edit-trayecto');
    }

    public function saveTrayecto()
    {
        if ($this->isCreating) {
            // Validación para múltiples trayectos
            $this->validate([
                'newTrayectos.*.nombre' => 'required|string|max:255|distinct',
            ], [
                'newTrayectos.*.nombre.required' => 'El nombre es requerido.',
                'newTrayectos.*.nombre.distinct' => 'Los nombres deben ser únicos.',
            ]);

            // Verificar que no existan nombres duplicados en la base de datos
            $nombres = array_column($this->newTrayectos, 'nombre');
            $existingNombres = Trayecto::whereIn('nombre', $nombres)->pluck('nombre')->toArray();

            if (!empty($existingNombres)) {
                session()->flash('error', 'Los siguientes trayectos ya existen: ' . implode(', ', $existingNombres));
                return;
            }

            // Guardar todos los trayectos
            DB::transaction(function () {
                foreach ($this->newTrayectos as $trayecto) {
                    Trayecto::create([
                        'nombre' => $trayecto['nombre'],
                    ]);
                }
            });

            $count = count($this->newTrayectos);
            session()->flash('message', "$count trayecto(s) creado(s) exitosamente.");
        } else {
            $this->validate([
                'nombre' => 'required|string|max:255|unique:trayectos,nombre,' . $this->editingTrayecto->id,
            ]);

            $this->editingTrayecto->update([
                'nombre' => $this->nombre,
            ]);

            session()->flash('message', 'Trayecto actualizado exitosamente.');
        }

        $this->dispatch('close-modal', 'edit-trayecto');
        $this->resetEditForm();
    }

    public function confirmDelete($trayectoId)
    {
        $this->trayectoToDelete = Trayecto::find($trayectoId);
        $this->showDeleteConfirm = true;
    }

    public function deleteTrayecto()
    {
        if ($this->trayectoToDelete) {
            $this->trayectoToDelete->delete();
            session()->flash('message', 'Trayecto eliminado exitosamente.');
        }

        $this->showDeleteConfirm = false;
        $this->trayectoToDelete = null;
    }

    public function cancelDelete()
    {
        $this->showDeleteConfirm = false;
        $this->trayectoToDelete = null;
    }

    public function closeModal()
    {
        $this->dispatch('close-modal', 'edit-trayecto');
        $this->resetEditForm();
    }

    private function resetEditForm()
    {
        $this->selectedTrayecto = null;
        $this->editingTrayecto = null;
        $this->nombre = '';
        $this->isCreating = false;
        $this->newTrayectos = [];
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
            Trayecto::whereIn('id', $this->selectedItems)->delete();
            session()->flash('message', count($this->selectedItems) . ' trayecto(s) eliminado(s) exitosamente.');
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