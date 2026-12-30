<?php

namespace App\Http\Controllers;

use App\Http\Requests\Proyecto\CerrarProyectoRequest;
use App\Http\Requests\Proyecto\ReabrirProyectoRequest;
use App\Http\Requests\Proyecto\StoreProyectoRequest;
use App\Http\Requests\Proyecto\UpdateProyectoRequest;
use App\Models\ObjetivoGd;
use App\Models\Proyecto;
use App\Models\Responsable;
use App\Services\DatabaseTransactionService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProyectoController extends Controller
{
    /**
     * Muestra la cartera de proyectos con filtros avanzados y métricas rápidas.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Proyecto::class);

        $query = Proyecto::query()->with(['objetivo', 'responsable'])
            ->withCount(['hitos as hitos_vencidos' => fn ($q) => $q->where('en_linea_base', 1)->whereNull('fecha_cierre')->where('fecha_prevista', '<', now()->toDateString()),
                'hitos as hitos_lb' => fn ($q) => $q->where('en_linea_base', 1),
                'hitos as hitos_lb_cerrados' => fn ($q) => $q->where('en_linea_base', 1)->where('fecha_cierre', '<=', now()->toDateString())]);

        // Filtro por Objetivo GD
        if ($request->filled('id_objetivo')) {
            $query->where('id_objetivo', $request->id_objetivo);
        }

        // Filtro por Responsable
        if ($request->filled('id_responsable')) {
            $query->where('id_responsable', $request->id_responsable);
        }

        // Filtro por búsqueda de texto
        if ($request->filled('buscar')) {
            $buscar = $request->buscar;
            $query->where(function ($q) use ($buscar) {
                $q->where('codigo_pgd', 'like', "%{$buscar}%")
                  ->orWhere('nombre', 'like', "%{$buscar}%");
            });
        }

        $encontrados = $query->orderBy('codigo_pgd')->get();

        // El estado se aplica al final: así cada botón de estado muestra cuántos proyectos hay con los demás filtros.
        $porEstado = $encontrados->countBy('estado');
        $proyectos = $request->filled('estado') ? $encontrados->where('estado', $request->estado)->values() : $encontrados;

        // Métricas resumidas
        $metricas = [
            'por_estado' => ['' => $encontrados->count(), 'En curso' => $porEstado['En curso'] ?? 0, 'Pendiente' => $porEstado['Pendiente'] ?? 0, 'Cerrado' => $porEstado['Cerrado'] ?? 0],
            'con_retraso' => $proyectos->where('estado', '<>', 'Cerrado')->where('hitos_vencidos', '>', 0)->count(),
            'total_proyectos' => $proyectos->count(),
            'monto_total' => $proyectos->sum('monto'),
            'en_curso' => $proyectos->where('estado', 'En curso')->count(),
            'cerrados' => $proyectos->where('estado', 'Cerrado')->count(),
            'pendientes' => $proyectos->where('estado', 'Pendiente')->count(),
        ];

        $objetivos = ObjetivoGd::orderBy('codigo')->get();
        $responsables = Responsable::where('activo', 1)->orderBy('nombre')->get();

        return view('proyectos.index', compact('proyectos', 'metricas', 'objetivos', 'responsables'));
    }

    /**
     * Muestra el formulario para crear un nuevo proyecto (Solo Administrador).
     */
    public function create(): View
    {
        Gate::authorize('create', Proyecto::class);

        $objetivos = ObjetivoGd::orderBy('codigo')->get();
        $responsables = Responsable::where('activo', 1)->orderBy('nombre')->get();

        return view('proyectos.create', compact('objetivos', 'responsables'));
    }

    /**
     * Almacena un nuevo proyecto con auditoría transaccional.
     */
    public function store(StoreProyectoRequest $request): mixed
    {
        $idResponsable = Auth::id();
        $motivo = mb_substr("Creación de proyecto PGD {$request->codigo_pgd}", 0, 200);

        $idProyecto = DatabaseTransactionService::run($idResponsable, function () use ($request) {
            Gate::authorize('create', Proyecto::class);
            return DB::connection('escritor')->table('proyecto')->insertGetId([
                'codigo_pgd' => $request->codigo_pgd,
                'nombre' => $request->nombre,
                'monto' => $request->monto,
                'anio_inicio' => $request->anio_inicio,
                'anio_fin' => $request->anio_fin,
                'estado' => $request->estado,
                'id_objetivo' => $request->id_objetivo,
                'id_responsable' => $request->id_responsable,
                'fuente' => $request->fuente ?? 'Cartera PGD 2023 a 2026',
                'fecha_actualizacion' => now(),
            ]);
        }, $motivo);

        if ($request->wantsJson()) {
            $proyectoCreado = Proyecto::with(['objetivo', 'responsable'])->find($idProyecto);
            return response()->json($proyectoCreado, 201);
        }

        return redirect()->route('proyectos.index')
            ->with('success', "Proyecto PGD {$request->codigo_pgd} registrado exitosamente.");
    }

    /**
     * Muestra el detalle integral del proyecto, hitos y ejecuciones.
     */
    public function show(Proyecto $proyecto): View
    {
        Gate::authorize('view', $proyecto);

        $proyecto->load(['objetivo', 'responsable', 'hitos' => function ($q) {
            $q->orderBy('fecha_prevista');
        }, 'avances' => function ($q) {
            $q->orderBy('fecha_reporte');
        }]);

        try {
            $proyecto->load(['compras' => function ($q) {
                $q->with('responsableCarga')->orderByDesc('fecha_orden')->orderBy('orden_compra');
            }]);
        } catch (\Throwable $e) {
            $proyecto->setRelation('compras', collect());
        }

        // Indicadores específicos del proyecto desde la vista analítica
        $indicador = DB::table('v_indicadores_proyecto')
            ->where('id_proyecto', $proyecto->id_proyecto)
            ->first();

        // Versiones de la línea base (alta, reprogramaciones, retiros), visibles para todos los perfiles.
        try {
            $versionesLb = DB::connection('lector')->table('hito_linea_base_version as v')
                ->join('responsable as r', 'r.id_responsable', '=', 'v.id_responsable')
                ->leftJoin('hito as h', 'h.id_hito', '=', 'v.id_hito')
                ->where('v.id_proyecto', $proyecto->id_proyecto)
                ->select('v.id_version', 'v.id_hito', 'v.version', 'v.accion', 'v.fecha_prevista_anterior', 'v.fecha_prevista',
                    'v.motivo', 'v.fecha_hora', 'r.nombre as responsable', 'h.descripcion as hito')
                ->orderBy('v.id_hito')
                ->orderBy('v.version')
                ->get();
        } catch (\Throwable $e) {
            $versionesLb = collect(); // Esquema anterior al versionado de la línea base.
        }
        $resumenLb = $versionesLb->groupBy('id_hito')->map(fn ($vs) => [
            'fecha_original' => optional($vs->first(fn ($v) => $v->fecha_prevista !== null))->fecha_prevista,
            'reprogramaciones' => $vs->where('accion', 'REPROGRAMACION')->count(),
        ]);

        $gestion = app(\App\Services\Gestion\FichaGerencialService::class)->datos($proyecto->id_proyecto);

        return view('proyectos.show', compact('proyecto', 'indicador', 'versionesLb', 'resumenLb', 'gestion'));
    }

    /**
     * Muestra el formulario de edición de proyecto.
     */
    public function edit(Proyecto $proyecto): View
    {
        Gate::authorize('update', $proyecto);

        $objetivos = ObjetivoGd::orderBy('codigo')->get();
        $responsables = Responsable::where('activo', 1)->orderBy('nombre')->get();

        return view('proyectos.edit', compact('proyecto', 'objetivos', 'responsables'));
    }

    /**
     * Actualiza el proyecto con control de concurrencia optimista y auditoría.
     */
    public function update(UpdateProyectoRequest $request, Proyecto $proyecto): mixed
    {
        $motivo = trim((string) $request->input('motivo_cambio', ''));
        DatabaseTransactionService::run(Auth::id(), function ($db) use ($request, $proyecto, $motivo) {
            DatabaseTransactionService::verificarRevision($request->integer('revision_esperada'));
            $actual = Proyecto::on('escritor')->findOrFail($proyecto->id_proyecto);
            Gate::authorize('update', $actual);
            if ($actual->getRawOriginal('fecha_actualizacion') !== $request->fecha_actualizacion_esperada) {
                throw ValidationException::withMessages(['concurrencia' => 'El proyecto cambió. Recargue antes de guardar.']);
            }
            if ($request->user()->esResponsable()) {
                foreach (['monto', 'id_responsable', 'id_objetivo', 'anio_inicio', 'anio_fin'] as $campo) {
                    abort_if((string) $actual->$campo != (string) $request->input($campo), 403, 'Campo reservado al Administrador.');
                }
            }
            if ((float) $request->monto < (float) $actual->monto && mb_strlen($motivo) < 5) {
                throw ValidationException::withMessages(['motivo_cambio' => 'La reducción requiere justificación.']);
            }
            $db->table('proyecto')->where('id_proyecto', $actual->id_proyecto)->update([
                'nombre'=>$request->nombre, 'monto'=>$request->monto, 'anio_inicio'=>$request->anio_inicio,
                'anio_fin'=>$request->anio_fin, 'id_objetivo'=>$request->id_objetivo,
                'id_responsable'=>$request->id_responsable, 'fuente'=>$request->fuente ?? $actual->fuente,
                'fecha_actualizacion'=>now(),
            ]);
        }, $motivo !== '' ? $motivo : 'Actualización de proyecto', proyectosIds: [$proyecto->id_proyecto]);

        if ($request->wantsJson()) {
            $proyectoActualizado = Proyecto::with(['objetivo', 'responsable'])->find($proyecto->id_proyecto);
            return response()->json($proyectoActualizado, 200);
        }

        return redirect()->route('proyectos.show', $proyecto)
            ->with('success', "Proyecto PGD {$proyecto->codigo_pgd} actualizado exitosamente.");
    }

    /**
     * Elimina un proyecto verificando integridad referencial (Solo Administrador).
     */
    public function destroy(Proyecto $proyecto): mixed
    {
        Gate::authorize('delete', $proyecto);

        $idResponsable = Auth::id();
        $codigoPgd = $proyecto->codigo_pgd;
        $motivo = mb_substr("Eliminación del proyecto PGD {$codigoPgd}", 0, 200);

        try {
            DatabaseTransactionService::run($idResponsable, function () use ($proyecto) {
                Gate::authorize('delete', Proyecto::on('escritor')->findOrFail($proyecto->id_proyecto));
                DB::connection('escritor')->table('proyecto')
                    ->where('id_proyecto', $proyecto->id_proyecto)
                    ->delete();
            }, $motivo, proyectosIds: [$proyecto->id_proyecto]);
        } catch (QueryException $e) {
            // Manejo de restricción de clave foránea (ON DELETE RESTRICT)
            if ((int) ($e->errorInfo[1] ?? 0) === 1451) {
                if (request()->wantsJson()) {
                    return response()->json(['error' => "No se puede eliminar el proyecto {$codigoPgd} porque tiene hitos o avances presupuestales asociados. Debe desvincularlos primero."], 422);
                }
                return redirect()->route('proyectos.index')
                    ->with('error', "No se puede eliminar el proyecto {$codigoPgd} porque tiene hitos o avances presupuestales asociados. Debe desvincularlos primero.");
            }
            throw $e;
        }

        if (request()->wantsJson()) {
            return response()->json(['mensaje' => "Proyecto {$codigoPgd} eliminado correctamente."], 200);
        }

        return redirect()->route('proyectos.index')
            ->with('success', "Proyecto {$codigoPgd} eliminado correctamente.");
    }

    /**
     * Realiza el cierre formal del proyecto verificando la Regla R3.
     */
    public function cerrar(CerrarProyectoRequest $request, Proyecto $proyecto): mixed
    {
        $idResponsable = Auth::id();
        $motivo = "Cierre formal de proyecto PGD {$proyecto->codigo_pgd}";

        // Regla configurable: sin acta adjunta y beneficios planificados no se cierra (parámetro exigir_acta_cierre).
        if (($faltante = $this->requisitoCierreFaltante($proyecto)) !== null) {
            if ($request->wantsJson()) {
                return response()->json(['error' => $faltante], 422);
            }
            return redirect()->route('proyectos.show', $proyecto)->with('error', 'No se pudo cerrar el proyecto: '.$faltante);
        }

        try {
            DatabaseTransactionService::run($idResponsable, function () use ($proyecto) {
                Gate::authorize('cerrar', Proyecto::on('escritor')->findOrFail($proyecto->id_proyecto));
                DB::connection('escritor')->table('proyecto')
                    ->where('id_proyecto', $proyecto->id_proyecto)
                    ->update([
                        'estado' => 'Cerrado',
                        'fecha_actualizacion' => now(),
                    ]);
            }, $motivo, proyectosIds: [$proyecto->id_proyecto]);
        } catch (QueryException $e) {
            if ($request->wantsJson()) {
                return response()->json(['error' => \App\Services\ErroresNegocio::mensaje($e)], 422);
            }
            return redirect()->route('proyectos.show', $proyecto)
                ->with('error', 'No se pudo cerrar el proyecto: ' . \App\Services\ErroresNegocio::mensaje($e));
        }

        if ($request->wantsJson()) {
            return response()->json(['mensaje' => 'Proyecto cerrado exitosamente']);
        }

        return redirect()->route('proyectos.show', $proyecto)
            ->with('success', "El proyecto {$proyecto->codigo_pgd} ha sido cerrado formalmente tras verificar el 100% de hitos de línea base concluidos.");
    }

    /**
     * Reabre un proyecto cerrado requiriendo motivo obligatorio (Solo Administrador).
     */
    public function reabrir(ReabrirProyectoRequest $request, Proyecto $proyecto): mixed
    {
        $idResponsable = Auth::id();
        $motivo = $request->motivo;

        try {
            DatabaseTransactionService::run($idResponsable, function () use ($proyecto) {
                Gate::authorize('reabrir', Proyecto::on('escritor')->findOrFail($proyecto->id_proyecto));
                DB::connection('escritor')->table('proyecto')
                    ->where('id_proyecto', $proyecto->id_proyecto)
                    ->update([
                        'estado' => 'En curso',
                        'fecha_actualizacion' => now(),
                    ]);
            }, $motivo, proyectosIds: [$proyecto->id_proyecto]);
        } catch (QueryException $e) {
            if ($request->wantsJson()) {
                return response()->json(['error' => \App\Services\ErroresNegocio::mensaje($e)], 422);
            }
            return redirect()->route('proyectos.show', $proyecto)
                ->with('error', 'Error al reabrir el proyecto: ' . \App\Services\ErroresNegocio::mensaje($e));
        }

        if ($request->wantsJson()) {
            return response()->json(['mensaje' => 'Proyecto reabierto exitosamente']);
        }

        return redirect()->route('proyectos.show', $proyecto)
            ->with('success', "El proyecto {$proyecto->codigo_pgd} ha sido reabierto exitosamente. Motivo registrado en la bitácora.");
    }

    private function requisitoCierreFaltante(Proyecto $proyecto): ?string
    {
        if ((int) (\App\Services\Gestion\AlertasService::parametros()['exigir_acta_cierre'] ?? 0) !== 1) {
            return null;
        }
        $db = DB::connection('lector');
        $faltan = [];
        if (!$db->table('documento_proyecto')->where('id_proyecto', $proyecto->id_proyecto)->where('tipo', 'Acta')->exists()) {
            $faltan[] = 'un acta adjunta';
        }
        if (!$db->table('beneficio_proyecto')->where('id_proyecto', $proyecto->id_proyecto)->exists()) {
            $faltan[] = 'al menos un beneficio planificado';
        }
        return $faltan === [] ? null : 'falta '.implode(' y ', $faltan).'.';
    }
}
