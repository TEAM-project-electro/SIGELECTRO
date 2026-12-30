<?php

namespace App\Support;

/** Textos, iconos y colores con que se muestran los datos. Un solo lugar para que todas las pantallas coincidan. */
class Presentacion
{
    private const OBJETIVOS = [
        'OGD 01' => ['graduation-cap', 'violeta'], 'OGD 02' => ['workflow', 'turquesa'], 'OGD 03' => ['radio-tower', 'ambar'],
        'OGD 04' => ['shield-check', 'azul'], 'OGD 05' => ['database', 'verde'], 'OGD 06' => ['monitor-smartphone', 'rojo'],
    ];

    /** @return array{0:string, 1:string} icono y tono */
    public static function objetivo(?string $codigo): array
    {
        return self::OBJETIVOS[$codigo] ?? ['folder-kanban', 'azul'];
    }

    /** @return array{0:string, 1:string} icono y tono */
    public static function perfil(string $perfil): array
    {
        return ['Administrador' => ['shield-check', 'azul'], 'Responsable' => ['user-cog', 'turquesa'], 'Consulta' => ['eye', 'violeta']][$perfil] ?? ['user-round', 'azul'];
    }

    /** Tablas que registra la bitácora: nombre, icono y tono. */
    public const ENTIDADES = [
        'proyecto' => ['Proyecto', 'folder-kanban', 'azul'],
        'hito' => ['Hito', 'flag', 'violeta'],
        'hito_peso' => ['Peso de hito', 'scale', 'violeta'],
        'avance_presupuestal' => ['Corte presupuestal', 'wallet', 'ambar'],
        'compromiso_presupuestal' => ['Compromiso', 'handshake', 'ambar'],
        'riesgo_proyecto' => ['Riesgo', 'shield-alert', 'rojo'],
        'beneficio_proyecto' => ['Beneficio', 'trophy', 'verde'],
        'documento_proyecto' => ['Documento', 'paperclip', 'turquesa'],
        'criterio_priorizacion' => ['Criterio', 'list-checks', 'turquesa'],
        'evaluacion_priorizacion' => ['Calificación', 'star', 'turquesa'],
        'objetivo_gd' => ['Objetivo', 'target', 'verde'],
        'responsable' => ['Usuario', 'user-round', 'azul'],
        'parametro_alerta' => ['Umbral de alerta', 'sliders-horizontal', 'ambar'],
        'abastecimiento_compra' => ['Compra', 'shopping-cart', 'ambar'],
    ];

    /** @return array{0:string, 1:string, 2:string} */
    public static function entidad(string $tabla): array
    {
        return self::ENTIDADES[$tabla] ?? [ucfirst(str_replace('_', ' ', $tabla)), 'database', 'azul'];
    }

    public static function campo(string $campo): string
    {
        return [
            'id_responsable' => 'Responsable', 'id_objetivo' => 'Objetivo', 'fecha_prevista' => 'Fecha prevista', 'fecha_cierre' => 'Fecha de cierre',
            'en_linea_base' => 'Línea base', 'presupuesto_planificado' => 'Presupuesto planificado', 'gasto_acumulado' => 'Gasto acumulado',
            'anio_inicio' => 'Año de inicio', 'anio_fin' => 'Año de fin', 'clave_hash' => 'Contraseña', 'plan_respuesta' => 'Plan de respuesta',
            'descripcion' => 'Descripción', 'codigo' => 'Código', 'codigo_pgd' => 'Código PGD', 'area' => 'Área', 'valor_logrado' => 'Valor logrado',
        ][$campo] ?? ucfirst(str_replace('_', ' ', $campo));
    }

    /** Tipo de cambio según el campo técnico de la bitácora: nombre, icono y variante de etiqueta. */
    public static function accion(string $campo): array
    {
        return match (strtoupper($campo)) {
            'CREACION' => ['Creación', 'circle-plus', 'success'],
            'ELIMINACION' => ['Eliminación', 'trash-2', 'danger'],
            default => ['Modificación', 'pencil', 'info'],
        };
    }

    /** Monto abreviado para tarjetas y gráficos; el valor exacto se muestra en el detalle. */
    public static function millones(float $monto): string
    {
        return $monto >= 1_000_000 ? 'S/ '.number_format($monto / 1_000_000, 2).' M' : 'S/ '.number_format($monto / 1000, 0).' mil';
    }
}
