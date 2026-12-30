<?php

namespace App\Services\Rag;

use App\Models\Proyecto;
use App\Models\Responsable;
use App\Services\Gestion\AlertasService;
use App\Services\Gestion\PriorizacionService;
use App\Services\IndicadoresService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Datos vivos de cartera para el RAG: consultas predefinidas de solo lectura sobre la cartera,
 * retrasos, riesgos, priorización, alertas preventivas y compras Odoo.
 * El modelo nunca escribe SQL; cada proyecto pasa por ProyectoPolicy::view.
 */
class RagContextoCartera
{
    public function __construct(
        private IndicadoresService $indicadores,
        private AlertasService $alertas,
        private PriorizacionService $priorizacion,
    ) {
    }

    /** @return array<int,array{origen:string,titulo:string,seccion:string,texto:string}> */
    public function fragmentos(Responsable $usuario): array
    {
        $datos = $this->indicadores->calcularCartera(['modo' => IndicadoresService::MODO_ULTIMO_REPORTE]);
        $r = $datos['resumen'];
        $fragmentos = [[
            'origen' => 'cartera',
            'titulo' => 'Datos vivos de la cartera PGD',
            'seccion' => 'Resumen de indicadores',
            'texto' => sprintf(
                "Cartera PGD de Electrocentro (modo último reporte por proyecto, revisión de datos v%d). Total de proyectos: %d. Monto total de cartera: S/ %s. Estados: %s. Indicador 1 avance de hitos de línea base: %s. Indicador 2 proyectos con retraso: %s. Indicador 3 desviación presupuestal: %s.",
                $datos['contexto']['revision_datos'], $r['total_proyectos'], number_format((float) $r['monto_total_cartera'], 2),
                collect($r['conteo_estados'])->map(fn ($n, $e) => "{$e} {$n}")->implode(', '),
                $r['avance_hitos']['valor_formateado'] ?? 'Sin datos',
                $r['proyectos_retraso']['valor_formateado'] ?? 'Sin datos',
                $r['desviacion_presupuestal']['valor_formateado'] ?? 'Sin datos'
            ),
        ]];

        $visibles = [];
        $retrasados = [];
        $directorio = [];
        $porEstado = [];

        foreach ($datos['proyectos'] as $p) {
            $modelo = new Proyecto();
            $modelo->id_proyecto = $p['id_proyecto'];
            $modelo->id_responsable = $p['responsable']['id_responsable'];
            if (!Gate::forUser($usuario)->allows('view', $modelo)) {
                continue;
            }
            $visibles[(int) $p['id_proyecto']] = $p;
            $f = $p['financiero'];

            if ($p['hitos']['con_retraso']) {
                $nVenc = (int) $p['hitos']['vencidos_lb'];
                $etiqHitos = $nVenc === 1 ? '1 hito vencido' : "{$nVenc} hitos vencidos";
                $retrasados[] = "Proyecto {$p['codigo_pgd']}, {$p['nombre']}: {$etiqHitos}, avance {$p['hitos']['avance_formateado']}, responsable {$p['responsable']['nombre']}";
            }
            $porEstado[$p['estado']][] = "Proyecto {$p['codigo_pgd']}, {$p['nombre']}";
            $directorio[] = sprintf(
                "%s %s [%s, S/ %s, resp. %s, avance %s, desv. %s]",
                $p['codigo_pgd'], $p['nombre'], $p['estado'],
                number_format($p['monto'], 2), $p['responsable']['nombre'], $p['hitos']['avance_formateado'],
                $f['desviacion_formateada'] ?? 'Sin datos'
            );

            $fragmentos[] = [
                'origen' => 'cartera',
                'titulo' => 'Datos vivos de la cartera PGD',
                'seccion' => "Proyecto {$p['codigo_pgd']}",
                'texto' => sprintf(
                    "Proyecto %s: %s. Estado: %s. Objetivo %s. Responsable: %s. Monto: S/ %s. Periodo %s-%s. Hitos de línea base concluidos %d de %d (avance %s; vencidos %d; con retraso: %s). Último corte presupuestal: %s; planificado S/ %s; gasto acumulado S/ %s; desviación %s.",
                    $p['codigo_pgd'], $p['nombre'], $p['estado'], $p['objetivo']['codigo'], $p['responsable']['nombre'],
                    number_format($p['monto'], 2), $p['anio_inicio'], $p['anio_fin'],
                    $p['hitos']['concluidos_lb'], $p['hitos']['total_lb'], $p['hitos']['avance_formateado'],
                    $p['hitos']['vencidos_lb'], $p['hitos']['con_retraso'] ? 'sí' : 'no',
                    $f['fecha_reporte'] ?? 'sin corte',
                    $f['presupuesto_planificado'] !== null ? number_format((float) $f['presupuesto_planificado'], 2) : 'sin dato',
                    $f['gasto_acumulado'] !== null ? number_format((float) $f['gasto_acumulado'], 2) : 'sin dato',
                    $f['desviacion_formateada'] ?? 'Sin datos'
                ),
            ];
        }

        $fragmentos[] = [
            'origen' => 'cartera',
            'titulo' => 'Datos vivos de la cartera PGD',
            'seccion' => 'Proyectos con retraso',
            'texto' => 'Proyectos con retraso (atrasados, con hitos vencidos) en el último corte: '.count($retrasados).'. '
                .($retrasados === [] ? 'Ningún proyecto que usted puede consultar tiene retraso.' : implode('. ', $retrasados).'.'),
        ];

        foreach (['Pendiente' => 'pendientes', 'En curso' => 'en curso', 'Cerrado' => 'cerrados'] as $estado => $plural) {
            $lista = $porEstado[$estado] ?? [];
            if ($lista !== []) {
                $fragmentos[] = [
                    'origen' => 'cartera',
                    'titulo' => 'Datos vivos de la cartera PGD',
                    'seccion' => "Proyectos {$plural}",
                    'texto' => "Proyectos {$plural} (estado {$estado}): ".count($lista).'. '.implode('. ', $lista).'.',
                ];
            }
        }

        if ($visibles !== []) {
            $fragmentos[] = [
                'origen' => 'cartera',
                'titulo' => 'Datos vivos de la cartera PGD',
                'seccion' => 'Directorio completo de proyectos de la cartera',
                'texto' => sprintf(
                    "Cartera PGD visible (%d proyectos con estado, monto, avance y desviación): %s.",
                    count($directorio),
                    implode('; ', $directorio)
                ),
            ];

            $idsVisibles = array_keys($visibles);
            $this->agregarRiesgos($fragmentos, $idsVisibles, $visibles);
            $this->agregarPriorizacion($fragmentos, $idsVisibles);
            $this->agregarAlertas($fragmentos, $usuario);
            $this->agregarOdoo($fragmentos, $idsVisibles, $visibles);
        }

        return $fragmentos;
    }

