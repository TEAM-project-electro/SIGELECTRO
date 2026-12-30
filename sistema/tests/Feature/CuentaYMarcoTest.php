<?php

namespace Tests\Feature;

use App\Models\Responsable;
use App\Services\Gestion\AlertasService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Marco común (cabecera, barra lateral), cuenta propia y gráficos del tablero. */
class CuentaYMarcoTest extends TestCase
{
    private function usuario(string $usuario): Responsable
    {
        return Responsable::where('usuario', $usuario)->firstOrFail();
    }

    public function test_el_menu_de_la_cuenta_lleva_a_paginas_que_existen_para_todos_los_perfiles(): void
    {
        foreach (['msalas', 'aquispe', 'cgarcia'] as $nombre) {
            $usuario = $this->usuario($nombre);
            $this->actingAs($usuario)->get('/tablero')->assertOk()
                ->assertSee(route('perfil.show'))->assertSee(route('perfil.cuenta.edit'))->assertSee(route('perfil.clave.edit'))->assertSee(route('logout'))
                ->assertSee('Contraer la barra lateral')->assertSee('Expandir la barra lateral');
            $this->get('/perfil')->assertOk()->assertSee($usuario->nombre)->assertSee($usuario->area);
            $this->get('/perfil/cuenta')->assertOk()->assertSee('value="'.e($usuario->area).'"', false);
            $this->get('/perfil/clave')->assertOk();
        }
    }

    public function test_todos_los_modulos_muestran_autores_escuela_y_fecha_de_actualizacion(): void
    {
        $ver = function (string $ruta): void {
            $respuesta = $this->get($ruta)->assertOk()->assertSee(config('autoria.escuela'))->assertSee('Última actualización');
            foreach (config('autoria.autores') as $autor) {
                $respuesta->assertSee($autor);
            }
        };
        $ver('/login');
        $this->actingAs($this->usuario('msalas'));
        foreach (['tablero', 'proyectos', 'objetivos', 'alertas', 'priorizacion', 'riesgos', 'reportes', 'asistente', 'usuarios', 'auditoria', 'perfil'] as $modulo) {
            $ver('/'.$modulo);
        }
    }

    public function test_las_paginas_de_la_cuenta_exigen_sesion(): void
    {
        $this->get('/perfil')->assertRedirect('/login');
        $this->get('/perfil/cuenta')->assertRedirect('/login');
        $this->put('/perfil/cuenta', ['nombre' => 'X', 'area' => 'Y'])->assertRedirect('/login');
    }

    public function test_cada_usuario_edita_solo_su_nombre_y_area_y_queda_auditado(): void
    {
        $usuario = $this->usuario('cgarcia');
        $otro = $this->usuario('msalas');
        try {
            $this->actingAs($usuario)->put('/perfil/cuenta', [
                'nombre' => 'Carlos García Prueba', 'area' => $usuario->area,
                'perfil' => 'Administrador', 'usuario' => 'intruso', 'activo' => 0, 'id_responsable' => $otro->id_responsable,
            ])->assertRedirect()->assertSessionHas('success');

            $actual = Responsable::findOrFail($usuario->id_responsable);
            $this->assertSame('Carlos García Prueba', $actual->nombre);
            $this->assertSame(['Consulta', 'cgarcia', true], [$actual->perfil, $actual->usuario, $actual->activo]);
            $this->assertSame($otro->nombre, Responsable::findOrFail($otro->id_responsable)->nombre);
            $this->assertTrue(DB::table('bitacora_cambio')->where('tabla_afectada', 'responsable')->where('id_registro', $usuario->id_responsable)
                ->where('id_responsable', $usuario->id_responsable)->where('valor_nuevo', 'like', '%Carlos García Prueba%')->exists());
        } finally {
            $this->actingAs($usuario)->put('/perfil/cuenta', ['nombre' => $usuario->nombre, 'area' => $usuario->area]);
        }
        $this->put('/perfil/cuenta', ['nombre' => '', 'area' => str_repeat('a', 81)])->assertSessionHasErrors(['nombre', 'area']);
    }

    public function test_la_campana_muestra_el_mismo_total_que_la_pantalla_de_alertas(): void
    {
        $total = app(AlertasService::class)->generar()['resumen']['total'];
        $this->actingAs($this->usuario('msalas'))->get('/alertas')->assertOk()->assertSee('aria-label="Alertas: '.$total.'"', false);
    }

    public function test_la_evolucion_compara_siempre_los_mismos_proyectos(): void
    {
        foreach (['', '&origen=DW'] as $origen) {
            $evolucion = $this->actingAs($this->usuario('msalas'))->get('/tablero?fecha_corte=2024-09-30'.$origen)->assertOk()->viewData('evolucion');
            $grupo = DB::table('avance_presupuestal')->where('fecha_reporte', '2024-09-30')->pluck('id_proyecto');
            $this->assertSame($grupo->count(), $evolucion['proyectos']);
            $this->assertNotEmpty($evolucion['puntos']);
            foreach ($evolucion['puntos'] as $punto) {
                $filas = DB::table('avance_presupuestal')->where('fecha_reporte', $punto['fecha'])->whereIn('id_proyecto', $grupo)->get();
                $this->assertCount($grupo->count(), $filas);
                $this->assertEqualsWithDelta((float) $filas->sum('gasto_acumulado'), $punto['gasto'], 0.01);
            }
        }
    }

    public function test_un_proyecto_con_hitos_vencidos_se_muestra_con_retraso(): void
    {
        $this->actingAs($this->usuario('msalas'));
        $vencido = DB::table('hito as h')->join('proyecto as p', 'p.id_proyecto', '=', 'h.id_proyecto')->where('p.estado', 'En curso')
            ->where('h.en_linea_base', 1)->whereNull('h.fecha_cierre')->where('h.fecha_prevista', '<', now()->toDateString())->value('p.id_proyecto');
        $this->get('/proyectos/'.$vencido)->assertOk()->assertSee('Con retraso');
        $cerrado = DB::table('proyecto')->where('estado', 'Cerrado')->value('id_proyecto');
        $this->get('/proyectos/'.$cerrado)->assertOk()->assertDontSee('Con retraso');
    }
}
