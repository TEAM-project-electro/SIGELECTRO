<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ObjetivoGdSeeder extends Seeder
{
    /**
     * Carga de los 6 Objetivos de Gobierno Digital del PGD 2023-2026.
     * Idempotente por código de objetivo.
     */
    public function run(): void
    {
        $objetivos = [
            [
                'codigo' => 'OGD 01',
                'descripcion' => 'Reforzar la cultura organizacional, con desarrollo de competencias en transformación/gobierno digital y de calidad de servicio, orientados a la mejora de la experiencia del ciudadano',
            ],
            [
                'codigo' => 'OGD 02',
                'descripcion' => 'Optimizar procesos, establecer políticas, procedimientos, metodologías y estándares',
            ],
            [
                'codigo' => 'OGD 03',
                'descripcion' => 'Fortalecer y modernizar la infraestructura tecnológica',
            ],
            [
                'codigo' => 'OGD 04',
                'descripcion' => 'Mejora continua del Sistema de Seguridad de la Información',
            ],
            [
                'codigo' => 'OGD 05',
                'descripcion' => 'Sistemas de información con datos de calidad para decidir',
            ],
            [
                'codigo' => 'OGD 06',
                'descripcion' => 'Implementar servicios digitales que permitan una experiencia satisfactoria en las interacciones con los ciudadanos y los grupos de interés',
            ],
        ];

        foreach ($objetivos as $item) {
            DB::connection('escritor')->table('objetivo_gd')->updateOrInsert(
                ['codigo' => $item['codigo']],
                ['descripcion' => $item['descripcion']]
            );
        }
    }
}
