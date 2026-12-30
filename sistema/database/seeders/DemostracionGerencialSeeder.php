<?php

namespace Database\Seeders;

use App\Services\DatabaseTransactionService;
use App\Services\ImportadorOdooService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Ejemplos para mostrar los módulos gerenciales con contenido. NO son datos de la empresa:
 * cada texto empieza con «[Demostrativo]», cada compromiso con «DEMO-» y la bitácora guarda el motivo.
 *
 * Es opcional y no forma parte de DatabaseSeeder:
 *   php artisan db:seed --class=DemostracionGerencialSeeder --force
 *
 * Solo llena tablas vacías: nunca modifica ni mezcla lo que registre la organización.
 */
class DemostracionGerencialSeeder extends Seeder
{
    public const MARCA = '[Demostrativo]';
    private const MOTIVO = 'Ejemplo demostrativo: no es un dato oficial de la empresa';

    public function run(): void
    {
        $lector = DB::connection('escritor');
        $admin = (int) $lector->table('responsable')->where('perfil', 'Administrador')->where('activo', 1)->min('id_responsable');
        $proyectos = $lector->table('proyecto')->where('estado', '<>', 'Cerrado')->get()->keyBy('codigo_pgd');
        if ($admin === 0 || $proyectos->isEmpty()) {
            return;
        }

        DatabaseTransactionService::run($admin, function ($db) use ($proyectos) {
            foreach (['riesgos' => 'riesgo_proyecto', 'calificaciones' => 'evaluacion_priorizacion', 'pesos' => 'hito_peso',
                'compromisos' => 'compromiso_presupuestal', 'beneficios' => 'beneficio_proyecto'] as $metodo => $tabla) {
                if (!$db->table($tabla)->exists()) {
                    $this->$metodo($db, $proyectos);
                }
            }
        }, self::MOTIVO);

        $csv = base_path('../docs/odoo/odoo_sigelectro_p00001.csv');
        if (is_file($csv) && $proyectos->has('005') && !$lector->table('abastecimiento_compra')->exists()) {
            app(ImportadorOdooService::class)->confirmarDesdeCsv(file_get_contents($csv), $admin, 'DEMO_odoo_sigelectro_p00001.csv');
        }
    }

    private function riesgos($db, $proyectos): void
    {
        $filas = [
            ['005', 'Incidencia', 'La instalación en sede central no concluyó en la fecha prevista.', 4, 4, 'Reprogramar la instalación con el proveedor y revisar el avance cada semana.', 'En tratamiento', '2024-09-16'],
            ['010', 'Riesgo', 'Cambios de alcance pueden retrasar los paquetes de automatización.', 3, 4, 'Aprobar los cambios de alcance en comité antes de cada entrega.', 'Abierto', '2024-08-12'],
            ['011', 'Riesgo', 'Las lluvias pueden interrumpir los trabajos en subestaciones.', 3, 3, 'Programar los trabajos exteriores en meses secos.', 'Abierto', '2024-07-08'],
            ['013', 'Riesgo', 'Los datos maestros con errores pueden detener la migración a SAP.', 4, 5, 'Depurar los datos por módulo y hacer una migración de ensayo.', 'En tratamiento', '2024-07-22'],
            ['017', 'Riesgo', 'Baja asistencia del personal por carga operativa.', 2, 3, 'Ofrecer dos horarios y sesiones grabadas.', 'Abierto', '2024-06-10'],
            ['020', 'Riesgo', 'Equipos antiguos de sedes zonales sin soporte de IPv6.', 3, 4, 'Inventariar los equipos y priorizar su reemplazo.', 'Abierto', '2024-05-20'],
            ['024', 'Incidencia', 'La casilla electrónica no se puso en marcha en la fecha prevista.', 4, 3, 'Acordar una nueva fecha y probar con un grupo reducido.', 'En tratamiento', '2024-06-03'],
        ];
        foreach ($filas as [$codigo, $tipo, $descripcion, $probabilidad, $impacto, $plan, $estado, $fecha]) {
            if ($p = $proyectos->get($codigo)) {
                $db->table('riesgo_proyecto')->insert([
                    'id_proyecto' => $p->id_proyecto, 'tipo' => $tipo, 'descripcion' => self::MARCA.' '.$descripcion,
                    'probabilidad' => $probabilidad, 'impacto' => $impacto, 'id_responsable' => $p->id_responsable,
                    'plan_respuesta' => self::MARCA.' '.$plan, 'estado' => $estado, 'fecha_identificacion' => $fecha,
                ]);
            }
        }
    }

