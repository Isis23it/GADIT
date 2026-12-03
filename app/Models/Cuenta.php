<?php

namespace App\Models;

use App\Enums\TipoCuenta;
use App\Models\Concerns\Auditable;
use App\Models\Vistas\SaldoCuenta;
use Database\Factories\CuentaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 *  TipoCuenta $tipo
 *  \Illuminate\Support\Carbon|null $fecha_saldo_inicial
 */
class Cuenta extends Model
{
    /** @use HasFactory<CuentaFactory> */
    use Auditable, HasFactory;

    protected $table = 'cuentas';

    protected $fillable = [
        'nombre',
        'tipo',
        'persona_id',
        'activa',
        'saldo_inicial',
        'fecha_saldo_inicial',
        'notas',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tipo' => TipoCuenta::class,
            'activa' => 'boolean',
            'saldo_inicial' => 'decimal:2',
            'fecha_saldo_inicial' => 'date',
        ];
    }

    /**
     * Quién custodia la cuenta.
     *
     * @return BelongsTo<Persona, $this>
     */
    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class);
    }

    /**
     * Saldo actual (RN-14): una fila de v_saldo_cuentas.
     *
     * @return HasOne<SaldoCuenta, $this>
     */
    public function saldo(): HasOne
    {
        return $this->hasOne(SaldoCuenta::class, 'cuenta_id');
    }
}
