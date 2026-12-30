<?php

namespace App\Http\Controllers;

use App\Models\BitacoraCambio;
use App\Models\Responsable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AuditoriaController extends Controller
{
    /**
     * Muestra el registro histórico de la bitácora técnica con filtros avanzados.
     * Solo accesible para el perfil Administrador.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', BitacoraCambio::class);

        $query = BitacoraCambio::query()->with(['responsable', 'motivoExtension']);

        // Filtro por tabla afectada
        if ($request->filled('tabla_afectada')) {
            $query->where('tabla_afectada', $request->tabla_afectada);
        }

        // Filtro por ID de registro
        if ($request->filled('id_registro')) {
            $query->where('id_registro', $request->id_registro);
        }

        // Filtro por Responsable / Actor
        if ($request->filled('id_responsable')) {
            $query->where('id_responsable', $request->id_responsable);
        }

        // Filtro por Rango de Fechas
        if ($request->filled('fecha_desde')) {
            $query->whereDate('fecha_hora', '>=', $request->fecha_desde);
        }
        if ($request->filled('fecha_hasta')) {
            $query->whereDate('fecha_hora', '<=', $request->fecha_hasta);
        }

        $porTipo = (clone $query)->selectRaw("CASE UPPER(campo) WHEN 'CREACION' THEN 'creacion' WHEN 'ELIMINACION' THEN 'eliminacion' ELSE 'modificacion' END as tipo, COUNT(*) as n")
            ->toBase()->groupBy('tipo')->pluck('n', 'tipo');

        match ($request->query('accion')) {
            'creacion' => $query->where('campo', 'CREACION'),
            'eliminacion' => $query->where('campo', 'ELIMINACION'),
            'modificacion' => $query->whereNotIn('campo', ['CREACION', 'ELIMINACION']),
            default => null,
        };

        $cambios = $query->orderByDesc('id_cambio')->paginate(25)->withQueryString();
        $responsables = Responsable::orderBy('nombre')->get();
        $objetivos = DB::connection('lector')->table('objetivo_gd')->pluck('codigo', 'id_objetivo');

        return view('auditoria.index', [
            'cambios' => $cambios,
            'responsables' => $responsables,
            'nombres' => $this->nombres($cambios->getCollection()),
            'conteos' => ['total' => $porTipo->sum(), 'creacion' => $porTipo['creacion'] ?? 0, 'modificacion' => $porTipo['modificacion'] ?? 0, 'eliminacion' => $porTipo['eliminacion'] ?? 0],
            // Convierte valores técnicos (números de otra tabla, 0 y 1) en texto para quien revisa.
            'valor' => fn (string $campo, ?string $v): string => match (true) {
                $v === null || $v === '' => 'Vacío',
                $campo === 'id_responsable' => $responsables->firstWhere('id_responsable', (int) $v)->nombre ?? "Usuario n.º $v",
                $campo === 'id_objetivo' => $objetivos[(int) $v] ?? "Objetivo n.º $v",
                $campo === 'activo' && in_array($v, ['0', '1'], true) => $v === '1' ? 'Activo' : 'Inactivo',
                $campo === 'en_linea_base' && in_array($v, ['0', '1'], true) => $v === '1' ? 'Sí' : 'No',
                default => $v,
            },
        ]);
    }

    /** Nombre legible de cada registro de la página, con una consulta por tabla. Los eliminados quedan sin nombre. */
    private function nombres(Collection $cambios): array
    {
        $db = DB::connection('lector');
        $delProyecto = fn (string $tabla, string $clave, string $texto) => fn ($ids) => $db->table("$tabla as t")->join('proyecto as p', 'p.id_proyecto', '=', 't.id_proyecto')
            ->whereIn("t.$clave", $ids)->select("t.$clave as id", DB::raw("CONCAT($texto, ' (PGD ', p.codigo_pgd, ')') as nombre"));
        $consultas = [
            'proyecto' => fn ($ids) => $db->table('proyecto')->whereIn('id_proyecto', $ids)->select('id_proyecto as id', DB::raw("CONCAT('PGD ', codigo_pgd, ': ', nombre) as nombre")),
            'objetivo_gd' => fn ($ids) => $db->table('objetivo_gd')->whereIn('id_objetivo', $ids)->select('id_objetivo as id', 'codigo as nombre'),
            'responsable' => fn ($ids) => $db->table('responsable')->whereIn('id_responsable', $ids)->select('id_responsable as id', 'nombre'),
            'criterio_priorizacion' => fn ($ids) => $db->table('criterio_priorizacion')->whereIn('id_criterio', $ids)->select('id_criterio as id', 'nombre'),
            'hito' => $delProyecto('hito', 'id_hito', 't.descripcion'),
            'hito_peso' => $delProyecto('hito', 'id_hito', 't.descripcion'),
            'avance_presupuestal' => $delProyecto('avance_presupuestal', 'id_avance', "CONCAT('Corte del ', t.fecha_reporte)"),
            'riesgo_proyecto' => $delProyecto('riesgo_proyecto', 'id_riesgo', 't.descripcion'),
            'beneficio_proyecto' => $delProyecto('beneficio_proyecto', 'id_beneficio', 't.indicador'),
            'compromiso_presupuestal' => $delProyecto('compromiso_presupuestal', 'id_compromiso', 't.documento'),
        ];

        return $cambios->groupBy('tabla_afectada')->intersectByKeys($consultas)
            ->map(fn ($grupo, $tabla) => $consultas[$tabla]($grupo->pluck('id_registro')->unique()->all())->pluck('nombre', 'id'))->all();
    }
}
