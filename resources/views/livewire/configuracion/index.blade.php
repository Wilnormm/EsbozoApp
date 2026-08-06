{{--
    Full-page Livewire component: NO envolver con <x-app-layout> (footgun de
    Fase 3, ver .superpowers/sdd/progress.md). El layout se aplica vía
    #[Layout('layouts.app')] en App\Livewire\Configuracion\Index.

    ⚠️ Footgun CRÍTICO heredado de Fase 4a: TODO el contenido reactivo (los 4
    sub-formularios, el input de avatar, los toggles) debe vivir DENTRO del
    único <div> raíz de más abajo — nada como hermano tras su cierre.
--}}
<div class="space-y-6">
    <x-page-header title="Configuración" subtitle="Gestiona tu identidad editorial y seguridad de cuenta." />
    @if ($flashMessage)
        <div
            x-data
            x-init="setTimeout(() => $wire.set('flashMessage', null), 4000)"
            class="rounded-2xl bg-emerald-50 px-5 py-3 text-sm font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300"
        >
            {{ $flashMessage }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="space-y-6">
            {{-- Perfil de usuario + avatar --}}
            <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-6">
                <div class="flex items-center gap-5">
                    <div class="relative shrink-0">
                        <div class="h-20 w-20 overflow-hidden rounded-full bg-primary-100 text-primary-700 dark:bg-primary-500/20 dark:text-primary-300 flex items-center justify-center text-2xl font-semibold">
                            @if ($avatar && $avatar->isPreviewable())
                                <img src="{{ $avatar->temporaryUrl() }}" alt="Vista previa" class="h-full w-full object-cover">
                            @elseif ($user->avatar_path)
                                <img src="{{ Illuminate\Support\Facades\Storage::url($user->avatar_path) }}" alt="{{ $user->name }}" class="h-full w-full object-cover">
                            @else
                                {{ \Illuminate\Support\Str::of($user->name)->substr(0, 1)->upper() }}
                            @endif
                        </div>

                        <label
                            for="avatar-input"
                            class="absolute -bottom-1 -right-1 flex h-7 w-7 cursor-pointer items-center justify-center rounded-full bg-primary-500 text-white shadow hover:bg-primary-600"
                            aria-label="Cambiar avatar"
                        >
                            <x-icon name="camera" class="h-4 w-4" />
                        </label>
                        <input id="avatar-input" type="file" wire:model="avatar" accept="image/*" class="hidden">
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-primary-500">Perfil de usuario</p>
                        <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100">Configuración de usuario</h2>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Gestiona tu identidad editorial y seguridad de cuenta.</p>
                    </div>
                </div>

                <div wire:loading wire:target="avatar" class="mt-3 text-xs font-semibold text-primary-500">Subiendo avatar...</div>
                @error('avatar') <p class="mt-3 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>

            {{-- Nombre de usuario --}}
            <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-6">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400">
                        <x-icon name="user" class="h-4 w-4" />
                    </span>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">Nombre de usuario</h2>
                </div>

                <form wire:submit.prevent="actualizarNombre" class="mt-5 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Nombre actual</label>
                        <input type="text" value="{{ $user->name }}" disabled class="mt-1.5 w-full rounded-xl border-gray-200 bg-gray-50 text-sm text-gray-500 dark:border-gray-600 dark:bg-gray-900/40 dark:text-gray-400">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Nuevo nombre de usuario</label>
                        <input
                            type="text"
                            wire:model="nuevoNombre"
                            placeholder="Ej: Nuevo Nombre"
                            class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500"
                        >
                        @error('nuevoNombre') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="w-full rounded-full bg-primary-500 py-3 text-sm font-semibold text-white hover:bg-primary-600 transition">
                        Actualizar usuario
                    </button>
                </form>
            </div>

            {{-- Correo electrónico --}}
            <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-6">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400">
                        <x-icon name="mail" class="h-4 w-4" />
                    </span>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">Correo electrónico</h2>
                </div>

                <form wire:submit.prevent="actualizarCorreo" class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Correo actual</label>
                        <input type="email" value="{{ $user->email }}" disabled class="mt-1.5 w-full rounded-xl border-gray-200 bg-gray-50 text-sm text-gray-500 dark:border-gray-600 dark:bg-gray-900/40 dark:text-gray-400">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Nuevo correo electrónico</label>
                        <input
                            type="email"
                            wire:model="nuevoCorreo"
                            placeholder="nuevo@idesbozo.com"
                            class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500"
                        >
                        @error('nuevoCorreo') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="sm:col-span-2 w-full rounded-full bg-primary-500 py-3 text-sm font-semibold text-white hover:bg-primary-600 transition">
                        Cambiar correo
                    </button>
                </form>
            </div>
        </div>

        <div class="space-y-6">
            {{-- Cambiar contraseña --}}
            <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-6" x-data="{ visible: false }">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-red-50 text-red-500 dark:bg-red-500/15 dark:text-red-400">
                        <x-icon name="lock" class="h-4 w-4" />
                    </span>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">Cambiar contraseña</h2>
                </div>

                <form wire:submit.prevent="actualizarContrasena" class="mt-5 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Contraseña actual</label>
                        <input
                            :type="visible ? 'text' : 'password'"
                            wire:model="passwordActual"
                            autocomplete="current-password"
                            class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500"
                        >
                        @error('passwordActual') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Nueva contraseña</label>
                        <input
                            :type="visible ? 'text' : 'password'"
                            wire:model="passwordNueva"
                            placeholder="Mínimo 8 caracteres"
                            autocomplete="new-password"
                            class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500"
                        >
                        @error('passwordNueva') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Confirmar nueva contraseña</label>
                        <input
                            :type="visible ? 'text' : 'password'"
                            wire:model="passwordConfirmacion"
                            autocomplete="new-password"
                            class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500"
                        >
                        @error('passwordConfirmacion') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <label class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                        <input type="checkbox" x-model="visible" class="rounded border-gray-300 text-primary-500 focus:ring-primary-300 dark:border-gray-600 dark:bg-gray-900 dark:focus:ring-offset-gray-800">
                        Mostrar contraseñas
                    </label>

                    <button type="submit" class="w-full rounded-full bg-primary-500 py-3 text-sm font-semibold text-white hover:bg-primary-600 transition">
                        Actualizar contraseña
                    </button>
                </form>
            </div>

            {{-- Preferencias de notificación --}}
            <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-6">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400">
                        <x-icon name="bell" class="h-4 w-4" />
                    </span>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">Preferencias de notificación</h2>
                </div>

                <div class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">Notificaciones por Correo electrónico</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Alertas sobre pagos de clientes y cambios de estado.</p>
                        </div>
                        <button
                            type="button"
                            wire:click="toggleNotifyEmail"
                            role="switch"
                            aria-checked="{{ $notifyEmail ? 'true' : 'false' }}"
                            aria-label="Notificaciones por correo electrónico"
                            class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition {{ $notifyEmail ? 'bg-primary-500' : 'bg-gray-200 dark:bg-gray-700' }}"
                        >
                            <span class="inline-block h-4 w-4 transform rounded-full bg-white transition {{ $notifyEmail ? 'translate-x-6' : 'translate-x-1' }}"></span>
                        </button>
                    </div>

                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">Notificaciones en la App</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Recordatorios sobre plazos y gestiones pendientes.</p>
                        </div>
                        <button
                            type="button"
                            wire:click="toggleNotifyApp"
                            role="switch"
                            aria-checked="{{ $notifyApp ? 'true' : 'false' }}"
                            aria-label="Notificaciones en la app"
                            class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition {{ $notifyApp ? 'bg-primary-500' : 'bg-gray-200 dark:bg-gray-700' }}"
                        >
                            <span class="inline-block h-4 w-4 transform rounded-full bg-white transition {{ $notifyApp ? 'translate-x-6' : 'translate-x-1' }}"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
