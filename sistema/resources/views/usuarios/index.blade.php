@extends('layouts.app')

@section('title', 'Usuarios y Perfiles')

@section('content')
@php $activos = $usuarios->where('activo', true)->count(); @endphp
<div class="space-y-5" x-data="{ perfil: '', texto: '', ver(u) { return (!this.perfil || u.perfil === this.perfil) && u.busca.includes(this.texto.trim().toLowerCase()) } }">
    <x-encabezado icono="users" titulo="Administración de Usuarios y Perfiles">
        <span class="tabular-nums">{{ $activos }} activos de {{ $usuarios->count() }} usuarios registrados</span>
        <x-slot:acciones><button type="button" data-abrir="ventana-usuario-nuevo" class="sig-btn-primary h-10 px-4 text-sm"><x-icon name="user-plus" class="w-4 h-4" />Nuevo usuario</button></x-slot:acciones>
    </x-encabezado>
    <x-errores />

    @if($solicitudes->isNotEmpty())
        <section class="sig-panel border-amber-200 bg-amber-50/60 p-4 sm:p-5" aria-labelledby="titulo-solicitudes">
            <h2 id="titulo-solicitudes" class="flex items-center gap-2 text-sm font-bold text-slate-900"><x-icon name="key-round" class="w-5 h-5 text-amber-700" />{{ $solicitudes->count() === 1 ? 'Una persona olvidó' : $solicitudes->count().' personas olvidaron' }} su contraseña</h2>
            <p class="text-xs text-slate-700 mt-0.5">Confirme quién lo pide antes de entregar el enlace.</p>
            <ul class="mt-3 grid gap-2">
                @foreach($solicitudes as $s)
                    <li class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-white px-4 py-3">
                        <span class="text-sm"><b class="text-slate-900">{{ $s->nombre }}</b> <span translate="no" class="text-slate-600">({{ $s->usuario }})</span><span class="block text-xs text-slate-600">Lo pidió {{ $s->fecha->locale('es')->diffForHumans() }}</span></span>
                        <span class="flex flex-wrap gap-2">
                            <form method="POST" action="{{ route('usuarios.solicitud.descartar', $s->id_responsable) }}">@csrf @method('DELETE')<button type="submit" class="sig-btn-secondary h-9">Descartar</button></form>
                            <form method="POST" action="{{ route('usuarios.enlace', $s->id_responsable) }}">@csrf<button type="submit" class="sig-btn-primary h-9"><x-icon name="link" class="w-4 h-4" />Generar enlace</button></form>
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="sig-panel overflow-hidden" aria-label="Usuarios">
        <div class="px-4 sm:px-5 py-3.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div class="sig-segmento" role="group" aria-label="Filtrar por perfil">
                <button type="button" @click="perfil = ''" :aria-pressed="(perfil === '').toString()">Todos</button>
                @foreach(['Administrador', 'Responsable', 'Consulta'] as $p)
                    <button type="button" @click="perfil = '{{ $p }}'" :aria-pressed="(perfil === '{{ $p }}').toString()"><x-icon :name="\App\Support\Presentacion::perfil($p)[0]" class="w-4 h-4 max-sm:hidden" />{{ $p }}<span class="tabular-nums opacity-75">{{ $usuarios->where('perfil', $p)->count() }}</span></button>
                @endforeach
            </div>
            <div class="relative w-full sm:w-60">
                <label for="buscar-usuario" class="sr-only">Buscar por nombre, usuario o área</label>
                <x-icon name="search" class="w-4 h-4 text-slate-500 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                <input id="buscar-usuario" type="search" x-model="texto" placeholder="Nombre, usuario o área" autocomplete="off" class="sig-input pl-9">
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="sig-tabla">
                <thead><tr><th>Persona</th><th>Área</th><th>Perfil</th><th>Proyectos a cargo</th><th>Estado</th><th class="text-right">Acciones</th></tr></thead>
                <tbody>
                    @foreach($usuarios as $usr)
                        @php [$ico, $tono] = \App\Support\Presentacion::perfil($usr->perfil); @endphp
                        <tr x-show="ver(@js(['perfil' => $usr->perfil, 'busca' => mb_strtolower($usr->nombre.' '.$usr->usuario.' '.$usr->area)]))" @class(['opacity-70' => !$usr->activo])>
                            <td class="sig-celda-principal">
                                <div class="flex items-center gap-3">
                                    <span class="grid place-items-center w-10 h-10 rounded-full shrink-0 text-xs font-bold {{ $usr->activo ? 'bg-brand-600 text-white' : 'bg-slate-200 text-slate-600' }}" aria-hidden="true">{{ \App\Support\Navegacion::iniciales($usr->nombre) }}</span>
                                    <div class="min-w-0"><p class="font-semibold text-slate-900">{{ $usr->nombre }}@if($usr->is(Auth::user())) <span class="text-xs font-medium text-slate-600">(usted)</span>@endif</p><p translate="no" class="text-xs text-slate-600">{{ $usr->usuario }}</p></div>
                                </div>
                            </td>
                            <td data-etiqueta="Área" class="text-slate-700">{{ $usr->area }}</td>
                            <td data-etiqueta="Perfil"><span class="inline-flex items-center gap-2 text-slate-800"><x-icon-tile :icon="$ico" :tono="$tono" size="sm" class="!w-7 !h-7" />{{ $usr->perfil }}</span></td>
                            <td data-etiqueta="Proyectos a cargo" class="tabular-nums">@if($usr->proyectos_count)<a href="{{ route('proyectos.index', ['id_responsable' => $usr->id_responsable]) }}" class="font-semibold text-brand-700 hover:underline">{{ $usr->proyectos_count }} {{ $usr->proyectos_count === 1 ? 'proyecto' : 'proyectos' }}</a>@else<span class="text-slate-600">Ninguno</span>@endif</td>
                            <td data-etiqueta="Estado"><x-badge :variant="$usr->activo ? 'success' : 'neutral'" :icon="$usr->activo ? 'circle-check' : 'circle-pause'">{{ $usr->activo ? 'Activo' : 'Inactivo' }}</x-badge></td>
                            <td class="sig-celda-acciones text-right">
                                <span class="sig-acciones">
                                    <x-accion icono="history" texto="Ver los cambios que hizo {{ $usr->nombre }}" :href="route('auditoria.index', ['id_responsable' => $usr->id_responsable])" />
                                    @can('update', $usr)
                                        <x-accion icono="pencil" tono="azul" texto="Editar a {{ $usr->nombre }}" data-abrir="ventana-usuario-{{ $usr->id_responsable }}" />
                                        @if($usr->activo && !$usr->is(Auth::user()))
                                            <form method="POST" action="{{ route('usuarios.enlace', $usr) }}" class="inline">@csrf<x-accion icono="key-round" tono="ambar" type="submit" texto="Generar enlace para que {{ $usr->nombre }} cambie su contraseña" /></form>
                                        @endif
                                        <form method="POST" action="{{ route('usuarios.activo', $usr) }}" class="inline"
                                              @if($usr->activo)
                                                  data-confirmar="¿Está seguro de que desea desactivar a {{ $usr->nombre }}?" data-detalle="Ya no podrá ingresar al sistema. Sus registros se conservan y puede volver a activarlo." data-boton="Sí, desactivar" data-tono="peligro" data-motivo="motivo_cambio" data-etiqueta-motivo="Motivo (al menos 5 caracteres)"
                                              @else
                                                  data-confirmar="¿Activar a {{ $usr->nombre }}?" data-detalle="Podrá ingresar otra vez con su usuario y contraseña." data-boton="Activar" data-tono="info"
                                              @endif>
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="activo" value="{{ $usr->activo ? 0 : 1 }}">
                                            <input type="hidden" name="motivo_cambio" value="">
                                            <x-accion :icono="$usr->activo ? 'power-off' : 'power'" :tono="$usr->activo ? 'rojo' : 'verde'" type="submit" texto="{{ $usr->activo ? 'Desactivar' : 'Activar' }} a {{ $usr->nombre }}" />
                                        </form>
                                    @endcan
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @if($enlace = session('enlace_clave'))
        <x-ventana id="ventana-enlace" titulo="Enlace para {{ $enlace['nombre'] }}" descripcion="Sirve una sola vez y vence en 60 minutos." icono="link" abierta>
            <div x-data="{ copiado: false }">
                <label for="enlace-clave" class="block text-xs font-semibold text-slate-700 mb-1.5">Entréguelo solo a esa persona</label>
                <div class="flex gap-2">
                    <input id="enlace-clave" x-ref="enlace" value="{{ $enlace['url'] }}" readonly @focus="$el.select()" class="sig-input">
                    <button type="button" class="sig-btn-primary shrink-0 h-10" @click="$refs.enlace.select(); (navigator.clipboard?.writeText($refs.enlace.value) ?? Promise.reject()).then(() => copiado = true, () => copiado = document.execCommand('copy'))"><x-icon name="copy" class="w-4 h-4" /><span x-text="copiado ? 'Copiado' : 'Copiar'" aria-live="polite">Copiar</span></button>
                </div>
                <p class="mt-3 pb-1 text-sm text-slate-600">Al abrirlo, la persona elige su nueva contraseña. Usted no la verá.</p>
            </div>
        </x-ventana>
    @endif
    <x-ventana id="ventana-usuario-nuevo" titulo="Nuevo usuario" icono="user-plus">@include('usuarios.formulario', ['usr' => null])</x-ventana>
    @foreach($usuarios as $usr)
        <x-ventana id="ventana-usuario-{{ $usr->id_responsable }}" titulo="Editar a {{ $usr->nombre }}" icono="pencil">@include('usuarios.formulario', ['usr' => $usr])</x-ventana>
    @endforeach
</div>
@endsection