    private function calificaciones($db, $proyectos): void
    {
        // Mismo orden que los 12 criterios de GestionGerencialSeeder.
        $codigos = ['ESTR-ALIN', 'ESTR-NORM', 'SERV-CONT', 'SERV-USUA', 'ECON-BENE', 'ECON-OPER', 'ECON-PRES', 'EJEC-URGE', 'EJEC-RIES', 'EJEC-VIAB', 'EJEC-PREP', 'EJEC-RRHH'];
        $puntajes = [
            '005' => [5, 5, 4, 3, 3, 3, 4, 5, 2, 4, 4, 3],
            '010' => [4, 3, 2, 4, 4, 4, 3, 3, 3, 4, 4, 3],
            '011' => [4, 3, 5, 3, 3, 4, 3, 4, 3, 4, 4, 3],
            '013' => [5, 3, 2, 3, 5, 5, 3, 4, 1, 3, 3, 2],
            '017' => [4, 3, 1, 3, 2, 3, 4, 2, 4, 5, 4, 4],
            '020' => [3, 5, 2, 2, 2, 3, 4, 3, 3, 4, 3, 3],
            '024' => [4, 4, 1, 5, 3, 4, 3, 4, 3, 5, 4, 3],
        ];
        $criterios = $db->table('criterio_priorizacion')->pluck('id_criterio', 'codigo');
        foreach ($puntajes as $codigo => $valores) {
            foreach ($valores as $i => $puntaje) {
                if ($proyectos->has($codigo) && $criterios->has($codigos[$i])) {
                    $db->table('evaluacion_priorizacion')->insert([
                        'id_proyecto' => $proyectos[$codigo]->id_proyecto, 'id_criterio' => $criterios[$codigos[$i]], 'puntaje' => $puntaje,
                        'sustento' => self::MARCA.' Calificación de ejemplo. Reemplazar por la del Comité de Gobierno Digital.',
                        'id_responsable' => 1, // El trigger lo reemplaza por el autor de la transacción.
                    ]);
                }
            }
        }
    }

    private function pesos($db, $proyectos): void
    {
        // Suman 100 por proyecto y siguen el orden de la fecha prevista de los hitos de línea base.
        $pesos = ['005' => [60, 15, 25], '010' => [20, 40, 40], '011' => [100], '013' => [25, 35, 25, 15],
            '017' => [30, 35, 35], '020' => [25, 38, 37], '024' => [70, 30]];
        foreach ($pesos as $codigo => $valores) {
            if (!$proyectos->has($codigo)) {
                continue;
            }
            $hitos = $db->table('hito')->where('id_proyecto', $proyectos[$codigo]->id_proyecto)->where('en_linea_base', 1)
                ->orderBy('fecha_prevista')->orderBy('id_hito')->pluck('id_hito');
            if ($hitos->count() === count($valores)) {
                foreach ($hitos as $i => $idHito) {
                    $db->table('hito_peso')->insert(['id_hito' => $idHito, 'peso' => $valores[$i]]);
                }
            }
        }
    }

    private function compromisos($db, $proyectos): void
    {
        $filas = [
            ['005', 480000, '2024-07-15'], ['010', 1600000, '2024-05-15'], ['011', 2100000, '2024-04-10'], ['013', 1500000, '2024-03-20'],
            ['017', 230000, '2024-02-12'], ['020', 310000, '2024-02-28'], ['024', 85000, '2024-01-22'],
        ];
        foreach ($filas as [$codigo, $monto, $fecha]) {
            $p = $proyectos->get($codigo);
            if ($p && $monto <= (float) $p->monto) {
                $db->table('compromiso_presupuestal')->insert([
                    'id_proyecto' => $p->id_proyecto, 'documento' => "DEMO-{$codigo}-01", 'monto' => $monto, 'fecha' => $fecha,
                    'descripcion' => self::MARCA.' Contrato de ejemplo del proyecto.', 'id_responsable' => 1,
                ]);
            }
        }
    }

    private function beneficios($db, $proyectos): void
    {
        $filas = [
            ['005', 'Menos incidentes de seguridad.', 'Incidentes por mes', 'incidentes', 12, 4, 9],
            ['010', 'Trámites internos más rápidos.', 'Tiempo medio por trámite', 'horas', 48, 24, 36],
            ['011', 'Mayor disponibilidad de los enlaces.', 'Disponibilidad mensual', '%', 96, 99.5, 98],
            ['013', 'Cierre contable en menos días.', 'Duración del cierre mensual', 'días', 12, 5, null],
            ['017', 'Más personal con competencias digitales.', 'Personal certificado', '%', 15, 60, 35],
            ['020', 'Más servicios disponibles por IPv6.', 'Servicios web con IPv6', '%', 0, 100, 60],
            ['024', 'Más documentos recibidos por vía digital.', 'Documentos digitales', '%', 20, 80, 55],
        ];
        foreach ($filas as [$codigo, $descripcion, $indicador, $unidad, $base, $meta, $logrado]) {
            if ($p = $proyectos->get($codigo)) {
                $db->table('beneficio_proyecto')->insert([
                    'id_proyecto' => $p->id_proyecto, 'descripcion' => self::MARCA.' '.$descripcion, 'indicador' => $indicador, 'unidad' => $unidad,
                    'linea_base' => $base, 'meta' => $meta, 'valor_logrado' => $logrado, 'fecha_medicion' => $logrado === null ? null : '2024-09-30',
                    'observacion' => self::MARCA.' Valores de ejemplo.', 'id_responsable' => $p->id_responsable,
                ]);
            }
        }
    }
}
