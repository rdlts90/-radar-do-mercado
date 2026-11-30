<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sem chave estrangeira: o ERP pode mandar venda de um código que não está no cadastro.
        Schema::create('vendas', function (Blueprint $table) {
            $table->id();
            $table->date('data');
            $table->string('codigo');
            $table->decimal('quantidade', 12, 3); // permite produto a granel (kg)
            $table->integer('preco_unitario_centavos');

            $table->index(['codigo', 'data']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendas');
    }
};