    private function agregarRiesgos(array &$fragmentos, array $idsVisibles, array $visibles): void
    {
        try {
            $riesgos = DB::connection('lector')->table('riesgo_proyecto')
                ->whereIn('id_proyecto', $idsVisibles)
                ->where('estado', '<>', 'Cerrado')
                ->orderByDesc('exposicion')
                ->limit(10)
                ->get();
            if ($riesgos->isEmpty()) {
                return;
            }
            $params = AlertasService::parametros();
            $detalle = $riesgos->map(function ($r) use ($visibles, $params) {
                $cod = $visibles[(int) $r->id_proyecto]['codigo_pgd'] ?? (string) $r->id_proyecto;
                $nivel = AlertasService::nivelRiesgo((int) $r->exposicion, $params);
                return sprintf(
                    "Proyecto %s (%s, nivel %s, exposición %d/25, estado %s): %s. Plan: %s",
                    $cod, $r->tipo, $nivel, (int) $r->exposicion, $r->estado, $r->descripcion, $r->plan_respuesta
                );
            })->implode('; ');
            $fragmentos[] = [
                'origen' => 'cartera',
                'titulo' => 'Datos vivos de gestión gerencial',
                'seccion' => 'Matriz de riesgos e incidencias abiertas',
                'texto' => sprintf("Riesgos e incidencias abiertas en proyectos visibles (%d): %s.", $riesgos->count(), $detalle),
            ];
        } catch (\Throwable $e) {
            // Esquema sin tabla de riesgos.
        }
    }

    private function agregarPriorizacion(array &$fragmentos, array $idsVisibles): void
    {
        try {
            $ranking = $this->priorizacion->ranking();
            $filas = $ranking['filas']->whereIn('id_proyecto', $idsVisibles)->values();
            if ($filas->isEmpty()) {
                return;
            }
            $evaluados = $filas->where('completo', true)->values();
            $pendientes = $filas->where('completo', false)->count();
            $top = $evaluados->map(fn ($f, $idx) => sprintf(
                "#%d Proyecto %s (%s): %.2f/100 [%s]",
                $idx + 1, $f['codigo_pgd'], $f['nombre'], $f['puntaje'], $f['estado']
            ))->implode('; ');
            $sens = $ranking['sensibilidad']['aplica']
                ? ($ranking['sensibilidad']['estable'] ? 'primer lugar estable ante ±10 % en pesos' : 'sensible en: '.implode(', ', $ranking['sensibilidad']['criterios']))
                : 'requiere al menos 2 proyectos evaluados';
            $fragmentos[] = [
                'origen' => 'cartera',
                'titulo' => 'Datos vivos de gestión gerencial',
                'seccion' => 'Ranking de priorización multicriterio',
                'texto' => sprintf(
                    "Priorización multicriterio (%d criterios vigentes): %d proyectos evaluados completamente y %d incompletos. %s Sensibilidad: %s.",
                    $ranking['vigentes']->count(), $evaluados->count(), $pendientes,
                    $top !== '' ? "Ranking actual: {$top}." : 'Aún no hay proyectos evaluados en todos los criterios.',
                    $sens
                ),
            ];
        } catch (\Throwable $e) {
            // Esquema sin tablas de priorización.
        }
    }

