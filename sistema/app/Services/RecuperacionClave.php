<?php

namespace App\Services;

use App\Support\ClavePrivada;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

/**
 * Recuperación de contraseña sin correo: las cuentas no guardan uno.
 * La persona pide ayuda, el Administrador entrega un enlace firmado y ella define su nueva contraseña.
 */
class RecuperacionClave
{
    public const MINUTOS = 60;
    private const DIAS = 7;
    private const CLAVE = 'solicitudes-clave';

    /** No informa si la cuenta existe: quien llama muestra siempre la misma respuesta. */
    public static function solicitar(string $usuario): void
    {
        $id = DB::connection('lector')->table('responsable')->where('usuario', $usuario)->where('activo', 1)->value('id_responsable');
        if ($id) {
            self::cambiar(fn (array $s) => $s + [(int) $id => now()->timestamp]);
        }
    }

    /** @return Collection<int, object{id_responsable:int, nombre:string, usuario:string, fecha:CarbonImmutable}> */
    public static function pendientes(): Collection
    {
        $s = self::vigentes();

        return $s === [] ? collect() : DB::connection('lector')->table('responsable')->whereIn('id_responsable', array_keys($s))->where('activo', 1)
            ->get(['id_responsable', 'nombre', 'usuario'])
            ->each(fn ($r) => $r->fecha = CarbonImmutable::createFromTimestamp($s[$r->id_responsable], config('app.timezone')))
            ->sortBy('fecha')->values();
    }

    public static function descartar(int $id): void
    {
        self::cambiar(function (array $s) use ($id) {
            unset($s[$id]);

            return $s;
        });
    }

    /** El sello depende de la contraseña vigente: al cambiarla, el enlace deja de servir. */
    public static function enlace(int $id): string
    {
        return url(URL::temporarySignedRoute('clave.restablecer', now()->addMinutes(self::MINUTOS), ['id' => $id, 'sello' => self::sello($id)], false));
    }

    public static function selloValido(int $id, string $sello): bool
    {
        $vigente = self::sello($id);

        return $vigente !== null && hash_equals($vigente, $sello);
    }

    public static function restablecer(int $id, string $sello, string $clave): void
    {
        if (!ClavePrivada::cumple($clave)) {
            throw ValidationException::withMessages(['clave_nueva' => ClavePrivada::MENSAJE]);
        }
        DatabaseTransactionService::run($id, function ($db) use ($id, $sello, $clave) {
            $db->table('responsable')->select('id_responsable')->where('id_responsable', $id)->lockForUpdate()->first();
            // Se comprueba otra vez dentro del bloqueo para que dos envíos simultáneos no usen el mismo enlace.
            abort_unless(self::selloValido($id, $sello), 403);
            $db->table('responsable')->where('id_responsable', $id)->update(['clave_hash' => Hash::make($clave)]);
        }, 'Contraseña restablecida con enlace temporal del Administrador');
        self::descartar($id);
    }

    private static function sello(int $id): ?string
    {
        $hash = DB::connection('auth')->table('responsable')->where('id_responsable', $id)->where('activo', 1)->value('clave_hash');

        return $hash ? substr(hash_hmac('sha256', $id.'|'.$hash, (string) config('app.key')), 0, 40) : null;
    }

    /** @return array<int,int> */
    private static function vigentes(): array
    {
        return array_filter(Cache::get(self::CLAVE, []), fn ($t) => $t > now()->subDays(self::DIAS)->timestamp);
    }

    private static function cambiar(callable $cambio): void
    {
        Cache::lock(self::CLAVE.'-bloqueo', 5)->block(3, fn () => Cache::put(self::CLAVE, $cambio(self::vigentes()), now()->addDays(self::DIAS)));
    }
}
