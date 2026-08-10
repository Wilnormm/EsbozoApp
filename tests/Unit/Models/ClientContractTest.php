<?php

namespace Tests\Unit\Models;

use App\Models\ClientContract;
use Tests\TestCase;

/**
 * Extiende Tests\TestCase (bootea la app) en vez de PHPUnit\Framework\TestCase
 * puro: los tests de estaVencido()/estaPorVencer() construyen un
 * ClientContract con `expires_at` (cast 'date'), y ese cast necesita
 * resolver la conexión/config de Eloquent aunque no se toque la base de
 * datos de verdad — sin la app bootstrapeada falla con "Target class
 * [config] does not exist."
 */
class ClientContractTest extends TestCase
{
    public function test_es_imagen_is_true_for_image_mime_types(): void
    {
        $contract = new ClientContract(['mime_type' => 'image/png']);

        $this->assertTrue($contract->esImagen());
    }

    public function test_tipo_archivo_detects_pdf_by_mime_type(): void
    {
        $contract = new ClientContract(['mime_type' => 'application/pdf', 'original_name' => 'contrato.pdf']);

        $this->assertSame('pdf', $contract->tipoArchivo());
    }

    public function test_tipo_archivo_detects_word_by_extension_when_mime_type_is_missing(): void
    {
        $contract = new ClientContract(['mime_type' => null, 'original_name' => 'acuerdo.docx']);

        $this->assertSame('word', $contract->tipoArchivo());
    }

    public function test_tipo_archivo_falls_back_to_archivo_for_unknown_types(): void
    {
        $contract = new ClientContract(['mime_type' => 'application/zip', 'original_name' => 'assets.zip']);

        $this->assertSame('archivo', $contract->tipoArchivo());
    }

    public function test_esta_vencido_is_true_for_a_past_expiration_date(): void
    {
        $contract = new ClientContract(['expires_at' => now()->subDay()]);

        $this->assertTrue($contract->estaVencido());
    }

    public function test_esta_vencido_is_false_without_an_expiration_date(): void
    {
        $contract = new ClientContract(['expires_at' => null]);

        $this->assertFalse($contract->estaVencido());
    }

    public function test_esta_por_vencer_is_true_within_the_next_30_days(): void
    {
        $contract = new ClientContract(['expires_at' => now()->addDays(15)]);

        $this->assertTrue($contract->estaPorVencer());
    }

    public function test_esta_por_vencer_is_false_beyond_30_days(): void
    {
        $contract = new ClientContract(['expires_at' => now()->addDays(60)]);

        $this->assertFalse($contract->estaPorVencer());
    }

    public function test_esta_por_vencer_is_false_for_an_already_expired_contract(): void
    {
        $contract = new ClientContract(['expires_at' => now()->subDay()]);

        $this->assertFalse($contract->estaPorVencer());
    }
}
