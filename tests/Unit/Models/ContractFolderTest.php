<?php

namespace Tests\Unit\Models;

use App\Models\ClientContract;
use App\Models\ContractFolder;
use Illuminate\Support\Collection;
use Tests\TestCase;

/**
 * `ContractFolder::estadoVigencia()` requiere la relación `contracts` ya
 * cargada (ver su docblock) — aquí se inyecta a mano con `setRelation()`
 * para probar la lógica de prioridad sin tocar la base de datos. Extiende
 * Tests\TestCase (bootea la app) en vez de PHPUnit\Framework\TestCase puro
 * — ver docblock de tests/Unit/Models/ClientContractTest.php para el porqué.
 */
class ContractFolderTest extends TestCase
{
    private function carpetaCon(array $contratos): ContractFolder
    {
        $carpeta = new ContractFolder;
        $carpeta->setRelation('contracts', new Collection($contratos));

        return $carpeta;
    }

    public function test_estado_vigencia_is_vacio_without_any_contract(): void
    {
        $carpeta = $this->carpetaCon([]);

        $this->assertSame('vacio', $carpeta->estadoVigencia());
    }

    public function test_estado_vigencia_is_sin_alertas_when_no_contract_has_an_expiration_date(): void
    {
        $carpeta = $this->carpetaCon([
            new ClientContract(['expires_at' => null]),
        ]);

        $this->assertSame('sin_alertas', $carpeta->estadoVigencia());
    }

    public function test_estado_vigencia_is_vigente_when_all_dated_contracts_are_far_from_expiring(): void
    {
        $carpeta = $this->carpetaCon([
            new ClientContract(['expires_at' => now()->addMonths(6)]),
        ]);

        $this->assertSame('vigente', $carpeta->estadoVigencia());
    }

    public function test_estado_vigencia_is_por_vencer_when_a_contract_expires_soon(): void
    {
        $carpeta = $this->carpetaCon([
            new ClientContract(['expires_at' => now()->addMonths(6)]),
            new ClientContract(['expires_at' => now()->addDays(10)]),
        ]);

        $this->assertSame('por_vencer', $carpeta->estadoVigencia());
    }

    public function test_estado_vigencia_is_vencido_when_any_contract_already_expired(): void
    {
        $carpeta = $this->carpetaCon([
            new ClientContract(['expires_at' => now()->addDays(10)]),
            new ClientContract(['expires_at' => now()->subDay()]),
        ]);

        $this->assertSame('vencido', $carpeta->estadoVigencia());
    }
}
