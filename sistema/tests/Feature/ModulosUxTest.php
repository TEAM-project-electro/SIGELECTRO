<?php

namespace Tests\Feature;

use App\Http\Controllers\ReporteController;
use App\Models\Responsable;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Ventanas emergentes, paso previo del reporte, tablero, bitácora legible y permisos de cada acción. */
class ModulosUxTest extends TestCase
{
    private function como(string $usuario): static
    {
        return $this->actingAs(Responsable::where('usuario', $usuario)->firstOrFail());
    }

    private function idProyecto(string $codigo): int
    {
        return (int) DB::table('proyecto')->where('codigo_pgd', $codigo)->value('id_proyecto');
    }

    public function test_ninguna_pantalla_usa_los_avisos_del_navegador(): void
    {
        $archivos = new \RegexIterator(new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path())), '/\.(php|js)$/');
        foreach ($archivos as $archivo) {
            $this->assertDoesNotMatchRegularExpression('/(?<![\w.])(?:window\.)?(?:confirm|alert|prompt)\(/', file_get_contents($archivo->getPathname()), $archivo->getPathname());
        }
    }

    public function test_los_formularios_se_abren_en_ventana_y_tambien_como_pagina(): void
    {
        $id = $this->idProyecto('005');
        $hito = DB::table('hito')->where('id_proyecto', $id)->value('id_hito');
        $corte = DB::table('avance_presupuestal')->where('id_proyecto', $id)->value('id_avance');
        foreach (['/proyectos/crear', "/proyectos/{$id}/editar", "/proyectos/{$id}/hitos/crear", "/hitos/{$hito}/editar", "/proyectos/{$id}/avances/crear",
            "/avances/{$corte}/editar", '/riesgos/crear', "/priorizacion/proyectos/{$id}/calificar"] as $ruta) {
            $this->como('msalas')->get($ruta)->assertOk()->assertSee('id="menu-cuenta"', false);
            $this->como('msalas')->get($ruta.'?ventana=1')->assertOk()->assertSee('data-formulario', false)->assertDontSee('id="menu-cuenta"', false);
        }
    }

    public function test_solo_quien_gestiona_un_proyecto_abre_el_registro_de_riesgos(): void
    {
        $ajeno = $this->idProyecto('011'); // Titular: lrojas.
        $this->como('cgarcia')->get('/riesgos/crear')->assertForbidden();
        $this->como('cgarcia')->get('/riesgos')->assertOk()->assertDontSee('Registrar riesgo');
        $this->como('aquispe')->get('/riesgos/crear?ventana=1')->assertOk()->assertSee('Equipos de ciberseguridad')->assertDontSee('Enlaces de fibra óptica');
        $this->como('aquispe')->postJson('/riesgos', ['id_proyecto' => $ajeno, 'tipo' => 'Riesgo', 'descripcion' => 'Intento en proyecto ajeno', 'probabilidad' => 3,
            'impacto' => 3, 'id_responsable' => 1, 'plan_respuesta' => 'No debe guardarse'])->assertForbidden();
        $this->assertFalse(DB::table('riesgo_proyecto')->where('descripcion', 'Intento en proyecto ajeno')->exists());
    }

    public function test_solo_el_administrador_califica_un_proyecto(): void
    {
        $id = $this->idProyecto('005');
        $this->como('aquispe')->get("/priorizacion/proyectos/{$id}/calificar")->assertForbidden();
        $this->como('msalas')->get("/priorizacion/proyectos/{$id}/calificar")->assertOk()->assertSee('Guardar calificación');
        $this->como('msalas')->get("/priorizacion?proyecto={$id}")->assertRedirect("/priorizacion/proyectos/{$id}/calificar");
    }

    public function test_el_paso_previo_del_reporte_ofrece_contenido_y_formato(): void
    {
        $this->get('/reportes')->assertRedirect('/login');
        $respuesta = $this->como('cgarcia')->get('/reportes?estado=Cerrado')->assertOk()->assertSee('¿Qué debe incluir?')->assertSee('Hoja de cálculo (CSV)');
        foreach (ReporteController::SECCIONES as [$nombre]) {
            $respuesta->assertSee($nombre);
        }
    }

    public function test_el_reporte_incluye_solo_lo_elegido(): void
    {
        $elegido = http_build_query(['secciones' => ['objetivos', 'vencidos'], 'titulo' => 'Informe del comité', 'observaciones' => 'Revisar <b>plazos</b>', 'orientacion' => 'portrait']);
        $this->como('cgarcia')->get("/reportes/imprimir?{$elegido}")->assertOk()
            ->assertSee('Informe del comité')->assertSee('Revisar <b>plazos</b>')->assertSee('size: A4 portrait')
            ->assertSee('Resumen por objetivo')->assertSee('Hitos vencidos en la fecha evaluada')
            ->assertDontSee('Desviación Presupuestal')->assertDontSee('Detalle por proyecto')->assertDontSee('Riesgos abiertos al');

        $csv = $this->get("/reportes/csv?{$elegido}")->assertOk()->streamedContent();
        $this->assertStringContainsString('RESUMEN POR OBJETIVO', $csv);
        $this->assertStringContainsString('HITOS VENCIDOS EN LA FECHA EVALUADA', $csv);
        $this->assertStringNotContainsString('DETALLE INDIVIDUAL DE PROYECTOS', $csv);

        // Sin elegir nada, el reporte conserva su contenido habitual.
        $this->get('/reportes/imprimir')->assertSee('Desviación Presupuestal')->assertSee('Detalle por proyecto')->assertDontSee('Resumen por objetivo');
        $this->getJson('/reportes/imprimir?secciones[]=inventada')->assertUnprocessable();
    }

    public function test_los_vencidos_del_reporte_coinciden_con_el_tablero(): void
    {
        foreach (['', '&estado=Cerrado', '&modo=ULTIMO_REPORTE_POR_PROYECTO'] as $filtro) {
            $vencidos = $this->como('msalas')->get("/reportes/imprimir?secciones[]=vencidos{$filtro}")->assertOk()->viewData('vencidos');
            $tablero = $this->get('/tablero?'.ltrim($filtro, '&'))->assertOk()->viewData('datos')['proyectos'];
            $this->assertSame((int) array_sum(array_map(fn ($p) => $p['hitos']['vencidos_lb'], $tablero)), $vencidos->count(), "Filtro: {$filtro}");
        }
    }

    public function test_el_tablero_filtra_por_objetivo_y_limita_alertas_y_riesgos(): void
    {
        $objetivo = DB::table('objetivo_gd')->where('codigo', 'OGD 04')->value('id_objetivo');
        $respuesta = $this->como('msalas')->get("/tablero?id_objetivo={$objetivo}")->assertOk()->assertSee('Quitar filtros');
        $ids = collect($respuesta->viewData('datos')['proyectos'])->pluck('id_proyecto');
        $this->assertEqualsCanonicalizing(DB::table('proyecto')->where('id_objetivo', $objetivo)->pluck('id_proyecto')->all(), $ids->all());
        $this->assertTrue($respuesta->viewData('hoy')['riesgos']->every(fn ($g) => $ids->contains($g->id_proyecto)));
        $this->assertLessThan($this->get('/tablero')->viewData('hoy')['alertas'], $respuesta->viewData('hoy')['alertas']);
    }

    public function test_la_bitacora_muestra_nombres_y_filtra_por_tipo_de_cambio(): void
    {
        $this->como('msalas')->get('/auditoria?tabla_afectada=proyecto&accion=creacion&id_registro='.$this->idProyecto('005'))->assertOk()->assertSee('PGD 005: Equipos de ciberseguridad')->assertSee('Creación');
        $conteos = $this->get('/auditoria')->viewData('conteos');
        $this->assertSame(DB::table('bitacora_cambio')->count(), $conteos['total']);
        $this->assertSame($conteos['total'], $conteos['creacion'] + $conteos['modificacion'] + $conteos['eliminacion']);
        $this->assertSame($conteos['modificacion'], $this->get('/auditoria?accion=modificacion')->viewData('cambios')->total());
    }

    public function test_usuarios_muestra_sus_proyectos_y_desactivar_exige_motivo(): void
    {
        $id = Responsable::where('usuario', 'lrojas')->value('id_responsable');
        $usuarios = $this->como('msalas')->get('/usuarios')->assertOk()->viewData('usuarios');
        $this->assertSame(DB::table('proyecto')->where('id_responsable', $id)->count(), $usuarios->firstWhere('id_responsable', $id)->proyectos_count);
        $this->patchJson("/usuarios/{$id}/activo", ['activo' => 0, 'motivo_cambio' => ''])->assertUnprocessable();
        $this->assertSame(1, (int) DB::table('responsable')->where('id_responsable', $id)->value('activo'));
    }

    public function test_consulta_no_recibe_formularios_de_edicion(): void
    {
        $this->como('cgarcia')->get('/proyectos/'.$this->idProyecto('005'))->assertOk()
            ->assertDontSee('ventana-compromiso')->assertDontSee('ventana-documento')->assertDontSee('ventana-pesos')->assertDontSee('data-confirmar="¿Está', false);
        $this->get('/proyectos')->assertOk()->assertDontSee('Nuevo proyecto');
    }

    public function test_el_asistente_flotante_acompana_todas_las_paginas_menos_la_suya(): void
    {
        foreach (['/tablero', '/proyectos', '/alertas', '/riesgos', '/reportes'] as $ruta) {
            $this->como('cgarcia')->get($ruta)->assertOk()->assertSee('id="panel-asistente"', false);
        }
        $this->get('/asistente')->assertOk()->assertDontSee('id="panel-asistente"', false)->assertSee('Cómo usarlo');
    }

    public function test_el_reporte_dice_que_abarca_y_sus_totales_cuadran(): void
    {
        $r = $this->como('cgarcia')->get('/reportes/imprimir?secciones[]=indicadores&secciones[]=detalle')->assertOk()
            ->assertSee('(toda la cartera)')->assertSee('Lectura de los resultados')->assertSee('Tienen hitos vencidos los proyectos 005, 013 y 024.');
        $resumen = $r->viewData('datos')['resumen'];
        $filas = $r->viewData('por_estado')->flatten(1);
        $this->assertSame(['En curso', 'Pendiente', 'Cerrado'], $r->viewData('por_estado')->keys()->all());
        $this->assertCount($resumen['total_proyectos'], $filas);
        $this->assertEqualsWithDelta($resumen['monto_total_cartera'], $filas->sum('monto'), 0.001);
        $this->assertEqualsWithDelta($resumen['desviacion_presupuestal']['gasto_acumulado'], $filas->sum(fn ($p) => $p['financiero']['tiene_corte'] ? $p['financiero']['gasto_acumulado'] : 0), 0.001);

        $this->get('/reportes/imprimir?estado=Pendiente')->assertOk()->assertSee('(estado: Pendiente)')->assertDontSee('(toda la cartera)')->assertDontSee('Con retraso</span>', false);
        $this->get('/reportes/imprimir?q=zzzz')->assertOk()->assertSee('Ningún proyecto cumple los filtros.');
    }

    public function test_el_reporte_se_genera_en_blanco_y_negro_o_a_color(): void
    {
        $this->como('cgarcia')->get('/reportes')->assertOk()->assertSee('Tinta del reporte');
        $this->get('/reportes/imprimir')->assertOk()->assertSee('<main class="rep gris">', false)->assertDontSee('.rep.color', false);
        $this->get('/reportes/imprimir?tinta=color')->assertOk()->assertSee('<main class="rep color">', false)->assertSee('.rep.color', false);
        $this->getJson('/reportes/imprimir?tinta=neon')->assertUnprocessable();
    }
}
