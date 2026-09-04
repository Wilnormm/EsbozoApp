{{--
    Modal Livewire anidado (hijo de App\Livewire\Cuentas\Index). Mismo
    sistema de diseño que `clientes/cliente-modal.blade.php` (backdrop
    desenfocado, cierre con X) — ver mockup "Crear cuenta admin o usario.png".

    Todo el formulario vive dentro del único <div> raíz que Livewire rastrea
    (footgun de anidamiento heredado desde Fase 4a, ver progress.md).
--}}
<div
    x-data="{ visible: false }"
    x-on:keydown.escape.window="$wire.cerrar()"
    wire:click.self="cerrar"
    class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-gray-900/40 backdrop-blur-sm px-4 py-10"
>
    <div class="w-full max-w-xl rounded-3xl bg-white p-8 shadow-xl dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
        <div class="flex items-center justify-between">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-gray-100">
                {{ $userId ? 'Editar cuenta' : 'Crear nueva cuenta' }}
            </h2>
            <button type="button" wire:click="cerrar" class="text-primary-500 hover:text-primary-600 dark:hover:text-primary-400" aria-label="Cerrar">
                <x-icon name="x" class="h-6 w-6" />
            </button>
        </div>

        <form wire:submit.prevent="guardar" class="mt-6 space-y-5">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Nombre de usuario</label>
                <input
                    type="text"
                    wire:model="name"
                    placeholder="Pablo Pérez"
                    class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500"
                >
                @error('name') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Correo electrónico</label>
                <input
                    type="email"
                    wire:model="email"
                    placeholder="cliente@tucorreo.com"
                    class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500"
                >
                @error('email') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Contraseña</label>
                <div class="relative mt-1.5">
                    <input
                        :type="visible ? 'text' : 'password'"
                        wire:model="password"
                        placeholder="{{ $userId ? 'Dejar en blanco para no cambiarla' : '••••••••' }}"
                        class="w-full rounded-xl border-gray-200 text-sm pr-11 focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500"
                    >
                    <button type="button" @click="visible = !visible"
                        class="absolute inset-y-0 right-3 flex items-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-200"
                        :aria-label="visible ? 'Ocultar contraseña' : 'Mostrar contraseña'">
                        <svg x-show="!visible" class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z" stroke="currentColor" stroke-width="1.6" />
                            <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.6" />
                        </svg>
                        <svg x-show="visible" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M3 3l18 18M10.6 10.6a3 3 0 004.24 4.24M6.5 6.7C4 8.4 2 12 2 12s3.6 7 10 7c1.8 0 3.4-.45 4.7-1.1M17.8 17.9C20.1 16.1 22 12 22 12s-1.3-2.5-3.7-4.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
                        </svg>
                    </button>
                </div>
                @if ($userId)
                    <p class="mt-1 text-xs text-gray-400">Deja este campo vacío para conservar la contraseña actual.</p>
                @endif
                @error('password') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Rol</label>
                    <select wire:model="role" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                        <option value="user">Usuario</option>
                        <option value="admin">Administrador</option>
                    </select>
                    @error('role') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Estado</label>
                    <select wire:model="estado" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                        <option value="activo">Activo</option>
                        <option value="inactivo">Inactivo</option>
                        <option value="suspendido">Suspendido</option>
                    </select>
                    @error('estado') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
            </div>

            @if ($userId)
                <div wire:key="tarjetas-asignadas-section">
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Tarjetas asignadas</label>
                    <p class="mt-1 text-xs text-gray-400 dark:text-gray-500">Asigna a esta persona las tarjetas del tablero de las que es responsable.</p>
                    <div class="mt-2 max-h-48 overflow-y-auto space-y-1.5 rounded-xl border border-gray-100 dark:border-gray-700 p-3">
                        @forelse ($this->tarjetasDisponibles() as $tarjeta)
                            <label wire:key="cuenta-tarjeta-{{ $tarjeta->id }}" class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300 cursor-pointer">
                                <input type="checkbox" wire:model="selectedCardIds" value="{{ $tarjeta->id }}" class="rounded border-gray-300 text-primary-500 focus:ring-primary-400">
                                <span class="min-w-0 truncate">{{ $tarjeta->title }}</span>
                                @if ($tarjeta->boardColumn)
                                    <span class="shrink-0 text-xs text-gray-400 dark:text-gray-500">· {{ $tarjeta->boardColumn->name }}</span>
                                @endif
                            </label>
                        @empty
                            <p class="text-xs text-gray-400">No hay tarjetas creadas todavía.</p>
                        @endforelse
                    </div>
                </div>
            @endif

            <div class="flex justify-end gap-3 pt-2">
                <button type="button" wire:click="cerrar" class="rounded-full px-5 py-3 text-sm font-semibold text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-700">
                    Cancelar
                </button>
                <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-primary-500 px-6 py-3 text-sm font-semibold text-white hover:bg-primary-600">
                    {{ $userId ? 'Actualizar cuenta' : 'Crear cuenta' }}
                    @if ($userId)
                        <x-icon name="refresh" class="h-4 w-4" />
                    @endif
                </button>
            </div>
        </form>
    </div>
</div>
