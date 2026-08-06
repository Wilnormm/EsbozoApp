<?php

namespace Tests\Unit\Models;

use App\Models\ClientContract;
use PHPUnit\Framework\TestCase;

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
}
