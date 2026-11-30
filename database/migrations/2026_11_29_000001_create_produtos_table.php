<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produtos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo')->unique();
            $table->string('nome');
            $table->string('categoria');
            $table->integer('preco_centavos');
            $table->integer('custo_centavos')->nullable(); // alguns ERPs não informam custo
            $table->decimal('estoque', 12, 3);             // pode ser negativo (erro de cadastro no ERP)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produtos');
    }
};
