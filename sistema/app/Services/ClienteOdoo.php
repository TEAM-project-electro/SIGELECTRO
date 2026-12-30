<?php

namespace App\Services;

use App\Exceptions\OdooException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Cliente mínimo de la API externa de Odoo (JSON-RPC, servicios common y object).
 * Solo expone lecturas: no hay ningún método que cree, modifique o borre datos en Odoo.
 */
class ClienteOdoo
{
    private const LOTE = 500;

    private ?int $uid = null;

    /** @var array<string, mixed> */
    private array $contexto = [];

    public function configurado(): bool
    {
        return config('odoo.url') !== '' && config('odoo.base') !== '' && config('odoo.usuario') !== '' && config('odoo.clave') !== '';
    }

    /** Comprueba dirección, base, usuario, clave y permiso de lectura de Compras. @return array{version: string, lineas: int} */
    public function probar(): array
    {
        $this->uid = null;
        $this->entrar();
        $version = $this->llamar('common', 'version', []);

        return [
            'version' => (string) ($version['server_version'] ?? 'sin dato'),
            'lineas' => (int) $this->ejecutar('purchase.order.line', 'search_count', [[['state', 'in', ['purchase', 'done']], ['display_type', '=', false]]]),
        ];
    }

    /**
     * Lee todos los registros que cumplen el filtro, por lotes.
     *
     * @param list<mixed> $filtro
     * @param list<string> $campos
     * @return list<array<string, mixed>>
     */
    public function leer(string $modelo, array $filtro, array $campos): array
    {
        $registros = [];
        do {
            $lote = $this->ejecutar($modelo, 'search_read', [$filtro], [
                'fields' => $campos, 'order' => 'id', 'offset' => count($registros), 'limit' => self::LOTE,
            ]);
            array_push($registros, ...$lote);
        } while (count($lote) === self::LOTE);

        return $registros;
    }

    /** Indica si el módulo que aporta ese campo está instalado en Odoo. */
    public function tieneCampo(string $modelo, string $campo): bool
    {
        return isset(((array) $this->ejecutar($modelo, 'fields_get', [[$campo]], ['attributes' => ['type']]))[$campo]);
    }

    private function entrar(): int
    {
        if ($this->uid !== null) {
            return $this->uid;
        }
        if (! $this->configurado()) {
            throw new OdooException('Falta configurar la conexión con Odoo en el archivo .env.');
        }
        $uid = $this->llamar('common', 'authenticate', [config('odoo.base'), config('odoo.usuario'), config('odoo.clave'), (object) []]);
        if (! is_int($uid) || $uid <= 0) {
            throw new OdooException('Odoo rechazó el usuario o la clave de API. Revise ODOO_USUARIO y ODOO_CLAVE_API.');
        }
        $this->uid = $uid;
        // Idioma del usuario de Odoo, para que los productos salgan como él los ve.
        $this->contexto = array_filter(['lang' => $this->ejecutar('res.users', 'context_get', [])['lang'] ?? null]);

        return $uid;
    }

    private function ejecutar(string $modelo, string $metodo, array $argumentos, array $opciones = []): mixed
    {
        $uid = $this->entrar();
        if ($this->contexto !== []) {
            $opciones['context'] = $this->contexto;
        }

        return $this->llamar('object', 'execute_kw', [config('odoo.base'), $uid, config('odoo.clave'), $modelo, $metodo, $argumentos, (object) $opciones]);
    }

    private function llamar(string $servicio, string $metodo, array $argumentos): mixed
    {
        $this->exigirDireccionSegura();
        try {
            $respuesta = Http::timeout(max(1, (int) config('odoo.espera')))->connectTimeout(5)->withoutRedirecting()->acceptJson()
                ->post(config('odoo.url').'/jsonrpc', [
                    'jsonrpc' => '2.0', 'method' => 'call', 'id' => 1,
                    'params' => ['service' => $servicio, 'method' => $metodo, 'args' => $argumentos],
                ]);
        } catch (ConnectionException) {
            throw new OdooException('Odoo no responde en '.config('odoo.url').'. Compruebe que esté encendido y que la dirección sea correcta.');
        } catch (Throwable) {
            throw new OdooException('No se pudo conectar con Odoo. Revise la dirección ODOO_URL.');
        }

        $cuerpo = $respuesta->json();
        if (! $respuesta->ok() || ! is_array($cuerpo)) {
            throw new OdooException('La dirección '.config('odoo.url').' respondió, pero no como un servidor de Odoo (código '.$respuesta->status().').');
        }
        if (isset($cuerpo['error'])) {
            throw new OdooException($this->traducirError($cuerpo['error']));
        }

        return $cuerpo['result'] ?? null;
    }

    /** La clave viaja en cada llamada: sin cifrar solo se acepta en la propia computadora o la red local. */
    private function exigirDireccionSegura(): void
    {
        $partes = parse_url((string) config('odoo.url'));
        $protocolo = strtolower($partes['scheme'] ?? '');
        $servidor = trim(strtolower($partes['host'] ?? ''), '[]');
        if ($servidor === '' || ! in_array($protocolo, ['http', 'https'], true)) {
            throw new OdooException('La dirección ODOO_URL no es válida. Ejemplo: http://localhost:8070');
        }
        $esIp = filter_var($servidor, FILTER_VALIDATE_IP) !== false;
        $esLocal = $esIp
            ? filter_var($servidor, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false
            : ! str_contains($servidor, '.') || str_ends_with($servidor, '.local');
        if ($protocolo === 'http' && ! $esLocal) {
            throw new OdooException('Un Odoo en internet debe usar https, para que la clave viaje cifrada.');
        }
    }

    private function traducirError(array $error): string
    {
        $tipo = (string) ($error['data']['name'] ?? '');
        $detalle = (string) ($error['data']['message'] ?? $error['message'] ?? '');

        return match (true) {
            str_contains($detalle, 'database') && str_contains($detalle, 'does not exist') => 'La base «'.config('odoo.base').'» no existe en ese Odoo. Revise ODOO_BASE.',
            str_ends_with($tipo, 'AccessDenied') => 'Odoo rechazó el usuario o la clave de API. Revise ODOO_USUARIO y ODOO_CLAVE_API.',
            str_ends_with($tipo, 'AccessError') => 'El usuario de Odoo no tiene permiso para ver Compras o sus recepciones. Asígnele el permiso de Compras en Odoo.',
            str_contains($detalle, 'purchase.order') => 'El módulo Compras no está instalado en esa base de Odoo.',
            default => 'Odoo devolvió un error y no se leyó ninguna compra.',
        };
    }
}
