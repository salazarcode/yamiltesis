<?php

namespace App\Livewire;

use App\Models\Modulo;
use Livewire\Component;
use Illuminate\Support\Facades\DB;

class ModulosIndex extends Component
{
    public $search = '';
    public $selectedModulo = null;
    public $editingModulo = null;
    public $nombre = '';
    public $showDeleteConfirm = false;
    public $moduloToDelete = null;
    public $isCreating = false;
    public $newModulos = [];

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
        $modulos = Modulo::where('nombre', 'like', '%' . $this->search . '%')
            ->orderBy('nombre')
            ->get();

        return view('livewire.modulos-index', [
            'modulos' => $modulos
        ]);
    }

    public function createModulo()
    {
        $this->resetEditForm();
        $this->isCreating = true;
        $this->newModulos = [
            ['nombre' => '']
        ];
        $this->dispatch('open-modal', 'edit-modulo');
    }

    public function addModuloRow()
    {
        $this->newModulos[] = ['nombre' => ''];
    }

    public function removeModuloRow($index)
    {
        unset($this->newModulos[$index]);
        $this->newModulos = array_values($this->newModulos);
    }

    public function selectModulo($moduloId)
    {
        $this->isCreating = false;
        $this->selectedModulo = Modulo::find($moduloId);
        $this->editingModulo = $this->selectedModulo;
        $this->nombre = $this->selectedModulo->nombre;
        $this->dispatch('open-modal', 'edit-modulo');
    }

    public function saveModulo()
    {
        if ($this->isCreating) {
            // Validación para múltiples módulos
            $this->validate([
                'newModulos.*.nombre' => 'required|string|max:255|distinct',
            ], [
                'newModulos.*.nombre.required' => 'El nombre es requerido.',
                'newModulos.*.nombre.distinct' => 'Los nombres deben ser únicos.',
            ]);

            // Verificar que no existan nombres duplicados en la base de datos
            $nombres = array_column($this->newModulos, 'nombre');
            $existingNombres = Modulo::whereIn('nombre', $nombres)->pluck('nombre')->toArray();

            if (!empty($existingNombres)) {
                session()->flash('error', 'Los siguientes módulos ya existen: ' . implode(', ', $existingNombres));
                return;
            }

            // Guardar todos los módulos
            DB::transaction(function () {
                foreach ($this->newModulos as $modulo) {
                    Modulo::create([
                        'nombre' => $modulo['nombre'],
                    ]);
                }
            });

            $count = count($this->newModulos);
            session()->flash('message', "$count módulo(s) creado(s) exitosamente.");
        } else {
            $this->validate([
                'nombre' => 'required|string|max:255|unique:modulos,nombre,' . $this->editingModulo->id,
            ]);

            $this->editingModulo->update([
                'nombre' => $this->nombre,
            ]);

            session()->flash('message', 'Módulo actualizado exitosamente.');
        }

        $this->dispatch('close-modal', 'edit-modulo');
        $this->resetEditForm();
    }

    public function confirmDelete($moduloId)
    {
        $this->moduloToDelete = Modulo::find($moduloId);
        $this->showDeleteConfirm = true;
    }

    public function deleteModulo()
    {
        if ($this->moduloToDelete) {
            $this->moduloToDelete->delete();
            session()->flash('message', 'Módulo eliminado exitosamente.');
        }

        $this->showDeleteConfirm = false;
        $this->moduloToDelete = null;
    }

    public function cancelDelete()
    {
        $this->showDeleteConfirm = false;
        $this->moduloToDelete = null;
    }

    public function closeModal()
    {
        $this->dispatch('close-modal', 'edit-modulo');
        $this->resetEditForm();
    }

    private function resetEditForm()
    {
        $this->selectedModulo = null;
        $this->editingModulo = null;
        $this->nombre = '';
        $this->isCreating = false;
        $this->newModulos = [];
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
            Modulo::whereIn('id', $this->selectedItems)->delete();
            session()->flash('message', count($this->selectedItems) . ' módulo(s) eliminado(s) exitosamente.');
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