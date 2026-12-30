<?php

namespace App\Support;

use App\Services\Gestion\AlertasService;
use Illuminate\Support\Facades\Auth;

/** Menú lateral, ruta de navegación de la cabecera y contador de alertas del marco común. */
class Navegacion
{
    /** @return array<string, list<array{ruta:string, activo:string|array, texto:string, icono:string}>> */
    public static function grupos(): array
    {
        $grupos = [
            'Seguimiento' => [
                ['ruta' => 'tablero', 'activo' => 'tablero*', 'texto' => 'Tablero', 'icono' => 'layout-dashboard'],
                ['ruta' => 'proyectos.index', 'activo' => ['proyectos*', 'hitos*', 'avances*', 'abastecimiento*'], 'texto' => 'Proyectos', 'icono' => 'folder-kanban'],
                ['ruta' => 'alertas.index', 'activo' => 'alertas*', 'texto' => 'Alertas', 'icono' => 'bell-ring'],
            ],
            'Decisión' => [
                ['ruta' => 'priorizacion.index', 'activo' => 'priorizacion*', 'texto' => 'Priorización', 'icono' => 'list-ordered'],
                ['ruta' => 'riesgos.index', 'activo' => 'riesgos*', 'texto' => 'Riesgos', 'icono' => 'shield-alert'],
                ['ruta' => 'asistente.index', 'activo' => 'asistente*', 'texto' => 'Asistente', 'icono' => 'bot'],
                ['ruta' => 'reportes.index', 'activo' => 'reportes*', 'texto' => 'Reportes', 'icono' => 'file-chart-column'],
            ],
        ];
        if (Auth::user()?->esAdmin()) {
            $grupos['Administración'] = [
                ['ruta' => 'objetivos.index', 'activo' => 'objetivos*', 'texto' => 'Objetivos PGD', 'icono' => 'target'],
                ['ruta' => 'usuarios.index', 'activo' => 'usuarios*', 'texto' => 'Usuarios', 'icono' => 'users'],
                ['ruta' => 'auditoria.index', 'activo' => 'auditoria*', 'texto' => 'Registro de cambios', 'icono' => 'history'],
            ];
        }

        return $grupos;
    }

    /** @return array{0:string, 1:?string, 2:bool, 3:?string} grupo o módulo, su enlace, si es la portada del módulo y el texto de la portada */
    public static function ubicacion(): array
    {
        foreach (self::grupos() as $grupo => $enlaces) {
            foreach ($enlaces as $e) {
                if (request()->routeIs($e['ruta'])) {
                    return [$grupo, null, true, $e['texto']];
                }
                if (request()->routeIs($e['activo'])) {
                    return [$e['texto'], route($e['ruta']), false, null];
                }
            }
        }

        return request()->routeIs('perfil*') ? ['Mi cuenta', route('perfil.show'), false, null] : ['SIGELECTRO', null, false, null];
    }

    /** Total de alertas a hoy: el mismo que muestra la pantalla Alertas. Nunca impide cargar una página. */
    public static function totalAlertas(): int
    {
        return (int) rescue(fn () => app(AlertasService::class)->generar()['resumen']['total'], 0, false);
    }

    /** Preguntas sugeridas en el asistente flotante, según la página en que está el usuario. @return list<string> */
    public static function sugerenciasAsistente(): array
    {
        $proyecto = request()->route('proyecto');
        if ($proyecto instanceof \App\Models\Proyecto) {
            return ["¿Cuál es el estado del proyecto {$proyecto->codigo_pgd}?", '¿Qué requisitos debe cumplir un proyecto para cerrarse?', '¿Cómo se calcula la desviación presupuestal?'];
        }

        return match (true) {
            request()->routeIs('tablero') => ['¿Cómo se calcula la desviación presupuestal?', '¿Qué diferencia hay entre corte común y último reporte?', '¿Qué proyectos presentan retraso?'],
            request()->routeIs('usuarios*', 'auditoria*') => ['¿Qué puede hacer el perfil Consulta?', '¿Qué puede hacer el perfil Responsable?'],
            default => ['¿Qué proyectos presentan retraso?', '¿Cuál es el estado del proyecto 005?', '¿Qué requisitos debe cumplir un proyecto para cerrarse?'],
        };
    }

    public static function iniciales(string $nombre): string
    {
        $partes = preg_split('/\s+/', trim($nombre));

        return mb_strtoupper(mb_substr($partes[0] ?? 'U', 0, 1).mb_substr($partes[1] ?? '', 0, 1));
    }
}
