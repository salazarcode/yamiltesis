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
                    <h3 class="text-lg font-semibold text-gray-900">Gestión de Estudiantes</h3>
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
                                wire:click="createEstudiante"
                                style="background-color: #4F46E5; color: white; padding: 8px 16px; border-radius: 6px; font-size: 14px; font-weight: 500; cursor: pointer;"
                            >
                                + Crear Estudiante
                            </button>
                        @endif
                    </div>
                </div>

                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fas fa-search text-gray-400"></i>
                    </div>
                    <input
                        type="text"
                        wire:model.live="search"
                        placeholder="Buscar por nombre o cédula..."
                        class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md leading-5 bg-white placeholder-gray-500 focus:outline-none focus:placeholder-gray-400 focus:ring-1 focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                    >
                </div>
            </div>

            <!-- Grid de Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                @forelse($estudiantes as $estudiante)
                    <div class="relative bg-white border {{ in_array($estudiante->id, $selectedItems) ? 'border-indigo-500 ring-2 ring-indigo-500' : 'border-gray-200' }} rounded-lg shadow hover:shadow-lg transition-shadow duration-200">
                        @if($selectMode)
                            <!-- Checkbox de selección -->
                            <div class="absolute top-2 left-2 z-10">
                                <input
                                    type="checkbox"
                                    wire:click="toggleItemSelection({{ $estudiante->id }})"
                                    {{ in_array($estudiante->id, $selectedItems) ? 'checked' : '' }}
                                    class="w-5 h-5 text-indigo-600 rounded border-gray-300 focus:ring-indigo-500"
                                >
                            </div>
                        @else
                            <!-- Botón de eliminar -->
                            <div class="absolute top-2 right-2" x-data="{ showTooltip: false }">
                                <button
                                    @mouseenter="showTooltip = true"
                                    @mouseleave="showTooltip = false"
                                    wire:click="confirmDelete({{ $estudiante->id }})"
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
                                    Eliminar estudiante
                                </div>
                            </div>
                        @endif

                        <!-- Card clickeable -->
                        <button
                            @if(!$selectMode)
                                wire:click="selectEstudiante({{ $estudiante->id }})"
                            @endif
                            class="w-full {{ $selectMode ? 'p-6 pt-12' : 'p-6' }} text-left hover:bg-gray-50 transition-colors duration-200 rounded-lg"
                        >
                            <h4 class="text-lg font-medium text-gray-900 mb-2">
                                {{ $estudiante->nombre }}
                            </h4>
                            <p class="text-sm text-gray-600 mb-1">
                                <i class="fas fa-id-card mr-1"></i>
                                Cédula: {{ $estudiante->cedula }}
                            </p>
                            <p class="text-xs text-gray-500">
                                <i class="fas fa-calendar-alt mr-1"></i>
                                Registrado: {{ $estudiante->created_at->format('d/m/Y') }}
                            </p>
                        </button>
                    </div>
                @empty
                    <div class="col-span-full text-center py-8 text-gray-500">
                        <i class="fas fa-users text-4xl mb-3"></i>
                        <p>No se encontraron estudiantes</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Modal de edición/creación -->
    <x-modal name="edit-estudiante" :show="false" focusable maxWidth="2xl">
        <div class="p-6">
            @if($isCreating)
                <h2 class="text-lg font-medium text-gray-900 mb-4">
                    Crear Nuevos Estudiantes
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

                <form wire:submit.prevent="saveEstudiante">
                    @if($activeTab === 'manual')
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Cédula
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Nombre Completo
                                    </th>
                                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Acciones
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($newEstudiantes as $index => $estudiante)
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <input
                                                type="text"
                                                wire:model="newEstudiantes.{{ $index }}.cedula"
                                                placeholder="Ej: 12345678"
                                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                            />
                                            @error("newEstudiantes.$index.cedula")
                                                <span class="text-red-500 text-xs mt-1">{{ $message }}</span>
                                            @enderror
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <input
                                                type="text"
                                                wire:model="newEstudiantes.{{ $index }}.nombre"
                                                placeholder="Ej: Juan Pérez"
                                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                            />
                                            @error("newEstudiantes.$index.nombre")
                                                <span class="text-red-500 text-xs mt-1">{{ $message }}</span>
                                            @enderror
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-center">
                                            @if(count($newEstudiantes) > 1)
                                                <button
                                                    type="button"
                                                    wire:click="removeEstudianteRow({{ $index }})"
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
                            wire:click="addEstudianteRow"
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
                                    placeholder="12345678,Juan Pérez&#10;87654321,María González&#10;11223344,Carlos Rodríguez&#10;&#10;Formato: cédula[separador]nombre completo"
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
                                            <strong>Formato requerido:</strong>
                                        </p>
                                        <ul class="list-disc list-inside text-sm text-blue-700 mt-1">
                                            <li>Una línea por estudiante</li>
                                            <li>Formato: cédula[separador]nombre completo</li>
                                            <li>Ejemplo con coma: 12345678,Juan Pérez</li>
                                            <li>Ejemplo con punto y coma: 12345678;Juan Pérez</li>
                                            <li>La cédula y el nombre son obligatorios</li>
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

            @elseif($editingEstudiante)
                <h2 class="text-lg font-medium text-gray-900 mb-4">
                    Editar Estudiante
                </h2>

                <form wire:submit.prevent="saveEstudiante">
                    <div class="mb-4">
                        <x-input-label for="cedula" value="Cédula" />
                        <x-text-input
                            id="cedula"
                            type="text"
                            class="mt-1 block w-full"
                            wire:model="cedula"
                            required
                            autofocus
                        />
                        <x-input-error :messages="$errors->get('cedula')" class="mt-2" />
                    </div>

                    <div class="mb-4">
                        <x-input-label for="nombre" value="Nombre completo" />
                        <x-text-input
                            id="nombre"
                            type="text"
                            class="mt-1 block w-full"
                            wire:model="nombre"
                            required
                        />
                        <x-input-error :messages="$errors->get('nombre')" class="mt-2" />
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
    @if($showDeleteConfirm && $estudianteToDelete)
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
                                        ¿Está seguro de que desea eliminar al estudiante "{{ $estudianteToDelete->nombre }}"?
                                        Esta acción no se puede deshacer.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
                        <button
                            type="button"
                            wire:click="deleteEstudiante"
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
                                            @foreach(\App\Models\Estudiante::whereIn('id', $selectedItems)->get() as $item)
                                                <li class="flex items-center">
                                                    <i class="fas fa-user text-gray-400 mr-2"></i>
                                                    {{ $item->nombre }} ({{ $item->cedula }})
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