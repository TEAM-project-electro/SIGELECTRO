<?php

namespace Tests\Feature;

use App\Models\Responsable;
use App\Services\RecuperacionClave;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Pantalla de ingreso y recuperación de contraseña con enlace temporal. */
class IngresoTest extends TestCase
{
    private const NUEVA = 'NuevaPrivadaDePrueba2026!';

    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'array']);
        Cache::flush();
    }

    private function usuario(string $usuario): Responsable
    {
        return Responsable::where('usuario', $usuario)->firstOrFail();
    }

    private function hash(int $id): string
    {
        return DB::connection('auth')->table('responsable')->where('id_responsable', $id)->value('clave_hash');
    }

    public function test_ingreso_muestra_ojo_recuperacion_y_carrusel_sin_texto_de_prototipo(): void
    {
        $this->get('/login')->assertOk()->assertSee('Iniciar Sesión')->assertSee('Ver la contraseña')
            ->assertSee(route('clave.olvidada'))->assertSee('aria-roledescription="carrusel"', false)
            ->assertDontSee('Prototipo')->assertDontSee('demostrativ', false);
    }

    public function test_el_pedido_no_revela_si_la_cuenta_existe(): void
    {
        foreach (['aquispe', 'no_existe'] as $usuario) {
            $this->post('/clave/olvidada', ['usuario' => $usuario])->assertRedirect('/clave/olvidada')->assertSessionHas('enviada')->assertSessionHasNoErrors();
        }
        $this->assertSame(['aquispe'], RecuperacionClave::pendientes()->pluck('usuario')->all());
    }

    public function test_los_pedidos_repetidos_se_limitan(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/clave/olvidada', ['usuario' => 'no_existe'])->assertSessionHasNoErrors();
        }
        $this->post('/clave/olvidada', ['usuario' => 'no_existe'])->assertSessionHasErrors('usuario');
    }

    public function test_solo_el_administrador_ve_pedidos_y_genera_enlaces(): void
    {
        $ana = $this->usuario('aquispe');
        $this->post("/usuarios/{$ana->id_responsable}/enlace-clave")->assertRedirect('/login');
        foreach (['cgarcia', 'lrojas'] as $otro) {
            $this->actingAs($this->usuario($otro))->post("/usuarios/{$ana->id_responsable}/enlace-clave")->assertForbidden();
            $this->delete("/usuarios/{$ana->id_responsable}/solicitud-clave")->assertForbidden();
        }
        RecuperacionClave::solicitar('aquispe');
        $this->actingAs($this->usuario('msalas'))->get('/usuarios')->assertSee('Una persona olvidó su contraseña');
        $this->followingRedirects()->post("/usuarios/{$ana->id_responsable}/enlace-clave")->assertOk()->assertSee('/clave/restablecer/'.$ana->id_responsable);
        $this->followingRedirects()->delete("/usuarios/{$ana->id_responsable}/solicitud-clave")->assertDontSee('Una persona olvidó');
    }

    public function test_el_enlace_cambia_la_clave_una_sola_vez_y_queda_registrado(): void
    {
        $this->conClavesDePrueba(['aquispe' => 'AnteriorPrivada2026!'], function () {
            $id = $this->usuario('aquispe')->id_responsable;
            RecuperacionClave::solicitar('aquispe');
            $enlace = RecuperacionClave::enlace($id);
            $this->get($enlace)->assertOk()->assertSee('Elija su nueva contraseña');

            $this->put($enlace, ['clave_nueva' => 'corta', 'clave_nueva_confirmation' => 'corta'])->assertSessionHasErrors('clave_nueva');
            $this->put($enlace, ['clave_nueva' => self::NUEVA, 'clave_nueva_confirmation' => 'otra'])->assertSessionHasErrors('clave_nueva');
            $this->assertTrue(Hash::check('AnteriorPrivada2026!', $this->hash($id)));

            $datos = ['clave_nueva' => self::NUEVA, 'clave_nueva_confirmation' => self::NUEVA];
            $this->put($enlace, $datos)->assertRedirect('/login')->assertSessionHas('success');
            $this->assertTrue(Hash::check(self::NUEVA, $this->hash($id)));
            $this->assertCount(0, RecuperacionClave::pendientes());
            $this->assertTrue(DB::table('bitacora_motivo')->where('motivo', 'like', '%enlace temporal%')->exists());

            $this->get($enlace)->assertRedirect('/clave/olvidada');
            $this->put($enlace, $datos)->assertRedirect('/clave/olvidada')->assertSessionHasErrors('usuario');
            $this->post('/login', ['usuario' => 'aquispe', 'clave' => self::NUEVA])->assertRedirect('/tablero');
        });
    }

    public function test_un_enlace_vencido_o_alterado_no_sirve(): void
    {
        $id = $this->usuario('aquispe')->id_responsable;
        $enlace = RecuperacionClave::enlace($id);
        $otro = $this->usuario('msalas')->id_responsable;
        $this->get(str_replace("restablecer/{$id}", "restablecer/{$otro}", $enlace))->assertRedirect('/clave/olvidada');
        $this->travel(61)->minutes();
        $this->get($enlace)->assertRedirect('/clave/olvidada');
    }
}
