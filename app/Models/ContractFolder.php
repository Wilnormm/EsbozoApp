<?php

namespace App\Models;

use Database\Factories\ContractFolderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Carpeta de contratos creada a mano por el admin (brief: "el mismo
 * administrador debe tener la opción de agregar carpeta desde la sección de
 * contratos" — ver docblock de la migración `create_contract_folders_table`,
 * reemplaza la carpeta automática por cliente).
 */
#[Fillable(['name', 'created_by'])]
class ContractFolder extends Model
{
    /** @use HasFactory<ContractFolderFactory> */
    use HasFactory;

    /**
     * @return HasMany<ClientContract, $this>
     */
    public function contracts(): HasMany
    {
        return $this->hasMany(ClientContract::class, 'folder_id')->latest();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Estado de vigencia de la carpeta para el badge del mockup de
     * Contratos — se deriva de `ClientContract::expires_at` de TODOS sus
     * contratos (no un campo propio de la carpeta, ver decisión explícita
     * "por contrato" en la migración `add_expires_at_to_client_contracts_table`).
     * Requiere `contracts` ya cargado (`with('contracts')`/`load('contracts')`)
     * para no disparar una query por carpeta al listar la grilla.
     *
     * Prioridad: vencido > por_vencer > vigente > sin_alertas > vacío.
     *
     * @return 'vacio'|'sin_alertas'|'vigente'|'por_vencer'|'vencido'
     */
    public function estadoVigencia(): string
    {
        if ($this->contracts->isEmpty()) {
            return 'vacio';
        }

        $conFecha = $this->contracts->whereNotNull('expires_at');

        if ($conFecha->isEmpty()) {
            return 'sin_alertas';
        }

        if ($conFecha->contains(fn (ClientContract $c) => $c->estaVencido())) {
            return 'vencido';
        }

        if ($conFecha->contains(fn (ClientContract $c) => $c->estaPorVencer())) {
            return 'por_vencer';
        }

        return 'vigente';
    }
}
