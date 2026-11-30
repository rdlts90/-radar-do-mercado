<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Foto dos alertas de cada importação. Não é apagada na importação seguinte:
        // é o histórico que permite mostrar os resultados depois que o dono agiu.
        Schema::create('fotos_alertas', function (Blueprint $table) {
            $table->id();
            $table->date('data');
            $table->string('tipo');
            $table->string('codigo');
            $table->string('produto');
            $table->bigInteger('valor_centavos')->nullable();
            $table->json('dados');
            $table->index(['data', 'tipo', 'codigo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fotos_alertas');
    }
};
