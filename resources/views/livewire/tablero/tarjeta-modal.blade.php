{{--
    Modal Livewire anidado (hijo de App\Livewire\Tablero\Index) —
    crear/editar una tarjeta (admin) o solo verla (empleado asignado, ver
    $puedeEditar). Mismo footgun de siempre: quien abre este componente debe
    tenerlo DENTRO de su propio <div> raíz.
--}}
<div
    x-data
    x-on:keydown.escape.window="$wire.cerrar()"
    wire:click.self="cerrar"
    class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-gray-900/40 backdrop-blur-sm px-4 py-10"
>
    <div class="w-full max-w-4xl rounded-3xl bg-white p-8 shadow-xl dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
        <div class="flex items-start justify-between gap-4">
            <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100">{{ $esNueva ? 'Nueva tarjeta' : 'Editar tarjeta' }}</h2>
            <div class="flex items-center gap-3">
                @if ($puedeEditar && ! $esNueva)
                    <div x-data="{ open: false }" class="relative">
                        <button type="button" x-on:click="open = ! open" class="shrink-0 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200" aria-label="Más opciones">
                            <x-icon name="dots" class="h-5 w-5" />
                        </button>
                        <div x-show="open" x-on:click.outside="open = false" x-cloak class="absolute right-0 z-10 mt-2 w-44 rounded-xl bg-white dark:bg-gray-900 shadow-lg ring-1 ring-black/5 dark:ring-white/10 py-1 text-sm">
                            <button type="button" wire:click="$dispatch('archivar-tarjeta-solicitada', { cardId: {{ $cardId }} })" x-on:click="open = false" class="block w-full px-4 py-2 text-left text-gray-600 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800">Archivar tarjeta</button>
                            <button type="button" wire:click="$dispatch('eliminar-tarjeta-solicitada', { cardId: {{ $cardId }} })" x-on:click="open = false" class="block w-full px-4 py-2 text-left text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/10">Eliminar tarjeta</button>
                        </div>
                    </div>
                @endif
                <button type="button" wire:click="cerrar" class="shrink-0 text-primary-500 hover:text-primary-600 dark:text-primary-400 dark:hover:text-primary-300" aria-label="Cerrar">
                    <x-icon name="x" class="h-6 w-6" />
                </button>
            </div>
        </div>

        <form wire:submit="guardar" class="mt-6 grid grid-cols-1 lg:grid-cols-3 gap-6 max-h-[75vh] overflow-y-auto pr-1">
            {{-- Columna principal --}}
            <div class="lg:col-span-2 space-y-5">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Título</label>
                    <input type="text" wire:model="title" @disabled(! $puedeEditar) class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500 disabled:opacity-100 disabled:bg-gray-50 dark:disabled:bg-gray-900">
                    @error('title') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div wire:key="descripcion-section">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Descripción</label>
                        @if ($puedeEditar && ! $editandoDescripcion)
                            <button type="button" wire:click="toggleEditarDescripcion" class="inline-flex items-center gap-1 text-xs font-semibold text-primary-500 hover:text-primary-600 dark:text-primary-400 dark:hover:text-primary-300">
                                <x-icon name="pencil" class="h-3.5 w-3.5" />
                                Editar
                            </button>
                        @endif
                    </div>

                    @if ($puedeEditar && $editandoDescripcion)
                        <textarea wire:model="description" rows="3" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500"></textarea>
                    @else
                        <div x-data="{ expandido: false }" class="mt-1.5">
                            <p class="text-sm text-gray-600 dark:text-gray-300 whitespace-pre-line" :class="expandido ? '' : 'line-clamp-3'">{{ $description }}</p>
                            <button type="button" x-on:click="expandido = ! expandido" class="mt-1 text-xs font-semibold text-primary-500 hover:text-primary-600 dark:text-primary-400 dark:hover:text-primary-300">
                                <span x-text="expandido ? 'Ver menos' : 'Ver más'"></span>
                            </button>
                        </div>
                    @endif
                </div>

                <div wire:key="etiquetas-section">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Etiquetas (máximo 3)</label>
                        @if ($puedeEditar)
                            <button type="button" wire:click="toggleFormEtiqueta" class="inline-flex items-center gap-1 text-xs font-semibold text-primary-500 hover:text-primary-600 dark:text-primary-400 dark:hover:text-primary-300">
                                <x-icon name="plus" class="h-3.5 w-3.5" />
                                {{ $mostrarFormEtiqueta ? 'Ocultar' : 'Añadir etiqueta' }}
                            </button>
                        @endif
                    </div>

                    <div class="mt-1.5 flex flex-wrap gap-2">
                        @foreach ($this->etiquetasDisponibles() as $etiqueta)
                            <span wire:key="tarjeta-etiqueta-{{ $etiqueta->id }}" class="inline-flex items-center gap-1.5 rounded-full pl-3 pr-1.5 py-1 text-xs font-semibold {{ $etiqueta->chipClasses() }}" style="{{ $etiqueta->chipStyle() }}">
                                <label class="flex items-center gap-1.5 {{ $puedeEditar ? 'cursor-pointer' : '' }}">
                                    <input type="checkbox" wire:model="selectedLabelIds" value="{{ $etiqueta->id }}" @disabled(! $puedeEditar) class="rounded border-gray-300 text-primary-500 focus:ring-primary-400">
                                    {{ $etiqueta->name }}
                                </label>
                                @if ($puedeEditar)
                                    <button type="button" wire:click="editarEtiqueta({{ $etiqueta->id }})" class="opacity-60 hover:opacity-100" aria-label="Editar etiqueta">
                                        <x-icon name="pencil" class="h-3 w-3" />
                                    </button>
                                    <button type="button" wire:click="eliminarEtiqueta({{ $etiqueta->id }})" wire:confirm="¿Eliminar la etiqueta \"{{ $etiqueta->name }}\"? Se quitará de cualquier tarjeta o proyecto que la use." class="opacity-60 hover:opacity-100" aria-label="Eliminar etiqueta">
                                        <x-icon name="x" class="h-3 w-3" />
                                    </button>
                                @endif
                            </span>
                        @endforeach
                        @if ($this->etiquetasDisponibles()->isEmpty())
                            <span class="text-xs text-gray-400">Sin etiquetas creadas todavía.</span>
                        @endif
                    </div>
                    @error('selectedLabelIds') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror

                    @if ($puedeEditar && $mostrarFormEtiqueta)
                        <div class="mt-3 rounded-xl border border-gray-100 dark:border-gray-700 p-3 space-y-2">
                            <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">{{ $editingLabelId ? 'Editando etiqueta' : 'Nueva etiqueta' }}</p>
                            <div class="flex items-center gap-2">
                                <input type="text" wire:model="etiquetaNombre" placeholder="Nombre de la etiqueta" class="flex-1 rounded-lg border-gray-200 text-xs focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100">
                                <input type="color" wire:model="etiquetaHex" title="Color libre (opcional)" class="h-8 w-8 shrink-0 rounded-lg border border-gray-200 dark:border-gray-600 bg-transparent p-0.5">
                            </div>
                            <div class="grid grid-cols-8 sm:grid-cols-10 gap-1.5">
                                @foreach (\App\Models\Label::colorOptions() as $classes => $label)
                                    <button
                                        type="button"
                                        wire:click="$set('etiquetaColor', '{{ $classes }}')"
                                        class="h-6 w-6 rounded-full {{ $classes }} {{ $etiquetaColor === $classes ? 'ring-2 ring-offset-1 ring-gray-400 dark:ring-offset-gray-800' : '' }}"
                                        title="{{ $label }}"
                                        aria-label="{{ $label }}"
                                    ></button>
                                @endforeach
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" wire:click="toggleFormEtiqueta" class="rounded-lg bg-gray-100 dark:bg-gray-700 px-3 py-1.5 text-xs font-semibold text-gray-600 dark:text-gray-300">Cancelar</button>
                                <button type="button" wire:click="guardarEtiqueta" class="rounded-lg bg-primary-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-primary-600">{{ $editingLabelId ? 'Guardar cambios' : 'Crear' }}</button>
                            </div>
                            @error('etiquetaNombre') <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                            @error('etiquetaHex') <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                        </div>
                    @endif
                </div>

                {{-- Adjuntos --}}
                    <div wire:key="adjuntos-section">
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Adjuntos</label>
                        <div class="mt-2 space-y-1.5">
                            @forelse ($attachments as $adjunto)
                                <div wire:key="card-attachment-{{ $adjunto->id }}" class="flex items-center gap-2 rounded-lg border border-gray-100 dark:border-gray-700 px-3 py-2 text-sm">
                                    <a href="{{ route('tablero.adjuntos.ver', $adjunto) }}" target="_blank" class="flex flex-1 min-w-0 items-center gap-2 text-primary-500 hover:text-primary-600 dark:text-primary-400">
                                        @if ($adjunto->esImagen())
                                            <img src="{{ route('tablero.adjuntos.ver', $adjunto) }}" alt="{{ $adjunto->original_name }}" class="h-8 w-8 shrink-0 rounded object-cover">
                                        @else
                                            <x-icon :name="match ($adjunto->tipoArchivo()) { 'pdf' => 'file-pdf', 'word' => 'file-word', 'excel' => 'file-excel', default => 'document' }" class="h-4 w-4 shrink-0" />
                                        @endif
                                        <span class="min-w-0">
                                            <span class="block truncate">{{ $adjunto->original_name }}</span>
                                            <span class="block truncate text-xs font-normal text-gray-400 dark:text-gray-500">Añadido: {{ $adjunto->created_at->locale('es')->translatedFormat('d M Y, g:i a') }}</span>
                                        </span>
                                    </a>
                                    <a href="{{ route('tablero.adjuntos.descargar', $adjunto) }}" class="shrink-0 text-gray-400 hover:text-primary-600 dark:hover:text-primary-400" aria-label="Descargar archivo">
                                        <x-icon name="download" class="h-4 w-4" />
                                    </a>
                                    @if ($puedeEditar)
                                        <button type="button" wire:click="eliminarArchivo({{ $adjunto->id }})" wire:confirm="¿Eliminar este archivo?" class="shrink-0 text-gray-400 hover:text-red-600 dark:hover:text-red-400" aria-label="Eliminar archivo">
                                            <x-icon name="trash" class="h-4 w-4" />
                                        </button>
                                    @endif
                                </div>
                            @empty
                                <p class="text-xs text-gray-400">Sin archivos adjuntos.</p>
                            @endforelse
                        </div>
                        @if ($puedeEditar)
                            <div class="mt-2 flex items-center gap-2">
                                <input type="file" wire:model="nuevoArchivo" class="flex-1 text-xs text-gray-600 dark:text-gray-300">
                                <button type="button" wire:click="subirArchivo" class="rounded-lg bg-primary-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-primary-600">Subir</button>
                            </div>
                            <div wire:loading wire:target="nuevoArchivo" class="mt-1 text-xs text-gray-400">Subiendo...</div>
                            @error('nuevoArchivo') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                        @endif
                    </div>

                    {{-- Tareas (checklist) --}}
                    <div wire:key="tareas-section">
                        <div class="flex items-center justify-between">
                            <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Tareas</label>
                            @if ($tareas->isNotEmpty())
                                <span class="text-xs font-semibold text-gray-400 dark:text-gray-500">{{ $progresoTareas }}%</span>
                            @endif
                        </div>
                        @if ($tareas->isNotEmpty())
                            <div class="mt-1.5 h-1.5 w-full rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden">
                                <div class="h-full rounded-full bg-primary-500" style="width: {{ $progresoTareas }}%"></div>
                            </div>
                        @endif
                        <div class="mt-2 space-y-1.5">
                            @forelse ($tareas as $tarea)
                                <div wire:key="card-tarea-{{ $tarea->id }}" class="flex items-center gap-2 rounded-lg border border-gray-100 dark:border-gray-700 px-3 py-2 text-sm">
                                    <input type="checkbox" wire:click="toggleTarea({{ $tarea->id }})" @checked($tarea->is_done) @disabled(! $puedeMarcarTareas) class="rounded border-gray-300 text-primary-500 focus:ring-primary-400">
                                    <span class="flex-1 {{ $tarea->is_done ? 'line-through text-gray-400 dark:text-gray-500' : 'text-gray-700 dark:text-gray-200' }}">{{ $tarea->description }}</span>
                                    @if ($puedeEditar)
                                        <button type="button" wire:click="eliminarTarea({{ $tarea->id }})" class="shrink-0 text-gray-400 hover:text-red-600 dark:hover:text-red-400" aria-label="Eliminar tarea">
                                            <x-icon name="trash" class="h-3.5 w-3.5" />
                                        </button>
                                    @endif
                                </div>
                            @empty
                                <p class="text-xs text-gray-400">Sin tareas todavía.</p>
                            @endforelse
                        </div>
                        @if ($puedeEditar)
                            <div class="mt-2 flex items-center gap-2">
                                <input type="text" wire:model="nuevaTareaDescripcion" wire:keydown.enter.prevent="agregarTarea" placeholder="Nueva tarea..." class="flex-1 rounded-lg border-gray-200 text-xs focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500">
                                <button type="button" wire:click="agregarTarea" class="rounded-lg bg-primary-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-primary-600">Añadir</button>
                            </div>
                            @error('nuevaTareaDescripcion') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                        @endif
                    </div>

                    {{-- Historial --}}
                    <div wire:key="historial-section">
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Historial de modificaciones</label>
                        <div class="mt-2 space-y-2 max-h-40 overflow-y-auto">
                            @forelse ($historial as $log)
                                <div wire:key="card-log-{{ $log->id }}" class="text-xs text-gray-500 dark:text-gray-400">
                                    <span class="font-semibold text-gray-700 dark:text-gray-200">{{ $log->user?->name ?? 'Sistema' }}</span>
                                    {{ $log->description }}
                                    <span class="text-gray-400">· {{ $log->created_at->locale('es')->diffForHumans() }}</span>
                                </div>
                            @empty
                                <p class="text-xs text-gray-400">Sin actividad registrada todavía.</p>
                            @endforelse
                        </div>
                    </div>
            </div>

            {{-- Columna lateral --}}
            <div class="space-y-5">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Columna</label>
                    <select wire:model="boardColumnId" @disabled(! $puedeEditar) class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500 disabled:opacity-100">
                        <option value="">Elige una columna</option>
                        @foreach ($this->columnasDisponibles() as $columna)
                            <option value="{{ $columna->id }}">{{ $columna->name }}</option>
                        @endforeach
                    </select>
                    @error('boardColumnId') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Cliente</label>
                    <select wire:model="clienteId" @disabled(! $puedeEditar) class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500 disabled:opacity-100">
                        <option value="">Sin cliente</option>
                        @foreach ($this->clientesDisponibles() as $cliente)
                            <option value="{{ $cliente->id }}">{{ $cliente->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div wire:key="servicio-section">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Servicio</label>
                        @if ($puedeEditar)
                            <button type="button" wire:click="toggleFormNuevoServicio" class="inline-flex items-center gap-1 text-xs font-semibold text-primary-500 hover:text-primary-600 dark:text-primary-400 dark:hover:text-primary-300">
                                <x-icon name="plus" class="h-3.5 w-3.5" />
                                {{ $mostrarFormNuevoServicio ? 'Cancelar' : 'Nuevo' }}
                            </button>
                        @endif
                    </div>

                    @if ($puedeEditar && $mostrarFormNuevoServicio)
                        <div class="mt-1.5 flex items-center gap-2">
                            <input type="text" wire:model="nuevoServicioNombre" placeholder="Nombre del servicio" class="flex-1 rounded-lg border-gray-200 text-xs focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100">
                            <button type="button" wire:click="crearServicio" class="rounded-lg bg-primary-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-primary-600">Crear</button>
                        </div>
                        @error('nuevoServicioNombre') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    @else
                        <select wire:model="service" @disabled(! $puedeEditar) class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500 disabled:opacity-100">
                            <option value="">Sin servicio</option>
                            @foreach ($this->serviciosDisponibles() as $slug => $nombre)
                                <option value="{{ $slug }}">{{ $nombre }}</option>
                            @endforeach
                        </select>
                    @endif
                    @error('service') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Fecha de pedido</label>
                    <input type="date" wire:model="orderDate" @disabled(! $puedeEditar) class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500 disabled:opacity-100">
                    @error('orderDate') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Fecha de entrega</label>
                    <input type="date" wire:model="deliveryDate" @disabled(! $puedeEditar) class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500 disabled:opacity-100">
                    @error('deliveryDate') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="lg:col-span-3 flex items-center gap-3 pt-2 border-t border-gray-100 dark:border-gray-700 mt-2">
                @if ($puedeEditar)
                    <button type="button" wire:click="cerrar" class="flex-1 inline-flex items-center justify-center gap-2 rounded-full bg-gray-100 px-4 py-3 text-sm font-semibold text-primary-500 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600">
                        Cancelar
                    </button>
                    <button type="submit" class="flex-1 inline-flex items-center justify-center gap-2 rounded-full bg-primary-500 px-4 py-3 text-sm font-semibold text-white hover:bg-primary-600">
                        Guardar tarjeta
                    </button>
                @else
                    <button type="button" wire:click="cerrar" class="flex-1 inline-flex items-center justify-center gap-2 rounded-full bg-gray-100 px-4 py-3 text-sm font-semibold text-primary-500 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600">
                        Cerrar
                    </button>
                @endif
            </div>
        </form>
    </div>
</div>
