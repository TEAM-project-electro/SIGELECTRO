<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProyectoSeeder extends Seeder
{
    /**
     * Carga completa de los 19 proyectos oficiales de la cartera PGD 2023-2026 de Electrocentro S. A.
     * Monto total exacto: S/ 10,819,550.00 (PGD pág. 28 y Anexo B, págs. 43-59).
     * Los 10 proyectos con seguimiento activo/cerrado conservan sus hitos y cortes; los 9 proyectos
     * restantes del PGD se incorporan en estado Pendiente sin inventar avances ni gastos.
     * Idempotente por codigo_pgd.
     */
    public function run(): void
    {
        $idOgd = DB::connection('escritor')->table('objetivo_gd')->pluck('id_objetivo', 'codigo')->toArray();
        $idResp = DB::connection('escritor')->table('responsable')->pluck('id_responsable', 'usuario')->toArray();

        $proyectos = [
            [
                'codigo_pgd' => '001',
                'nombre' => 'Remodelación de Data Center',
                'ogd_codigo' => 'OGD 03',
                'monto' => 200000.00,
                'anio_inicio' => 2023,
                'anio_fin' => 2024,
                'estado' => 'Pendiente',
                'resp_usuario' => 'lrojas',
                'fuente' => 'Cartera PGD 2023 a 2026',
            ],
            [
                'codigo_pgd' => '002',
                'nombre' => 'Red de acceso Wifi Corporativo',
                'ogd_codigo' => 'OGD 03',
                'monto' => 250000.00,
                'anio_inicio' => 2023,
                'anio_fin' => 2024,
                'estado' => 'Pendiente',
                'resp_usuario' => 'lrojas',
                'fuente' => 'Cartera PGD 2023 a 2026',
            ],
            [
                'codigo_pgd' => '004',
                'nombre' => 'Implementación Sistema Grabación de voz y gestión de incidencias',
                'ogd_codigo' => 'OGD 05',
                'monto' => 100000.00,
                'anio_inicio' => 2023,
                'anio_fin' => 2024,
                'estado' => 'Pendiente',
                'resp_usuario' => 'aquispe',
                'fuente' => 'Cartera PGD 2023 a 2026',
            ],
            [
                'codigo_pgd' => '005',
                'nombre' => 'Equipos de ciberseguridad',
                'ogd_codigo' => 'OGD 04',
                'monto' => 500000.00,
                'anio_inicio' => 2023,
                'anio_fin' => 2024,
                'estado' => 'En curso',
                'resp_usuario' => 'aquispe',
                'fuente' => 'Cartera PGD 2023 a 2026',
            ],
            [
                'codigo_pgd' => '007',
                'nombre' => 'Switches LAN e industriales para oficinas y subestaciones',
                'ogd_codigo' => 'OGD 03',
                'monto' => 450000.00,
                'anio_inicio' => 2023,
                'anio_fin' => 2024,
                'estado' => 'Pendiente',
                'resp_usuario' => 'lrojas',
                'fuente' => 'Cartera PGD 2023 a 2026',
            ],
            [
                'codigo_pgd' => '008',
                'nombre' => 'Consola de gestión de equipos informáticos - Server',
                'ogd_codigo' => 'OGD 04',
                'monto' => 100000.00,
                'anio_inicio' => 2023,
                'anio_fin' => 2024,
                'estado' => 'Pendiente',
                'resp_usuario' => 'lrojas',
                'fuente' => 'Cartera PGD 2023 a 2026',
            ],
            [
                'codigo_pgd' => '010',
                'nombre' => 'Servicio Software Factory (FONAFE 5)',
                'ogd_codigo' => 'OGD 05',
                'monto' => 2383550.00,
                'anio_inicio' => 2023,
                'anio_fin' => 2026,
                'estado' => 'En curso',
                'resp_usuario' => 'aquispe',
                'fuente' => 'Cartera PGD 2023 a 2026',
            ],
            [
                'codigo_pgd' => '011',
                'nombre' => 'Enlaces de fibra óptica en subestaciones',
                'ogd_codigo' => 'OGD 03',
                'monto' => 2500000.00,
                'anio_inicio' => 2023,
                'anio_fin' => 2025,
                'estado' => 'En curso',
                'resp_usuario' => 'lrojas',
                'fuente' => 'Cartera PGD 2023 a 2026',
            ],
            [
                'codigo_pgd' => '013',
                'nombre' => 'Implementación de SAP S/4 HANA',
                'ogd_codigo' => 'OGD 06',
                'monto' => 2000000.00,
                'anio_inicio' => 2023,
                'anio_fin' => 2026,
                'estado' => 'En curso',
                'resp_usuario' => 'lrojas',
                'fuente' => 'Cartera PGD 2023 a 2026',
            ],
            [
                'codigo_pgd' => '014',
                'nombre' => 'Actualización del marco de gobierno e incorporación del Comité de Gobierno Digital',
                'ogd_codigo' => 'OGD 02',
                'monto' => 120000.00,
                'anio_inicio' => 2023,
                'anio_fin' => 2023,
                'estado' => 'En curso', // Se cierra en SeguimientoSeeder tras registrar sus hitos cerrados
                'resp_usuario' => 'aquispe',
                'fuente' => 'Cartera PGD 2023 a 2026',
            ],
            [
                'codigo_pgd' => '017',
                'nombre' => 'Fortalecimiento de las competencias digitales del personal',
                'ogd_codigo' => 'OGD 01',
                'monto' => 300000.00,
                'anio_inicio' => 2023,
                'anio_fin' => 2026,
                'estado' => 'En curso',
                'resp_usuario' => 'aquispe',
                'fuente' => 'Cartera PGD 2023 a 2026',
            ],
            [
                'codigo_pgd' => '018',
                'nombre' => 'Lanzar la estrategia digital de la entidad con los servidores públicos internos y medios externos',
                'ogd_codigo' => 'OGD 01',
                'monto' => 150000.00,
                'anio_inicio' => 2023,
                'anio_fin' => 2023,
                'estado' => 'Pendiente',
                'resp_usuario' => 'aquispe',
                'fuente' => 'Cartera PGD 2023 a 2026',
            ],
            [
                'codigo_pgd' => '019',
                'nombre' => 'Implementar la página web DISTRILUZ en la Plataforma Digital Única del Estado Peruano GOB.PE',
                'ogd_codigo' => 'OGD 05',
                'monto' => 150000.00,
                'anio_inicio' => 2023,
                'anio_fin' => 2023,
                'estado' => 'Pendiente',
                'resp_usuario' => 'aquispe',
                'fuente' => 'Cartera PGD 2023 a 2026',
            ],
            [
                'codigo_pgd' => '020',
                'nombre' => 'Transición al protocolo IPv6',
                'ogd_codigo' => 'OGD 03',
                'monto' => 400000.00,
                'anio_inicio' => 2023,
                'anio_fin' => 2025,
                'estado' => 'En curso',
                'resp_usuario' => 'lrojas',
                'fuente' => 'Cartera PGD 2023 a 2026',
            ],
            [
                'codigo_pgd' => '021',
                'nombre' => 'Incorporación de información geográfica de infraestructura eléctrica a la Plataforma Georreferenciada',
                'ogd_codigo' => 'OGD 05',
                'monto' => 96000.00,
                'anio_inicio' => 2023,
                'anio_fin' => 2023,
                'estado' => 'Pendiente',
                'resp_usuario' => 'aquispe',
                'fuente' => 'Cartera PGD 2023 a 2026',
            ],
            [
                'codigo_pgd' => '022',
                'nombre' => 'Publicación de datos abiertos en la Plataforma Nacional de Datos Abiertos',
                'ogd_codigo' => 'OGD 05',
                'monto' => 108000.00,
                'anio_inicio' => 2023,
                'anio_fin' => 2023,
                'estado' => 'En curso', // Se cierra en SeguimientoSeeder tras registrar sus hitos cerrados
                'resp_usuario' => 'aquispe',
                'fuente' => 'Cartera PGD 2023 a 2026',
            ],
            [
                'codigo_pgd' => '023',
                'nombre' => 'Implementación y certificación del sistema de gestión de seguridad de la información (NTP ISO/IEC 27001:2014)',
                'ogd_codigo' => 'OGD 04',
                'monto' => 212000.00,
                'anio_inicio' => 2023,
                'anio_fin' => 2023,
                'estado' => 'En curso', // Se cierra en SeguimientoSeeder tras registrar sus hitos cerrados
                'resp_usuario' => 'aquispe',
                'fuente' => 'Cartera PGD 2023 a 2026',
            ],
            [
                'codigo_pgd' => '024',
                'nombre' => 'Mesa de partes digital integrada al sistema de gestión documental',
                'ogd_codigo' => 'OGD 05',
                'monto' => 100000.00,
                'anio_inicio' => 2023,
                'anio_fin' => 2023,
                'estado' => 'En curso',
                'resp_usuario' => 'aquispe',
                'fuente' => 'Cartera PGD 2023 a 2026',
            ],
            [
                'codigo_pgd' => '029',
                'nombre' => 'Video vigilancia con tecnología IP y analítica para oficinas y subestaciones',
                'ogd_codigo' => 'OGD 05',
                'monto' => 700000.00,
                'anio_inicio' => 2023,
                'anio_fin' => 2024,
                'estado' => 'Pendiente',
                'resp_usuario' => 'lrojas',
                'fuente' => 'Cartera PGD 2023 a 2026',
            ],
        ];

        foreach ($proyectos as $p) {
            DB::connection('escritor')->table('proyecto')->updateOrInsert(
                ['codigo_pgd' => $p['codigo_pgd']],
                [
                    'nombre' => $p['nombre'],
                    'monto' => $p['monto'],
                    'anio_inicio' => $p['anio_inicio'],
                    'anio_fin' => $p['anio_fin'],
                    'estado' => $p['estado'],
                    'id_objetivo' => $idOgd[$p['ogd_codigo']],
                    'id_responsable' => $idResp[$p['resp_usuario']],
                    'fuente' => $p['fuente'],
                ]
            );
        }
    }
}
