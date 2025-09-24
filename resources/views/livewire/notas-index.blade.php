<div>
    @if (session()->has('message'))
        <div class="mb-4 px-4 py-2 bg-green-100 border border-green-400 text-green-700 rounded">
            {{ session('message') }}
        </div>
    @endif

    @if (session()->has('error'))
        <div class="mb-4 px-4 py-2 bg-red-100 border border-red-400 text-red-700 rounded">
            {{ session('error') }}
        </div>
    @endif

    <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
        <div class="p-6">
            <!-- Título y búsqueda -->
            <div class="mb-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">Seleccione un Estudiante</h3>
                </div>

                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fas fa-search text-gray-400"></i>
                    </div>
                    <input
                        type="text"
                        wire:model.live="search"
                        placeholder="Buscar estudiantes por nombre o cédula..."
                        class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md leading-5 bg-white placeholder-gray-500 focus:outline-none focus:placeholder-gray-400 focus:ring-1 focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                    >
                </div>
            </div>

            <!-- Grid de Cards de Estudiantes -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                @forelse($estudiantes as $estudiante)
                    <div class="relative bg-white border border-gray-200 rounded-lg shadow hover:shadow-lg transition-shadow duration-200">
                        <!-- Card clickeable -->
                        <button
                            wire:click="selectEstudiante({{ $estudiante->id }})"
                            class="w-full p-6 text-left hover:bg-gray-50 transition-colors duration-200 rounded-lg"
                        >
                            <div class="flex items-center justify-between mb-2">
                                <i class="fas fa-user-graduate text-2xl text-indigo-600"></i>
                            </div>

                            <h4 class="text-lg font-medium text-gray-900 mb-1">
                                {{ $estudiante->nombre }}
                            </h4>

                            <p class="text-sm text-gray-500">
                                <i class="fas fa-id-card mr-1"></i>
                                Cédula: {{ $estudiante->cedula }}
                            </p>

                            <div class="mt-3 pt-3 border-t border-gray-200">
                                <p class="text-xs text-gray-400">
                                    <i class="fas fa-calendar-alt mr-1"></i>
                                    Registrado: {{ $estudiante->created_at->format('d/m/Y') }}
                                </p>
                            </div>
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

    <!-- Modal de Notas -->
    <x-modal name="notas-estudiante" :show="$showModal" focusable maxWidth="2xl">
        <div class="p-6">
            @if($selectedEstudiante)
                <h2 class="text-lg font-medium text-gray-900 mb-4">
                    Gestión de Notas - {{ $selectedEstudiante->nombre }}
                </h2>

                <!-- Pestañas de Trayectos -->
                @if(count($trayectos) > 0)
                    <div class="border-b border-gray-200 mb-4">
                        <nav class="-mb-px flex space-x-4" aria-label="Tabs">
                            @foreach($trayectos as $trayecto)
                                <button
                                    type="button"
                                    wire:click="setActiveTab({{ $trayecto->id }})"
                                    class="py-2 px-1 border-b-2 font-medium text-sm {{ $activeTab === $trayecto->id ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}"
                                >
                                    {{ $trayecto->nombre }}
                                </button>
                            @endforeach
                        </nav>
                    </div>

                    <!-- Contenido de la pestaña activa -->
                    <form wire:submit.prevent="saveNotas">
                        @foreach($trayectos as $trayecto)
                            @if($activeTab === $trayecto->id)
                                <div class="space-y-3">
                                    @foreach($modulos as $modulo)
                                        @if(isset($materiasByTrayectoModulo[$trayecto->id][$modulo->id]))
                                            @php
                                                $moduloKey = $trayecto->id . '_' . $modulo->id . '_notas';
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
                                                        <h3 class="text-md font-semibold text-gray-800">
                                                            {{ $modulo->nombre }}
                                                        </h3>
                                                        <span class="ml-3 text-sm text-gray-500">
                                                            ({{ $materiasByTrayectoModulo[$trayecto->id][$modulo->id]->count() }} materias)
                                                        </span>
                                                    </div>
                                                </button>

                                                @if($isExpanded)
                                                <div class="border-t border-gray-200 p-4">

                                                <div class="overflow-x-auto">
                                                    <table class="min-w-full divide-y divide-gray-200">
                                                        <thead class="bg-white">
                                                            <tr>
                                                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                                    Materia
                                                                </th>
                                                                <th class="px-4 py-2 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                                    Nota (0-20)
                                                                </th>
                                                            </tr>
                                                        </thead>
                                                        <tbody class="bg-white divide-y divide-gray-200">
                                                            @foreach($materiasByTrayectoModulo[$trayecto->id][$modulo->id] as $materia)
                                                                @php
                                                                    $key = $trayecto->id . '_' . $modulo->id . '_' . $materia->id;
                                                                @endphp
                                                                <tr>
                                                                    <td class="px-4 py-3 whitespace-nowrap">
                                                                        <div class="flex items-center">
                                                                            <div>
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
                                                                            </div>
                                                                            @if(isset($notas[$key]) && !$notas[$key]['prelaciones_aprobadas'])
                                                                                <div class="ml-2" x-data="{ showTooltip: false }">
                                                                                    <button
                                                                                        type="button"
                                                                                        @mouseenter="showTooltip = true"
                                                                                        @mouseleave="showTooltip = false"
                                                                                        class="text-yellow-600"
                                                                                    >
                                                                                        <i class="fas fa-exclamation-triangle"></i>
                                                                                    </button>
                                                                                    <div
                                                                                        x-show="showTooltip"
                                                                                        x-transition
                                                                                        class="absolute z-10 mt-2 px-3 py-2 text-sm text-white bg-gray-800 rounded-lg shadow-lg max-w-xs"
                                                                                    >
                                                                                        <p>Debe aprobar primero:</p>
                                                                                        <ul class="mt-1">
                                                                                            @foreach($notas[$key]['prelaciones_pendientes'] as $pendiente)
                                                                                                <li>- {{ $pendiente->nombre }}</li>
                                                                                            @endforeach
                                                                                        </ul>
                                                                                    </div>
                                                                                </div>
                                                                            @endif
                                                                        </div>
                                                                    </td>
                                                                    <td class="px-4 py-3 whitespace-nowrap text-center">
                                                                        <input
                                                                            type="number"
                                                                            step="0.01"
                                                                            min="0"
                                                                            max="20"
                                                                            wire:model="notas.{{ $key }}.valor"
                                                                            class="w-24 text-center rounded-md {{ isset($notas[$key]) && !$notas[$key]['prelaciones_aprobadas'] ? 'border-red-300 bg-red-50 cursor-not-allowed' : 'border-gray-300' }} shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                                                            placeholder="--"
                                                                            @if(isset($notas[$key]) && !$notas[$key]['prelaciones_aprobadas'])
                                                                                disabled
                                                                                title="Debe aprobar primero las materias prelatorias"
                                                                            @endif
                                                                        />
                                                                        @error("notas.$key.valor")
                                                                            <span class="text-red-500 text-xs block mt-1">{{ $message }}</span>
                                                                        @enderror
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
                                </div>
                            @endif
                        @endforeach

                        <div class="flex items-center justify-end mt-6 space-x-2">
                            <x-secondary-button wire:click="closeModal">
                                Cancelar
                            </x-secondary-button>

                            <x-primary-button type="submit">
                                <i class="fas fa-save mr-2"></i>
                                Guardar Todas las Notas
                            </x-primary-button>
                        </div>
                    </form>
                @else
                    <div class="text-center py-8 text-gray-500">
                        <i class="fas fa-info-circle text-3xl mb-3"></i>
                        <p>No hay trayectos configurados en el sistema</p>
                    </div>
                @endif
            @endif
        </div>
    </x-modal>
</div>