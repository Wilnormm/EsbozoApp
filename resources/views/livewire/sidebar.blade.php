<aside
    class="fixed inset-y-0 left-0 z-50 w-64 flex flex-col bg-white dark:bg-gray-800 border-r border-gray-100 dark:border-gray-800 transform transition-transform duration-200 ease-in-out lg:translate-x-0"
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
>
    <div class="flex items-center justify-between h-20 px-6 shrink-0">
        <a href="{{ route('dashboard') }}">
            <x-esbozo-logo size="sm" />
        </a>
        <button type="button" @click="sidebarOpen = false" class="p-1 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 lg:hidden" aria-label="Cerrar menú">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
            </svg>
        </button>
    </div>

    <nav class="flex-1 overflow-y-auto px-4 space-y-1">
        @foreach ($items as $item)
            @php $active = request()->routeIs($item['activePattern'] ?? $item['route']); @endphp
            <a href="{{ route($item['route']) }}"
               class="flex items-center gap-3 px-4 py-2.5 rounded-full text-sm font-medium transition {{ $active ? 'bg-primary-500 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-700/50' }}">
                <x-icon :name="$item['icon']" class="h-5 w-5 shrink-0" />
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="px-4 pb-6 pt-4 border-t border-gray-100 dark:border-gray-700 space-y-3 shrink-0">
        <a href="{{ route('configuracion.index') }}"
           class="flex items-center gap-3 px-4 py-2.5 rounded-full text-sm font-medium transition {{ request()->routeIs('configuracion.index') ? 'bg-primary-500 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-700/50' }}">
            <x-icon name="gear" class="h-5 w-5 shrink-0" />
            <span>Configuración</span>
        </a>

        <div class="flex items-center gap-3 rounded-2xl bg-gray-50 dark:bg-gray-900/40 px-3 py-3">
            <div class="h-9 w-9 shrink-0 rounded-full bg-primary-100 dark:bg-primary-500/20 text-primary-700 dark:text-primary-300 flex items-center justify-center text-sm font-semibold overflow-hidden">
                @if ($user?->avatar_path)
                    <img src="{{ \Illuminate\Support\Facades\Storage::url($user->avatar_path) }}" alt="{{ $user->name }}" class="h-full w-full object-cover">
                @else
                    {{ \Illuminate\Support\Str::of($user?->name ?? '?')->substr(0, 1)->upper() }}
                @endif
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-semibold text-gray-900 dark:text-gray-100 truncate">{{ $user?->name }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $user?->role === 'admin' ? 'Administrador' : 'Usuario' }}</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-gray-400 hover:text-primary-600 dark:hover:text-primary-400" aria-label="Cerrar sesión" title="Cerrar sesión">
                    <x-icon name="logout" class="h-5 w-5" />
                </button>
            </form>
        </div>
    </div>
</aside>
