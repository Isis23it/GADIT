<?php

namespace App\Models;

use App\Enums\TipoCuenta;
use App\Models\Concerns\Auditable;
use Database\Factories\CuentaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
}
