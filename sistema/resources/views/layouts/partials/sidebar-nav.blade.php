<nav class="flex-1 overflow-y-auto overflow-x-hidden px-3 py-3 text-sm" aria-label="Navegación principal">
    @foreach (\App\Support\Navegacion::grupos() as $grupo => $enlaces)
        <p class="sig-grupo px-3 pt-3 pb-1.5 text-xs font-medium text-slate-300">{{ $grupo }}</p>
        <div class="space-y-0.5">
            @foreach ($enlaces as $e)
                <a href="{{ route($e['ruta']) }}" class="sig-nav" data-globo="{{ $e['texto'] }}"
                   @if(request()->routeIs($e['activo'])) aria-current="page" @endif>
                    <x-icon :name="$e['icono']" class="w-5 h-5" />
                    <span class="sig-texto truncate">{{ $e['texto'] }}</span>
                    @if($e['ruta'] === 'usuarios.index' && ($pedidos = \App\Services\RecuperacionClave::pendientes()->count()))
                        <span class="sig-cuenta-nav ml-auto rounded-full bg-amber-500 px-2 text-xs font-bold text-brand-950 text-center tabular-nums" title="Personas que olvidaron su contraseña">{{ $pedidos }}</span>
                    @endif
                    @if($e['ruta'] === 'alertas.index' && $totalAlertas > 0)
                        <span class="sig-cuenta-nav ml-auto rounded-full bg-rose-700 px-2 text-xs font-bold text-white text-center tabular-nums">{{ $totalAlertas }}</span>
                    @endif
                </a>
            @endforeach
        </div>
    @endforeach
</nav>
