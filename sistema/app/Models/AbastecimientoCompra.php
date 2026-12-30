<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AbastecimientoCompra extends Model
{
    protected $table = 'abastecimiento_compra';
    protected $primaryKey = 'id_abastecimiento';
    public $timestamps = false;

    protected $fillable = [
        'id_proyecto',
        'id_externo_linea',
        'orden_compra',
        'fecha_orden',
        'fecha_prevista',
        'condicion_pago',
        'recepciones',
        'proveedor',
        'producto',
        'descripcion',
        'cantidad_comprada',
        'cantidad_recibida',
        'saldo_pendiente',
        'importe_total',
        'archivo_origen',
        'id_responsable_carga',
        'fecha_carga',
    ];

    protected $casts = [
        'fecha_orden' => 'date',
        'fecha_prevista' => 'date',
        'recepciones' => 'array',
        'cantidad_comprada' => 'decimal:2',
        'cantidad_recibida' => 'decimal:2',
        'saldo_pendiente' => 'decimal:2',
        'importe_total' => 'decimal:2',
        'fecha_carga' => 'datetime',
    ];

    /** @return array{0: string, 1: string, 2: string} texto, variante de insignia e icono */
    public function entrega(): array
    {
        if ((float) $this->saldo_pendiente <= 0) {
            return ['Recibido completo', 'success', 'circle-check'];
        }
        if ($this->atrasada()) {
            return ['Entrega atrasada', 'danger', 'clock-alert'];
        }

        return (float) $this->cantidad_recibida > 0 ? ['Entrega parcial', 'warning', 'hourglass'] : ['Por recibir', 'neutral', 'hourglass'];
    }

    public function atrasada(): bool
    {
        return (float) $this->saldo_pendiente > 0 && $this->fecha_prevista !== null && $this->fecha_prevista->toDateString() < now('America/Lima')->toDateString();
    }

    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class, 'id_proyecto', 'id_proyecto');
    }

    public function responsableCarga(): BelongsTo
    {
        return $this->belongsTo(Responsable::class, 'id_responsable_carga', 'id_responsable');
    }
}
