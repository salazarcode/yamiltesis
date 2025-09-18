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
                    <h3 class="text-lg font-semibold text-gray-900">Gestión de Trayectos</h3>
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
                                wire:click="createTrayecto"
                                style="background-color: #4F46E5; color: white; padding: 8px 16px; border-radius: 6px; font-size: 14px; font-weight: 500; cursor: pointer;"
                            >
                                + Crear Trayecto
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
                        placeholder="Buscar trayectos..."
                        class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md leading-5 bg-white placeholder-gray-500 focus:outline-none focus:placeholder-gray-400 focus:ring-1 focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                    >
                </div>
            </div>

            <!-- Grid de Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                @forelse($trayectos as $trayecto)
                    <div class="relative bg-white border {{ in_array($trayecto->id, $selectedItems) ? 'border-indigo-500 ring-2 ring-indigo-500' : 'border-gray-200' }} rounded-lg shadow hover:shadow-lg transition-shadow duration-200">
                        @if($selectMode)
                            <!-- Checkbox de selección -->
                            <div class="absolute top-2 left-2 z-10">
                                <input
                                    type="checkbox"
                                    wire:click="toggleItemSelection({{ $trayecto->id }})"
                                    {{ in_array($trayecto->id, $selectedItems) ? 'checked' : '' }}
                                    class="w-5 h-5 text-indigo-600 rounded border-gray-300 focus:ring-indigo-500"
                                >
                            </div>
                        @else
                            <!-- Botón de eliminar -->
                            <div class="absolute top-2 right-2" x-data="{ showTooltip: false }">
                                <button
                                    @mouseenter="showTooltip = true"
                                    @mouseleave="showTooltip = false"
                                    wire:click="confirmDelete({{ $trayecto->id }})"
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
                                    Eliminar trayecto
                                </div>
                            </div>
                        @endif

                        <!-- Card clickeable -->
                        <button
                            @if(!$selectMode)
                                wire:click="selectTrayecto({{ $trayecto->id }})"
                            @endif
                            class="w-full {{ $selectMode ? 'p-6 pt-12' : 'p-6' }} text-left hover:bg-gray-50 transition-colors duration-200 rounded-lg"
                        >
                            <h4 class="text-lg font-medium text-gray-900 mb-2">
                                {{ $trayecto->nombre }}
                            </h4>
                            <p class="text-sm text-gray-500">
                                <i class="fas fa-route mr-1"></i>
                                Trayecto Académico
                            </p>
                            <p class="text-xs text-gray-400 mt-1">
                                <i class="fas fa-calendar-alt mr-1"></i>
                                Creado: {{ $trayecto->created_at->format('d/m/Y') }}
                            </p>
                        </button>
                    </div>
                @empty
                    <div class="col-span-full text-center py-8 text-gray-500">
                        <i class="fas fa-route text-4xl mb-3"></i>
                        <p>No se encontraron trayectos</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Modal de edición/creación -->
    <x-modal name="edit-trayecto" :show="false" focusable maxWidth="2xl">
        <div class="p-6">
            @if($isCreating)
                <h2 class="text-lg font-medium text-gray-900 mb-4">
                    Crear Nuevos Trayectos
                </h2>

                @if (session()->has('error'))
                    <div class="mb-4 px-4 py-2 bg-red-100 border border-red-400 text-red-700 rounded">
                        {{ session('error') }}
                    </div>
                @endif

                <form wire:submit.prevent="saveTrayecto">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Nombre del Trayecto
                                    </th>
                                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Acciones
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($newTrayectos as $index => $trayecto)
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <input
                                                type="text"
                                                wire:model="newTrayectos.{{ $index }}.nombre"
                                                placeholder="Ej: Trayecto I, Trayecto II, etc."
                                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                            />
                                            @error("newTrayectos.$index.nombre")
                                                <span class="text-red-500 text-xs mt-1">{{ $message }}</span>
                                            @enderror
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-center">
                                            @if(count($newTrayectos) > 1)
                                                <button
                                                    type="button"
                                                    wire:click="removeTrayectoRow({{ $index }})"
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
                            wire:click="addTrayectoRow"
                            class="inline-flex items-center px-3 py-2 border border-gray-300 shadow-sm text-sm leading-4 font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                        >
                            <i class="fas fa-plus mr-2"></i>
                            Agregar Fila
                        </button>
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

            @elseif($editingTrayecto)
                <h2 class="text-lg font-medium text-gray-900 mb-4">
                    Editar Trayecto
                </h2>

                <form wire:submit.prevent="saveTrayecto">
                    <div class="mb-4">
                        <x-input-label for="nombre" value="Nombre del trayecto" />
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
    @if($showDeleteConfirm && $trayectoToDelete)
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
                                        ¿Está seguro de que desea eliminar el trayecto "{{ $trayectoToDelete->nombre }}"?
                                        Esta acción no se puede deshacer.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
                        <button
                            type="button"
                            wire:click="deleteTrayecto"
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
                                            @foreach(\App\Models\Trayecto::whereIn('id', $selectedItems)->get() as $item)
                                                <li class="flex items-center">
                                                    <i class="fas fa-route text-gray-400 mr-2"></i>
                                                    {{ $item->nombre }}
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