    private function agregarAlertas(array &$fragmentos, Responsable $usuario): void
    {
        try {
            $soloResp = $usuario->perfil === 'Responsable' ? (int) $usuario->id_responsable : null;
            $res = $this->alertas->generar(null, $soloResp);
            if ($res['resumen']['total'] === 0) {
                return;
            }
            $tipos = collect($res['resumen']['por_tipo'])->map(fn ($n, $t) => "{$t}: {$n}")->implode(', ');
            $principales = $res['alertas']->take(6)->map(fn ($a) => sprintf(
                "[%s] Proyecto %s — %s: %s",
                $a->severidad, $a->codigo_pgd, $a->tipo, $a->detalle
            ))->implode('; ');
            $fragmentos[] = [
                'origen' => 'cartera',
                'titulo' => 'Datos vivos de gestión gerencial',
                'seccion' => 'Alertas preventivas activas',
                'texto' => sprintf(
                    "Alertas preventivas al %s: %d alertas en %d proyectos (Alta %d, Media %d, Baja %d). Por tipo: %s. Principales alertas: %s.",
                    $res['fecha'], $res['resumen']['total'], $res['resumen']['proyectos'],
                    $res['resumen']['por_severidad']['ALTA'], $res['resumen']['por_severidad']['MEDIA'], $res['resumen']['por_severidad']['BAJA'],
                    $tipos, $principales
                ),
            ];
        } catch (\Throwable $e) {
            // Esquema sin alertas.
        }
    }

    private function agregarOdoo(array &$fragmentos, array $idsVisibles, array $visibles): void
    {
        try {
            // Cada fila es una línea de una orden; el importe puede faltar en el CSV de Odoo.
            $compras = DB::connection('lector')->table('abastecimiento_compra')
                ->whereIn('id_proyecto', $idsVisibles)
                ->orderByDesc('fecha_orden')
                ->orderByDesc('id_abastecimiento')
                ->get();
            if ($compras->isEmpty()) {
                return;
            }
            $detalle = $compras->take(10)->map(fn ($c) => sprintf(
                'Orden %s del %s (Proyecto %s, %s, %s): importe %s, comprado %s, recibido %s, pendiente %s%s',
                $c->orden_compra, $c->fecha_orden ?? 'fecha no registrada', $visibles[(int) $c->id_proyecto]['codigo_pgd'], $c->proveedor, $c->producto,
                $c->importe_total !== null ? 'S/ '.number_format((float) $c->importe_total, 2) : 'no registrado',
                number_format((float) $c->cantidad_comprada, 2), number_format((float) $c->cantidad_recibida, 2), number_format((float) $c->saldo_pendiente, 2),
                ((float) $c->saldo_pendiente > 0 && $c->fecha_prevista ? ', entrega prevista '.$c->fecha_prevista : '')
                .collect(json_decode((string) $c->recepciones, true) ?: [])->map(fn ($r) => ", {$r['tipo']} {$r['documento']} ".($r['hecha'] ? 'hecha' : 'pendiente')." por {$r['cantidad']}")->implode('')
            ))->implode('; ');
            $fragmentos[] = [
                'origen' => 'cartera',
                'titulo' => 'Datos vivos de abastecimiento Odoo',
                'seccion' => 'Órdenes de compra importadas desde Odoo',
                'texto' => sprintf(
                    'Compras y recepciones de Odoo en proyectos visibles: %d línea(s) de compra, %d con saldo pendiente de recibir, importe registrado S/ %s. %s: %s.',
                    $compras->count(), $compras->filter(fn ($c) => (float) $c->saldo_pendiente > 0)->count(),
                    number_format((float) $compras->sum('importe_total'), 2),
                    $compras->count() > 10 ? 'Las 10 más recientes' : 'Detalle', $detalle
                ),
            ];
        } catch (\Throwable $e) {
            // Esquema sin tabla de abastecimiento.
        }
    }
}
