<?php

namespace Tests\Unit\Models;

use App\Models\ProjectAttachment;
use PHPUnit\Framework\TestCase;

class ProjectAttachmentTest extends TestCase
{
    public function test_es_imagen_is_true_for_image_mime_types(): void
    {
        $attachment = new ProjectAttachment(['mime_type' => 'image/png']);

        $this->assertTrue($attachment->esImagen());
    }

    public function test_es_imagen_is_false_for_non_image_mime_types(): void
    {
        $attachment = new ProjectAttachment(['mime_type' => 'application/pdf']);

        $this->assertFalse($attachment->esImagen());
    }

    public function test_es_imagen_is_false_when_mime_type_is_null(): void
    {
        $attachment = new ProjectAttachment(['mime_type' => null]);

        $this->assertFalse($attachment->esImagen());
    }

    public function test_tipo_archivo_detects_pdf_by_mime_type(): void
    {
        $attachment = new ProjectAttachment(['mime_type' => 'application/pdf', 'original_name' => 'contrato.pdf']);

        $this->assertSame('pdf', $attachment->tipoArchivo());
    }

    public function test_tipo_archivo_detects_word_by_extension_when_mime_type_is_missing(): void
    {
        $attachment = new ProjectAttachment(['mime_type' => null, 'original_name' => 'propuesta.docx']);

        $this->assertSame('word', $attachment->tipoArchivo());
    }

    public function test_tipo_archivo_detects_excel_by_mime_type(): void
    {
        $attachment = new ProjectAttachment(['mime_type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'original_name' => 'presupuesto.xlsx']);

        $this->assertSame('excel', $attachment->tipoArchivo());
    }

    public function test_tipo_archivo_returns_imagen_for_image_mime_types(): void
    {
        $attachment = new ProjectAttachment(['mime_type' => 'image/png', 'original_name' => 'logo.png']);

        $this->assertSame('imagen', $attachment->tipoArchivo());
    }

    public function test_tipo_archivo_falls_back_to_archivo_for_unknown_types(): void
    {
        $attachment = new ProjectAttachment(['mime_type' => 'application/zip', 'original_name' => 'assets.zip']);

        $this->assertSame('archivo', $attachment->tipoArchivo());
    }
}
