<div>
    @if (session()->has('message'))
        <div class="mb-4 px-4 py-2 bg-green-100 border border-green-400 text-green-700 rounded">
            {{ session('message') }}
        </div>
    @endif

    <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
        <div class="p-6">
            <!-- Título y botón crear -->
            <div class="mb-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">Gestión de Materias</h3>
                    <div class="flex gap-2">
                        @if(count($selectedItems) > 0)
                            <button
                                wire:click="confirmBulkDelete"
                                style="background-color: #DC2626; color: white; padding: 8px 16px; border-radius: 6px; font-size: 14px; font-weight: 500; cursor: pointer;"
                            >
                                <i class="fas fa-trash-alt mr-2"></i>
                                Eliminar ({{ count($selectedItems) }})
                            </button>
                        @endif

                        <button
                            wire:click="createMateria"
                            style="background-color: #4F46E5; color: white; padding: 8px 16px; border-radius: 6px; font-size: 14px; font-weight: 500; cursor: pointer;"
                        >
                            + Crear Materia
                        </button>
                    </div>
                </div>

            </div>

            <!-- Pestañas de Trayectos -->
            @if(count($trayectos) > 0)
                <div class="border-b border-gray-200 mb-4">
                    <nav class="-mb-px flex space-x-4" aria-label="Tabs">
                        @foreach($trayectos as $trayecto)
                            <button
                                type="button"
                                wire:click="setActiveTabTrayecto({{ $trayecto->id }})"
                                class="py-2 px-1 border-b-2 font-medium text-sm {{ $activeTabTrayecto === $trayecto->id ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}"
                            >
                                {{ $trayecto->nombre }}
                            </button>
                        @endforeach
                    </nav>
                </div>

                <!-- Contenido de la pestaña activa -->
                @foreach($trayectos as $trayecto)
                    @if($activeTabTrayecto === $trayecto->id)
                        <div class="space-y-4">
                            @foreach($modulos as $modulo)
                                @if(isset($materiasByTrayectoModulo[$trayecto->id][$modulo->id]))
                                    @php
                                        $moduloKey = $trayecto->id . '_' . $modulo->id . '_main';
                                        $isExpanded = in_array($moduloKey, $expandedModules);
                                    @endphp
                                    <!-- Acordeón de Módulo -->
                                    <div class="bg-white border border-gray-200 rounded-lg shadow-sm">
                                        <button
                                            type="button"
                                            wire:click="toggleModuleExpansion('{{ $moduloKey }}')"
                                            class="w-full px-4 py-3 text-left flex items-center justify-between hover:bg-gray-50 transition-colors duration-150"
                                        >
                                            <div class="flex items-center">
                                                <i class="fas {{ $isExpanded ? 'fa-chevron-down' : 'fa-chevron-right' }} mr-3 text-gray-500 text-sm"></i>
                                                <i class="fas fa-layer-group mr-2 text-indigo-600"></i>
                                                <h3 class="text-lg font-semibold text-gray-800">
                                                    {{ $modulo->nombre }}
                                                </h3>
                                                <span class="ml-3 text-sm text-gray-500">
                                                    ({{ $materiasByTrayectoModulo[$trayecto->id][$modulo->id]->count() }} materias)
                                                </span>
                                            </div>
                                        </button>

                                        @if($isExpanded)
                                            <div class="border-t border-gray-200 p-4">

                                        <!-- Tabla de Materias -->
                                        <div class="overflow-x-auto">
                                            <table class="min-w-full divide-y divide-gray-200">
                                                <thead class="bg-gray-100">
                                                    <tr>
                                                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider w-10">
                                                            <input
                                                                type="checkbox"
                                                                wire:click="toggleAllInModule({{ $trayecto->id }}, {{ $modulo->id }})"
                                                                class="w-4 h-4 text-indigo-600 rounded border-gray-300 focus:ring-indigo-500"
                                                            >
                                                        </th>
                                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                            Nombre de la Materia
                                                        </th>
                                                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider w-20">
                                                            Acciones
                                                        </th>
                                                    </tr>
                                                </thead>
                                                <tbody class="bg-white divide-y divide-gray-200">
                                                    @foreach($materiasByTrayectoModulo[$trayecto->id][$modulo->id] as $materia)
                                                        <tr class="{{ in_array($materia->id, $selectedItems) ? 'bg-indigo-50' : 'hover:bg-gray-50' }} transition-colors duration-150">
                                                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                                                <input
                                                                    type="checkbox"
                                                                    wire:click="toggleItemSelection({{ $materia->id }})"
                                                                    {{ in_array($materia->id, $selectedItems) ? 'checked' : '' }}
                                                                    class="w-4 h-4 text-indigo-600 rounded border-gray-300 focus:ring-indigo-500"
                                                                >
                                                            </td>
                                                            <td class="px-6 py-4 whitespace-nowrap">
                                                                <button
                                                                    wire:click="selectMateria({{ $materia->id }})"
                                                                    class="text-left w-full hover:text-indigo-600 cursor-pointer"
                                                                >
                                                                    <div class="text-sm font-medium text-gray-900">
                                                                        {{ $materia->nombre }}
                                                                    </div>
                                                                    @if($materia->materiasRequisito && $materia->materiasRequisito->count() > 0)
                                                                        <div class="mt-1">
                                                                            @foreach($materia->materiasRequisito as $requisito)
                                                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 mr-1">
                                                                                    {{ $requisito->nombre }}
                                                                                </span>
                                                                            @endforeach
                                                                        </div>
                                                                    @endif
                                                                    <div class="text-xs text-gray-400 mt-1">
                                                                        <i class="fas fa-calendar-alt mr-1"></i>
                                                                        {{ $materia->created_at->format('d/m/Y') }}
                                                                    </div>
                                                                </button>
                                                            </td>
                                                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                                                <button
                                                                    wire:click="confirmDelete({{ $materia->id }})"
                                                                    class="text-gray-400 hover:text-red-600 transition-colors duration-200"
                                                                    title="Eliminar materia"
                                                                >
                                                                    <i class="fas fa-trash-alt"></i>
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            @endforeach

                            @if(!isset($materiasByTrayectoModulo[$trayecto->id]) || empty($materiasByTrayectoModulo[$trayecto->id]))
                                <div class="text-center py-8 text-gray-500">
                                    <i class="fas fa-inbox text-4xl mb-3"></i>
                                    <p>No hay materias registradas en este trayecto</p>
                                </div>
                            @endif
                        </div>
                    @endif
                @endforeach
            @else
                <div class="text-center py-8 text-gray-500">
                    <i class="fas fa-info-circle text-4xl mb-3"></i>
                    <p>No hay trayectos configurados en el sistema</p>
                </div>
            @endif
        </div>
    </div>

    <!-- Modal de edición/creación -->
    <x-modal name="edit-materia" :show="false" focusable maxWidth="2xl">
        <div class="p-6">
            @if($isCreating)
                <h2 class="text-lg font-medium text-gray-900 mb-4">
                    Crear Nueva Materia
                </h2>

                @if (session()->has('error'))
                    <div class="mb-4 px-4 py-2 bg-red-100 border border-red-400 text-red-700 rounded">
                        {{ session('error') }}
                    </div>
                @endif

                <form wire:submit.prevent="saveMateria">
                    <!-- Formulario de creación para una sola materia -->
                    <div class="space-y-4">
                        <div>
                            <x-input-label for="nombre_nueva" value="Nombre de la Materia" />
                            <x-text-input
                                id="nombre_nueva"
                                type="text"
                                wire:model="newMaterias.0.nombre"
                                placeholder="Ej: Matemáticas I, Física General, etc."
                                class="mt-1 block w-full"
                                required
                                autofocus
                            />
                            @error("newMaterias.0.nombre")
                                <x-input-error :messages="$message" class="mt-2" />
                            @enderror
                        </div>

                        <div>
                            <x-input-label for="trayecto_nueva" value="Trayecto" />
                            <select
                                id="trayecto_nueva"
                                wire:model="newMaterias.0.trayecto_id"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                required
                            >
                                <option value="">Seleccione un trayecto</option>
                                @foreach($trayectos as $trayecto)
                                    <option value="{{ $trayecto->id }}">{{ $trayecto->nombre }}</option>
                                @endforeach
                            </select>
                            @error("newMaterias.0.trayecto_id")
                                <x-input-error :messages="$message" class="mt-2" />
                            @enderror
                        </div>

                        <div>
                            <x-input-label for="modulo_nueva" value="Módulo" />
                            <select
                                id="modulo_nueva"
                                wire:model="newMaterias.0.modulo_id"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                required
                            >
                                <option value="">Seleccione un módulo</option>
                                @foreach($modulos as $modulo)
                                    <option value="{{ $modulo->id }}">{{ $modulo->nombre }}</option>
                                @endforeach
                            </select>
                            @error("newMaterias.0.modulo_id")
                                <x-input-error :messages="$message" class="mt-2" />
                            @enderror
                        </div>
                    </div>

                    <!-- Sección de Prelaciones -->
                    <div class="mt-6">
                            <x-input-label value="Materias Prelatorias (Requisitos)" class="mb-2" />

                            <!-- Pestañas de Trayectos para Prelaciones -->
                            @if(count($trayectos) > 0)
                                <div class="border-b border-gray-200 mb-3">
                                    <nav class="-mb-px flex space-x-4" aria-label="Tabs">
                                        @foreach($trayectos as $trayecto)
                                            @php
                                                $count = 0;
                                                if (isset($newMaterias[0]['prelaciones'])) {
                                                    $count = $materiasPrelatorias->where('trayecto_id', $trayecto->id)
                                                        ->filter(function($m) use ($newMaterias) {
                                                            return in_array($m->id, $newMaterias[0]['prelaciones']);
                                                        })->count();
                                                }
                                            @endphp
                                            <button
                                                type="button"
                                                wire:click="$set('activeTabPrelaciones', {{ $trayecto->id }})"
                                                class="py-2 px-1 border-b-2 font-medium text-sm {{ $activeTabPrelaciones === $trayecto->id ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}"
                                            >
                                                {{ $trayecto->nombre }}
                                                @if($count > 0)
                                                    <span class="ml-2 px-2 py-0.5 text-xs rounded-full bg-indigo-100 text-indigo-600">{{ $count }}</span>
                                                @endif
                                            </button>
                                        @endforeach
                                    </nav>
                                </div>
                            @endif

                            <div class="bg-gray-50 border border-gray-200 rounded-lg p-4 max-h-96 overflow-y-auto">
                                @php
                                    $materiasPorTrayectoModulo = $this->getMateriasPorTrayectoModulo();
                                @endphp
                                @foreach($trayectos as $trayecto)
                                    @if($activeTabPrelaciones === $trayecto->id)
                                        @if(isset($materiasPorTrayectoModulo[$trayecto->id]) && count($materiasPorTrayectoModulo[$trayecto->id]) > 0)
                                            <div class="space-y-3">
                                                @foreach($modulos as $modulo)
                                                    @if(isset($materiasPorTrayectoModulo[$trayecto->id][$modulo->id]))
                                                        @php
                                                            $moduloKey = $trayecto->id . '_' . $modulo->id . '_prelaciones_new';
                                                            $isExpanded = in_array($moduloKey, $expandedModules);
                                                        @endphp
                                                        <div class="border border-gray-300 rounded-lg bg-white">
                                                            <button
                                                                type="button"
                                                                wire:click="toggleModuleExpansion('{{ $moduloKey }}')"
                                                                class="w-full px-4 py-2 text-left flex items-center justify-between hover:bg-gray-50"
                                                            >
                                                                <span class="flex items-center">
                                                                    <i class="fas {{ $isExpanded ? 'fa-chevron-down' : 'fa-chevron-right' }} mr-2 text-gray-500"></i>
                                                                    <span class="font-medium text-gray-800">{{ $modulo->nombre }}</span>
                                                                </span>
                                                            </button>
                                                            @if($isExpanded)
                                                                <div class="px-4 py-3 border-t border-gray-200">
                                                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                                                                        @foreach($materiasPorTrayectoModulo[$trayecto->id][$modulo->id] as $materia)
                                                                            @php
                                                                                $isSelected = isset($newMaterias[0]['prelaciones']) && in_array($materia->id, $newMaterias[0]['prelaciones']);
                                                                            @endphp
                                                                            <label class="flex items-center space-x-2 p-1 rounded {{ $isSelected ? 'bg-blue-50' : '' }}">
                                                                                <input
                                                                                    type="checkbox"
                                                                                    wire:click="togglePrelacionForNewMateria(0, {{ $materia->id }})"
                                                                                    {{ $isSelected ? 'checked' : '' }}
                                                                                    class="rounded border-gray-300 text-indigo-600"
                                                                                >
                                                                                <span class="text-sm {{ $isSelected ? 'font-semibold text-blue-900' : 'text-gray-700' }}">
                                                                                    {{ $materia->nombre }}
                                                                                </span>
                                                                            </label>
                                                                        @endforeach
                                                                    </div>
                                                                </div>
                                                            @endif
                                                        </div>
                                                    @endif
                                                @endforeach
                                            </div>
                                        @else
                                            <p class="text-sm text-gray-500">No hay materias en este trayecto</p>
                                        @endif
                                    @endif
                                @endforeach
                            </div>
                        </div>


                    <div class="flex items-center justify-end mt-6 space-x-2">
                        <x-secondary-button wire:click="closeModal">
                            Cancelar
                        </x-secondary-button>

                        <x-primary-button type="submit">
                            <i class="fas fa-save mr-2"></i>
                            Guardar Todo
                        </x-primary-button>
                    </div>
                </form>

            @elseif($editingMateria)
                <h2 class="text-lg font-medium text-gray-900 mb-4">
                    Editar Materia
                </h2>

                <form wire:submit.prevent="saveMateria">
                    <div class="mb-4">
                        <x-input-label for="nombre" value="Nombre de la materia" />
                        <x-text-input
                            id="nombre"
                            type="text"
                            class="mt-1 block w-full"
                            wire:model="nombre"
                            required
                            autofocus
                        />
                        <x-input-error :messages="$errors->get('nombre')" class="mt-2" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <x-input-label for="trayecto_id" value="Trayecto" />
                            <select
                                id="trayecto_id"
                                wire:model="trayecto_id"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                required
                            >
                                <option value="">Seleccione un trayecto</option>
                                @foreach($trayectos as $trayecto)
                                    <option value="{{ $trayecto->id }}">{{ $trayecto->nombre }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('trayecto_id')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="modulo_id" value="Módulo" />
                            <select
                                id="modulo_id"
                                wire:model="modulo_id"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                required
                            >
                                <option value="">Seleccione un módulo</option>
                                @foreach($modulos as $modulo)
                                    <option value="{{ $modulo->id }}">{{ $modulo->nombre }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('modulo_id')" class="mt-2" />
                        </div>
                    </div>

                    <!-- Sección de Prelaciones -->
                    <div class="mb-4">
                        <x-input-label value="Materias Prelatorias (Requisitos)" class="mb-2" />

                        <!-- Pestañas de Trayectos para Prelaciones -->
                        @if(count($trayectos) > 0)
                            <div class="border-b border-gray-200 mb-3">
                                <nav class="-mb-px flex space-x-4" aria-label="Tabs">
                                    @foreach($trayectos as $trayecto)
                                        @php
                                            $count = $this->getPrelacionesCountByTrayecto($trayecto->id);
                                        @endphp
                                        <button
                                            type="button"
                                            wire:click="$set('activeTabPrelaciones', {{ $trayecto->id }})"
                                            class="py-2 px-1 border-b-2 font-medium text-sm {{ $activeTabPrelaciones === $trayecto->id ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}"
                                        >
                                            {{ $trayecto->nombre }}
                                            @if($count > 0)
                                                <span class="ml-2 px-2 py-0.5 text-xs rounded-full bg-indigo-100 text-indigo-600">{{ $count }}</span>
                                            @endif
                                        </button>
                                    @endforeach
                                </nav>
                            </div>
                        @endif

                        <div class="bg-gray-50 border border-gray-200 rounded-lg p-4 max-h-96 overflow-y-auto">
                            @php
                                $materiasPorTrayectoModulo = $this->getMateriasPorTrayectoModulo();
                            @endphp
                            @foreach($trayectos as $trayecto)
                                @if($activeTabPrelaciones === $trayecto->id)
                                    @if(isset($materiasPorTrayectoModulo[$trayecto->id]) && count($materiasPorTrayectoModulo[$trayecto->id]) > 0)
                                        <div class="space-y-3">
                                            @foreach($modulos as $modulo)
                                                @if(isset($materiasPorTrayectoModulo[$trayecto->id][$modulo->id]))
                                                    @php
                                                        $moduloKey = $trayecto->id . '_' . $modulo->id . '_prelaciones';
                                                        $isExpanded = in_array($moduloKey, $expandedModules);
                                                        $countModulo = $this->getPrelacionesCountByModulo($trayecto->id, $modulo->id);
                                                    @endphp
                                                    <div class="border border-gray-300 rounded-lg bg-white">
                                                        <button
                                                            type="button"
                                                            wire:click="toggleModuleExpansion('{{ $moduloKey }}')"
                                                            class="w-full px-4 py-2 text-left flex items-center justify-between hover:bg-gray-50"
                                                        >
                                                            <span class="flex items-center">
                                                                <i class="fas {{ $isExpanded ? 'fa-chevron-down' : 'fa-chevron-right' }} mr-2 text-gray-500"></i>
                                                                <span class="font-medium text-gray-800">{{ $modulo->nombre }}</span>
                                                                @if($countModulo > 0)
                                                                    <span class="ml-2 px-2 py-0.5 text-xs rounded-full bg-blue-100 text-blue-600">{{ $countModulo }}</span>
                                                                @endif
                                                            </span>
                                                        </button>
                                                        @if($isExpanded)
                                                            <div class="px-4 py-3 border-t border-gray-200">
                                                                <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                                                                    @foreach($materiasPorTrayectoModulo[$trayecto->id][$modulo->id] as $materia)
                                                                        <label class="flex items-center space-x-2 p-1 rounded {{ in_array($materia->id, $prelacionesTemporales) ? 'bg-blue-50' : '' }}">
                                                                            <input
                                                                                type="checkbox"
                                                                                wire:click="togglePrelacion({{ $materia->id }})"
                                                                                {{ in_array($materia->id, $prelacionesTemporales) ? 'checked' : '' }}
                                                                                class="rounded border-gray-300 text-indigo-600"
                                                                            >
                                                                            <span class="text-sm {{ in_array($materia->id, $prelacionesTemporales) ? 'font-semibold text-blue-900' : 'text-gray-700' }}">
                                                                                {{ $materia->nombre }}
                                                                            </span>
                                                                        </label>
                                                                    @endforeach
                                                                </div>
                                                            </div>
                                                        @endif
                                                    </div>
                                                @endif
                                            @endforeach
                                        </div>
                                    @else
                                        <p class="text-sm text-gray-500">No hay materias en este trayecto</p>
                                    @endif
                                @endif
                            @endforeach
                        </div>
                        @if(count($prelacionesTemporales) > 0)
                            <div class="mt-2">
                                <span class="text-sm text-gray-600">
                                    Prelaciones seleccionadas: {{ count($prelacionesTemporales) }}
                                </span>
                            </div>
                        @endif
                    </div>

                    <div class="flex items-center justify-end mt-6 space-x-2">
                        <x-secondary-button wire:click="closeModal">
                            Cancelar
                        </x-secondary-button>

                        <x-primary-button type="submit">
                            <i class="fas fa-save mr-2"></i>
                            Guardar
                        </x-primary-button>
                    </div>
                </form>
            @endif
        </div>
    </x-modal>

    <!-- Modal de confirmación de eliminación -->
    @if($showDeleteConfirm && $materiaToDelete)
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity z-40"></div>
        <div class="fixed inset-0 z-50 overflow-y-auto">
            <div class="flex min-h-full items-center justify-center p-4 text-center">
                <div class="relative transform overflow-hidden rounded-lg bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg">
                    <div class="bg-white px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
                        <div class="sm:flex sm:items-start">
                            <div class="mx-auto flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-full bg-red-100 sm:mx-0 sm:h-10 sm:w-10">
                                <i class="fas fa-exclamation-triangle text-red-600"></i>
                            </div>
                            <div class="mt-3 text-center sm:ml-4 sm:mt-0 sm:text-left">
                                <h3 class="text-base font-semibold leading-6 text-gray-900">
                                    Confirmar eliminación
                                </h3>
                                <div class="mt-2">
                                    <p class="text-sm text-gray-500">
                                        ¿Está seguro de que desea eliminar la materia "{{ $materiaToDelete->nombre }}"?
                                        Esta acción no se puede deshacer.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
                        <button
                            type="button"
                            wire:click="deleteMateria"
                            class="inline-flex w-full justify-center rounded-md bg-red-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-red-500 sm:ml-3 sm:w-auto"
                        >
                            Eliminar
                        </button>
                        <button
                            type="button"
                            wire:click="cancelDelete"
                            class="mt-3 inline-flex w-full justify-center rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 sm:mt-0 sm:w-auto"
                        >
                            Cancelar
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal de confirmación de eliminación múltiple -->
    @if($showBulkDeleteConfirm)
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity z-40"></div>
        <div class="fixed inset-0 z-50 overflow-y-auto">
            <div class="flex min-h-full items-center justify-center p-4 text-center">
                <div class="relative transform overflow-hidden rounded-lg bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg">
                    <div class="bg-white px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
                        <div class="sm:flex sm:items-start">
                            <div class="mx-auto flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-full bg-red-100 sm:mx-0 sm:h-10 sm:w-10">
                                <i class="fas fa-exclamation-triangle text-red-600"></i>
                            </div>
                            <div class="mt-3 text-center sm:ml-4 sm:mt-0 sm:text-left">
                                <h3 class="text-base font-semibold leading-6 text-gray-900">
                                    Confirmar eliminación múltiple
                                </h3>
                                <div class="mt-2">
                                    <p class="text-sm text-gray-500 mb-3">
                                        ¿Está seguro de que desea eliminar los siguientes {{ count($selectedItems) }} elementos?
                                    </p>
                                    <div class="max-h-40 overflow-y-auto border border-gray-200 rounded p-2">
                                        <ul class="text-sm text-gray-600 space-y-1">
                                            @foreach(\App\Models\Materia::whereIn('id', $selectedItems)->get() as $item)
                                                <li class="flex items-center">
                                                    <i class="fas fa-book text-gray-400 mr-2"></i>
                                                    {{ $item->nombre }} ({{ $item->trayecto->nombre }} - {{ $item->modulo->nombre }})
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                    <p class="text-sm text-red-600 mt-3">
                                        Esta acción no se puede deshacer.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
                        <button
                            type="button"
                            wire:click="bulkDelete"
                            class="inline-flex w-full justify-center rounded-md bg-red-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-red-500 sm:ml-3 sm:w-auto"
                        >
                            Eliminar todos
                        </button>
                        <button
                            type="button"
                            wire:click="cancelBulkDelete"
                            class="mt-3 inline-flex w-full justify-center rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 sm:mt-0 sm:w-auto"
                        >
                            Cancelar
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>