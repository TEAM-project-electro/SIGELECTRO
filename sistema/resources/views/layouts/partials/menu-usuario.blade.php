{{-- Menú de la cuenta en la cabecera: perfil, configuración, contraseña y cierre de sesión. --}}
<div class="relative" x-data="menuCuenta" @keydown.escape="cerrar(true)" @click.outside="cerrar()" @focusout="if ($event.relatedTarget && !$root.contains($event.relatedTarget)) cerrar()">
    <button type="button" x-ref="boton" @click="alternar()" @keydown.arrow-down.prevent="abrir()"
            class="flex items-center gap-2.5 rounded-xl p-1.5 lg:pr-2.5 text-left hover:bg-slate-100 transition-colors duration-150"
            aria-haspopup="menu" aria-controls="menu-cuenta" :aria-expanded="abierto.toString()" aria-expanded="false"
            aria-label="Menú de la cuenta de {{ Auth::user()->nombre }}">
        <span class="grid place-items-center w-9 h-9 rounded-full bg-brand-600 text-xs font-bold text-white shrink-0" aria-hidden="true">{{ \App\Support\Navegacion::iniciales(Auth::user()->nombre) }}</span>
        <span class="hidden lg:block min-w-0 max-w-[11rem]">
            <span class="block text-sm font-semibold text-slate-900 leading-tight truncate">{{ Auth::user()->nombre }}</span>
            <span class="block text-xs text-slate-600 leading-tight">{{ Auth::user()->perfil }}</span>
        </span>
        <x-icon name="chevron-down" class="hidden lg:block w-4 h-4 text-slate-500" />
    </button>

    <div id="menu-cuenta" x-ref="menu" x-show="abierto" x-cloak x-transition.opacity.duration.100ms role="menu" aria-label="Mi cuenta"
         @keydown.arrow-down.prevent="mover(1)" @keydown.arrow-up.prevent="mover(-1)"
         class="absolute right-0 top-full mt-2 w-64 rounded-xl bg-white border border-slate-200 shadow-elevated py-2 z-40">
        <div class="lg:hidden px-4 pb-2 mb-1 border-b border-slate-200" role="none">
            <p class="text-sm font-semibold text-slate-900 truncate">{{ Auth::user()->nombre }}</p>
            <p class="text-xs text-slate-600">{{ Auth::user()->perfil }}</p>
        </div>
        @foreach ([['perfil.show', 'user-round', 'Mi perfil'], ['perfil.cuenta.edit', 'settings', 'Configuración de cuenta'], ['perfil.clave.edit', 'lock-keyhole', 'Cambiar contraseña']] as [$ruta, $icono, $texto])
            <a href="{{ route($ruta) }}" role="menuitem" class="sig-menu-opcion" @if(request()->routeIs($ruta)) aria-current="page" @endif>
                <x-icon :name="$icono" class="w-5 h-5 text-slate-600" />{{ $texto }}
            </a>
        @endforeach
        <form method="POST" action="{{ route('logout') }}" class="mt-1 pt-1 border-t border-slate-200" role="none">
            @csrf
            <button type="submit" role="menuitem" class="sig-menu-opcion text-rose-700">
                <x-icon name="log-out" class="w-5 h-5" />Cerrar sesión
            </button>
        </form>
    </div>
</div>
