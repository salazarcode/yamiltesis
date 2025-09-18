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
                        <button
                            wire:click="toggleSelectMode"
                            style="background-color: {{ $selectMode ? '#EF4444' : '#6B7280' }}; color: white; padding: 8px 16px; border-radius: 6px; font-size: 14px; font-weight: 500; cursor: pointer;"
                        >
                            <i class="fas {{ $selectMode ? 'fa-check-square' : 'fa-square' }} mr-2"></i>
                            {{ $selectMode ? 'Cancelar selección' : 'Seleccionar varios' }}
                        </button>

                        @if($selectMode && count($selectedItems) > 0)
                            <button
                                wire:click="confirmBulkDelete"
                                style="background-color: #DC2626; color: white; padding: 8px 16px; border-radius: 6px; font-size: 14px; font-weight: 500; cursor: pointer;"
                            >
                                <i class="fas fa-trash-alt mr-2"></i>
                                Eliminar ({{ count($selectedItems) }})
                            </button>
                        @endif

                        @if(!$selectMode)
                            <button
                                wire:click="createMateria"
                                style="background-color: #4F46E5; color: white; padding: 8px 16px; border-radius: 6px; font-size: 14px; font-weight: 500; cursor: pointer;"
                            >
                                + Crear Materia
                            </button>
                        @endif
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
                        <div class="space-y-6">
                            @foreach($modulos as $modulo)
                                @if(isset($materiasByTrayectoModulo[$trayecto->id][$modulo->id]))
                                    <!-- Card de Módulo -->
                                    <div class="bg-gray-50 border border-gray-200 rounded-lg p-4">
                                        <h3 class="text-lg font-semibold text-gray-800 mb-4">
                                            <i class="fas fa-layer-group mr-2 text-indigo-600"></i>
                                            {{ $modulo->nombre }}
                                        </h3>

                                        <!-- Grid de Materias -->
                                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                                            @foreach($materiasByTrayectoModulo[$trayecto->id][$modulo->id] as $materia)
                                                <div class="relative bg-white border {{ in_array($materia->id, $selectedItems) ? 'border-indigo-500 ring-2 ring-indigo-500' : 'border-gray-200' }} rounded-lg shadow hover:shadow-lg transition-shadow duration-200">
                                                    @if($selectMode)
                                                        <!-- Checkbox de selección -->
                                                        <div class="absolute top-2 left-2 z-10">
                                                            <input
                                                                type="checkbox"
                                                                wire:click="toggleItemSelection({{ $materia->id }})"
                                                                {{ in_array($materia->id, $selectedItems) ? 'checked' : '' }}
                                                                class="w-5 h-5 text-indigo-600 rounded border-gray-300 focus:ring-indigo-500"
                                                            >
                                                        </div>
                                                    @else
                                                        <!-- Botón de eliminar -->
                                                        <div class="absolute top-2 right-2" x-data="{ showTooltip: false }">
                                                            <button
                                                                @mouseenter="showTooltip = true"
                                                                @mouseleave="showTooltip = false"
                                                                wire:click="confirmDelete({{ $materia->id }})"
                                                                class="p-2 text-gray-400 hover:text-red-600 transition-colors duration-200"
                                                            >
                                                                <i class="fas fa-trash-alt"></i>
                                                            </button>

                                                            <!-- Tooltip -->
                                                            <div
                                                                x-show="showTooltip"
                                                                x-transition:enter="transition ease-out duration-200"
                                                                x-transition:enter-start="opacity-0 transform scale-90"
                                                                x-transition:enter-end="opacity-100 transform scale-100"
                                                                class="absolute right-0 top-full mt-1 px-2 py-1 text-xs text-white bg-gray-700 rounded whitespace-nowrap z-10"
                                                            >
                                                                Eliminar materia
                                                            </div>
                                                        </div>
                                                    @endif

                                                    <!-- Card clickeable -->
                                                    <button
                                                        @if(!$selectMode)
                                                            wire:click="selectMateria({{ $materia->id }})"
                                                        @endif
                                                        class="w-full {{ $selectMode ? 'p-4 pt-10' : 'p-4' }} text-left hover:bg-gray-50 transition-colors duration-200 rounded-lg"
                                                    >
                                                        <h4 class="text-md font-medium text-gray-900 mb-2">
                                                            {{ $materia->nombre }}
                                                        </h4>
                                                        <p class="text-xs text-gray-400">
                                                            <i class="fas fa-calendar-alt mr-1"></i>
                                                            {{ $materia->created_at->format('d/m/Y') }}
                                                        </p>
                                                    </button>
                                                </div>
                                            @endforeach
                                        </div>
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
                    Crear Nuevas Materias
                </h2>

                @if (session()->has('error'))
                    <div class="mb-4 px-4 py-2 bg-red-100 border border-red-400 text-red-700 rounded">
                        {{ session('error') }}
                    </div>
                @endif

                @if (session()->has('csv_success'))
                    <div class="mb-4 px-4 py-2 bg-green-100 border border-green-400 text-green-700 rounded">
                        {{ session('csv_success') }}
                    </div>
                @endif

                @if (session()->has('csv_error'))
                    <div class="mb-4 px-4 py-2 bg-red-100 border border-red-400 text-red-700 rounded">
                        {{ session('csv_error') }}
                    </div>
                @endif

                <!-- Pestañas -->
                <div class="border-b border-gray-200 mb-4">
                    <nav class="-mb-px flex space-x-8" aria-label="Tabs">
                        <button
                            type="button"
                            wire:click="$set('activeTab', 'manual')"
                            class="py-2 px-1 border-b-2 font-medium text-sm {{ $activeTab === 'manual' ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}"
                        >
                            <i class="fas fa-edit mr-2"></i>
                            Entrada Manual
                        </button>
                        <button
                            type="button"
                            wire:click="$set('activeTab', 'csv')"
                            class="py-2 px-1 border-b-2 font-medium text-sm {{ $activeTab === 'csv' ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}"
                        >
                            <i class="fas fa-file-csv mr-2"></i>
                            Importar CSV
                        </button>
                    </nav>
                </div>

                <form wire:submit.prevent="saveMateria">
                    @if($activeTab === 'manual')
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Nombre de la Materia
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Trayecto
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Módulo
                                    </th>
                                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Acciones
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($newMaterias as $index => $materia)
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <input
                                                type="text"
                                                wire:model="newMaterias.{{ $index }}.nombre"
                                                placeholder="Ej: Matemáticas, Física, etc."
                                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                            />
                                            @error("newMaterias.$index.nombre")
                                                <span class="text-red-500 text-xs mt-1">{{ $message }}</span>
                                            @enderror
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <select
                                                wire:model="newMaterias.{{ $index }}.trayecto_id"
                                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                            >
                                                <option value="">Seleccione...</option>
                                                @foreach($trayectos as $trayecto)
                                                    <option value="{{ $trayecto->id }}">{{ $trayecto->nombre }}</option>
                                                @endforeach
                                            </select>
                                            @error("newMaterias.$index.trayecto_id")
                                                <span class="text-red-500 text-xs mt-1">{{ $message }}</span>
                                            @enderror
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <select
                                                wire:model="newMaterias.{{ $index }}.modulo_id"
                                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                            >
                                                <option value="">Seleccione...</option>
                                                @foreach($modulos as $modulo)
                                                    <option value="{{ $modulo->id }}">{{ $modulo->nombre }}</option>
                                                @endforeach
                                            </select>
                                            @error("newMaterias.$index.modulo_id")
                                                <span class="text-red-500 text-xs mt-1">{{ $message }}</span>
                                            @enderror
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-center">
                                            @if(count($newMaterias) > 1)
                                                <button
                                                    type="button"
                                                    wire:click="removeMateriaRow({{ $index }})"
                                                    class="text-red-600 hover:text-red-900"
                                                    title="Eliminar fila"
                                                >
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            </table>
                        </div>

                        <div class="mt-4">
                            <button
                                type="button"
                                wire:click="addMateriaRow"
                                class="inline-flex items-center px-3 py-2 border border-gray-300 shadow-sm text-sm leading-4 font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                            >
                                <i class="fas fa-plus mr-2"></i>
                                Agregar Fila
                            </button>
                        </div>

                    @elseif($activeTab === 'csv')
                        <div class="space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-4">
                                <div class="md:col-span-3">
                                    <label for="csv-content" class="block text-sm font-medium text-gray-700 mb-2">
                                        Pegue aquí el contenido CSV
                                    </label>
                                </div>
                                <div>
                                    <label for="csv-separator" class="block text-sm font-medium text-gray-700 mb-2">
                                        Separador de columnas
                                    </label>
                                    <select
                                        id="csv-separator"
                                        wire:model="csvSeparator"
                                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                    >
                                        <option value=",">Coma (,)</option>
                                        <option value=";">Punto y coma (;)</option>
                                        <option value="	">Tabulación (Tab)</option>
                                        <option value="|">Barra vertical (|)</option>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <textarea
                                    id="csv-content"
                                    wire:model="csvContent"
                                    rows="10"
                                    placeholder="Matemáticas,Trayecto I,Módulo 1&#10;Física,Trayecto I,Módulo 1&#10;Química,Trayecto II,Módulo 2&#10;&#10;Formato: nombre_materia[separador]nombre_trayecto[separador]nombre_módulo"
                                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                ></textarea>
                            </div>

                            <div class="bg-blue-50 border-l-4 border-blue-400 p-4">
                                <div class="flex">
                                    <div class="flex-shrink-0">
                                        <i class="fas fa-info-circle text-blue-400"></i>
                                    </div>
                                    <div class="ml-3">
                                        <p class="text-sm text-blue-700">
                                            <strong>Formato aceptado:</strong>
                                        </p>
                                        <ul class="list-disc list-inside text-sm text-blue-700 mt-1">
                                            <li>Una materia por línea</li>
                                            <li>Formato: nombre_materia[separador]nombre_trayecto[separador]nombre_módulo</li>
                                            <li>Ejemplo con coma: Matemáticas,Trayecto I,Módulo 1</li>
                                            <li>Ejemplo con punto y coma: Matemáticas;Trayecto I;Módulo 1</li>
                                            <li>Los nombres de trayecto y módulo deben coincidir exactamente con los registrados</li>
                                            <li>Si solo proporciona el nombre de la materia, deberá asignar trayecto y módulo manualmente</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <button
                                    type="button"
                                    wire:click="processCsv"
                                    class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                                >
                                    <i class="fas fa-cogs mr-2"></i>
                                    Procesar CSV
                                </button>
                            </div>
                        </div>
                    @endif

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