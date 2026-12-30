<?php
// Inicialización de cuentas técnicas y contraseñas privadas para despliegue en la nube (Render).
// Nunca invocado por HTTP.

$modo = $argv[1] ?? '';

if ($modo === '--init-db') {
    $socket = getenv('DB_SOCKET') ?: '/run/mysqld/mysqld.sock';
    $dsn = file_exists($socket)
        ? "mysql:unix_socket={$socket};charset=utf8mb4"
        : sprintf('mysql:host=%s;port=%s;charset=utf8mb4', getenv('DB_HOST') ?: '127.0.0.1', getenv('DB_PORT') ?: '3307');
    $pdo = new PDO($dsn, 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    $pdo->exec("CREATE DATABASE IF NOT EXISTS `seguimiento_gd` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `dw_seguimiento_gd` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    $cuentas = [
        'sig_migrador' => getenv('DB_PASSWORD'),
        'sig_definer'  => getenv('DB_DEFINER_PASSWORD') ?: bin2hex(random_bytes(16)),
        'sig_auth'     => getenv('DB_AUTH_PASSWORD'),
        'sig_lector'   => getenv('DB_LECTOR_PASSWORD'),
        'sig_escritor' => getenv('DB_ESCRITOR_PASSWORD'),
        'sig_etl'      => getenv('DW_DB_PASSWORD'),
        'bi_lector'    => getenv('BI_DB_PASSWORD'),
    ];

    foreach ($cuentas as $user => $pass) {
        if (!$pass) {
            throw new RuntimeException("Falta contraseña técnica para {$user}.");
        }
        $passSql = $pdo->quote($pass);
        foreach (['localhost', '127.0.0.1'] as $h) {
            $pdo->exec("CREATE USER IF NOT EXISTS '{$user}'@'{$h}' IDENTIFIED BY {$passSql}");
            $pdo->exec("ALTER USER '{$user}'@'{$h}' IDENTIFIED BY {$passSql}");
        }
    }

    // Permisos iniciales para migrar y sembrar; scripts/ajustar_permisos.php reconcilia privilegios mínimos al final.
    foreach (['localhost', '127.0.0.1'] as $h) {
        $pdo->exec("GRANT ALL PRIVILEGES ON `seguimiento_gd`.* TO 'sig_migrador'@'{$h}' WITH GRANT OPTION");
        $pdo->exec("GRANT ALL PRIVILEGES ON `dw_seguimiento_gd`.* TO 'sig_migrador'@'{$h}' WITH GRANT OPTION");
        $pdo->exec("GRANT SUPER ON *.* TO 'sig_migrador'@'{$h}'");
        $pdo->exec("GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE, TRIGGER ON `seguimiento_gd`.* TO 'sig_definer'@'{$h}'");
        $pdo->exec("GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE ON `dw_seguimiento_gd`.* TO 'sig_definer'@'{$h}'");
        $pdo->exec("GRANT SELECT, INSERT, UPDATE, DELETE ON `seguimiento_gd`.* TO 'sig_escritor'@'{$h}'");
        $pdo->exec("GRANT SELECT ON `seguimiento_gd`.* TO 'sig_lector'@'{$h}'");
        $pdo->exec("GRANT SELECT ON `seguimiento_gd`.* TO 'sig_auth'@'{$h}'");
        $pdo->exec("GRANT SELECT ON `seguimiento_gd`.* TO 'sig_etl'@'{$h}'");
        $pdo->exec("GRANT SELECT, EXECUTE ON `dw_seguimiento_gd`.* TO 'sig_etl'@'{$h}'");
        $pdo->exec("GRANT SELECT, SHOW VIEW ON `dw_seguimiento_gd`.* TO 'bi_lector'@'{$h}'");
    }
    $pdo->exec("FLUSH PRIVILEGES");
    echo "Esquemas y 7 cuentas técnicas inicializados en MariaDB.\n";
    exit(0);
}

if ($modo === '--set-passwords') {
    require '/var/www/html/sistema/vendor/autoload.php';
    $app = require '/var/www/html/sistema/bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

    $mapa = [
        'msalas'  => getenv('SIG_CLAVE_ADMIN') ?: '',
        'aquispe' => getenv('SIG_CLAVE_RESP1') ?: '',
        'lrojas'  => getenv('SIG_CLAVE_RESP2') ?: '',
        'cgarcia' => getenv('SIG_CLAVE_CONS') ?: '',
    ];

    $actualizadas = 0;
    App\Services\DatabaseTransactionService::run(1, function ($db) use ($mapa, &$actualizadas) {
        foreach ($mapa as $usuario => $clave) {
            if ($clave === '') {
                continue;
            }
            if (strlen($clave) < 12 || strlen($clave) > 72 || trim($clave) !== $clave || App\Services\ClavesPublicasLegadas::contiene($clave)) {
                fwrite(STDERR, "Aviso: clave ignorada para {$usuario} por no cumplir política de 12-72 bytes o ser legada.\n");
                continue;
            }
            $db->table('responsable')->where('usuario', $usuario)->update([
                'clave_hash' => Illuminate\Support\Facades\Hash::make($clave),
            ]);
            $actualizadas++;
        }
    }, 'Asignación de credenciales privadas en despliegue nube');

    echo "Credenciales privadas aplicadas en nube: {$actualizadas} cuenta(s).\n";
    exit(0);
}

fwrite(STDERR, "Uso: php bootstrap_nube.php [--init-db|--set-passwords]\n");
exit(1);
