<?php

namespace Tests\Feature;

use App\Models\Responsable;
use Database\Seeders\DemostracionGerencialSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Textos en español, páginas de error, hora local, respuesta del asistente y ejemplos demostrativos. */
class PulidoFinalTest extends TestCase
{
    private function usuario(string $usuario): Responsable
    {
        return Responsable::where('usuario', $usuario)->firstOrFail();
    }

    public function test_los_errores_de_validacion_se_muestran_en_espanol(): void
    {
        $json = $this->actingAs($this->usuario('msalas'))->postJson('/proyectos', [])->assertStatus(422)->json();
        $textos = implode(' ', array_merge([$json['message']], ...array_values($json['errors'])));

        $this->assertStringContainsString('es obligatorio', $textos);
        $this->assertStringNotContainsString('validation.', $textos);
        $this->assertStringNotContainsString('more error', $textos);
    }

    public function test_todas_las_reglas_usadas_tienen_mensaje_en_espanol(): void
    {
        $reglas = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(app_path('Http'), \FilesystemIterator::SKIP_DOTS)) as $archivo) {
            preg_match_all("/=>\s*(?:\[([^\]]*)\]|'([a-z_|:0-9,.]+)')/", file_get_contents($archivo->getPathname()), $m);
            foreach (array_merge($m[1], $m[2]) as $texto) {
                foreach (preg_split("/[|,'\s]+/", $texto) as $parte) {
                    $reglas[] = explode(':', $parte)[0];
                }
            }
        }
        $conocidas = array_keys(require base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php'));
        $propias = array_keys(require lang_path('es/validation.php'));
        $this->assertSame([], array_values(array_diff(array_intersect(array_unique($reglas), $conocidas), $propias)));
    }

    public function test_las_paginas_de_error_estan_en_espanol(): void
    {
        $this->get('/ruta-que-no-existe')->assertNotFound()->assertSee('No encontramos esta página')->assertSee('Volver al inicio');
        $this->actingAs($this->usuario('cgarcia'))->get('/usuarios')->assertForbidden()->assertSee('No tiene acceso a esta acción')
            ->assertDontSee('This action is unauthorized');

        foreach ([419, 422, 429, 500, 503] as $codigo) {
            Route::get("/prueba-error-{$codigo}", fn () => abort($codigo));
            $this->get("/prueba-error-{$codigo}")->assertStatus($codigo)->assertSee("Error {$codigo}");
        }
    }

    public function test_la_base_de_datos_usa_la_hora_de_lima(): void
    {
        foreach (['mysql', 'auth', 'lector', 'escritor', 'dw_etl'] as $conexion) {
            $hora = DB::connection($conexion)->selectOne('SELECT NOW() AS ahora')->ahora;
            $this->assertEqualsWithDelta(now('America/Lima')->getTimestamp(), \Illuminate\Support\Carbon::parse($hora, 'America/Lima')->getTimestamp(), 5, $conexion);
        }
    }

    public function test_el_asistente_local_responde_con_el_dato_y_su_cita(): void
    {
        config(['rag.gemini.api_key' => null]);
        $preguntar = fn (string $p) => $this->actingAs($this->usuario('msalas'))->postJson('/asistente/preguntar', ['pregunta' => $p])->assertOk()->json();

        $r = $preguntar('¿Qué proyectos tienen retraso?');
        $this->assertStringContainsString('[F1]', $r['respuesta']);
        $this->assertStringContainsString('Proyecto 005', $r['respuesta']);

        $r = $preguntar('¿Cuál es el estado del proyecto 013?');
        $this->assertStringContainsString('Estado: En curso', $r['respuesta']);
        $this->assertStringContainsString('SAP', $r['respuesta']);
    }

    public function test_los_ejemplos_demostrativos_estan_marcados_y_no_se_duplican(): void
    {
        $db = DB::connection('escritor');
        $tablas = ['riesgo_proyecto', 'evaluacion_priorizacion', 'hito_peso', 'compromiso_presupuestal', 'beneficio_proyecto'];
        $contar = fn () => array_map(fn ($t) => $db->table($t)->count(), $tablas);

        $db->beginTransaction();
        try {
            (new DemostracionGerencialSeeder())->run();
            $primera = $contar();
            (new DemostracionGerencialSeeder())->run();
            $this->assertSame($primera, $contar());
            $this->assertNotContains(0, $primera);
            $this->assertSame(0, $db->table('riesgo_proyecto')->where('descripcion', 'not like', '[Demostrativo]%')->count());
            $this->assertSame(0, $db->table('evaluacion_priorizacion')->where('sustento', 'not like', '[Demostrativo]%')->count());
            $this->assertSame(0, $db->table('compromiso_presupuestal')->where('documento', 'not like', 'DEMO-%')->count());
            foreach ($db->select('SELECT h.id_proyecto, SUM(w.peso) AS total FROM hito_peso w JOIN hito h USING (id_hito) GROUP BY h.id_proyecto') as $fila) {
                $this->assertEquals(100, $fila->total);
            }
        } finally {
            $db->rollBack();
        }
    }
}
