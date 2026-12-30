<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Corrige v_kpi_cartera en el Data Warehouse para iniciar desde dim_proyecto con LEFT JOIN
 * a fact_avance_proyecto (es_ultimo_corte = 1), de modo que proyectos Pendiente sin cortes
 * presupuestales registrados sigan sumando en total_proyectos y monto_total_cartera.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::connection('dw_migrador')->statement('DROP VIEW IF EXISTS v_kpi_cartera;');
        DB::connection('dw_migrador')->statement("
            CREATE DEFINER = 'sig_definer'@'localhost' VIEW v_kpi_cartera AS
            SELECT
                COUNT(DISTINCT dp.id_proyecto) AS total_proyectos,
                IFNULL(SUM(dp.monto), 0) AS monto_total_cartera,
                IFNULL(SUM(fa.presupuesto_planificado), 0) AS total_planificado,
                IFNULL(SUM(fa.gasto_acumulado), 0) AS total_gasto,
                IFNULL(SUM(fa.diferencia_gasto), 0) AS diferencia_total,
                ROUND(IFNULL((SUM(fa.gasto_acumulado) - SUM(fa.presupuesto_planificado)) / NULLIF(SUM(fa.presupuesto_planificado), 0) * 100, 0), 2) AS desviacion_presupuestal_pct,
                IFNULL(SUM(fa.hitos_linea_base), 0) AS total_hitos_lb,
                IFNULL(SUM(fa.hitos_concluidos), 0) AS total_hitos_concluidos_lb,
                ROUND(IFNULL(SUM(fa.hitos_concluidos) / NULLIF(SUM(fa.hitos_linea_base), 0) * 100, 0), 2) AS avance_hitos_pct,
                IFNULL(SUM(fa.con_retraso), 0) AS proyectos_con_retraso,
                SUM(CASE WHEN dp.es_activo = 1 AND IFNULL(fa.hitos_linea_base, 0) > 0 THEN 1 ELSE 0 END) AS proyectos_activos_evaluables,
                ROUND(IFNULL(SUM(fa.con_retraso) / NULLIF(SUM(CASE WHEN dp.es_activo = 1 AND IFNULL(fa.hitos_linea_base, 0) > 0 THEN 1 ELSE 0 END), 0) * 100, 0), 2) AS porcentaje_retraso
            FROM dim_proyecto dp
            LEFT JOIN fact_avance_proyecto fa
                ON fa.sk_proyecto = dp.sk_proyecto
                AND fa.es_ultimo_corte = 1;
        ");
    }

    public function down(): void
    {
        DB::connection('dw_migrador')->statement('DROP VIEW IF EXISTS v_kpi_cartera;');
        DB::connection('dw_migrador')->statement("
            CREATE DEFINER = 'sig_definer'@'localhost' VIEW v_kpi_cartera AS
            SELECT
                COUNT(DISTINCT fa.id_proyecto) AS total_proyectos,
                SUM(fa.monto_proyecto) AS monto_total_cartera,
                SUM(fa.presupuesto_planificado) AS total_planificado,
                SUM(fa.gasto_acumulado) AS total_gasto,
                SUM(fa.diferencia_gasto) AS diferencia_total,
                ROUND(IFNULL((SUM(fa.gasto_acumulado) - SUM(fa.presupuesto_planificado)) / NULLIF(SUM(fa.presupuesto_planificado), 0) * 100, 0), 2) AS desviacion_presupuestal_pct,
                SUM(fa.hitos_linea_base) AS total_hitos_lb,
                SUM(fa.hitos_concluidos) AS total_hitos_concluidos_lb,
                ROUND(IFNULL(SUM(fa.hitos_concluidos) / NULLIF(SUM(fa.hitos_linea_base), 0) * 100, 0), 2) AS avance_hitos_pct,
                SUM(fa.con_retraso) AS proyectos_con_retraso,
                SUM(CASE WHEN dp.es_activo = 1 AND fa.hitos_linea_base > 0 THEN 1 ELSE 0 END) AS proyectos_activos_evaluables,
                ROUND(IFNULL(SUM(fa.con_retraso) / NULLIF(SUM(CASE WHEN dp.es_activo = 1 AND fa.hitos_linea_base > 0 THEN 1 ELSE 0 END), 0) * 100, 0), 2) AS porcentaje_retraso
            FROM fact_avance_proyecto fa
            INNER JOIN dim_proyecto dp ON fa.sk_proyecto = dp.sk_proyecto
            WHERE fa.es_ultimo_corte = 1;
        ");
    }
};
