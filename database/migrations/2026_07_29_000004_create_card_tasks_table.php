<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Checklist "Tareas" dentro del detalle de una tarjeta (brief: mockup de
 * detalle de tarjeta — sección "Tareas" con checkbox por ítem y barra de
 * progreso 0-100%). Subtareas simples: descripción + hecha/no hecha, sin
 * fecha ni responsable propio (eso ya lo tiene la tarjeta contenedora).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('card_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_id')->constrained()->cascadeOnDelete();
            $table->string('description');
            $table->boolean('is_done')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('card_tasks');
    }
};
