<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Registro de cada carga de dados. A última define o "hoje" dos cálculos
        // e se a tela mostra o aviso de dados de demonstração.
        Schema::create('importacoes', function (Blueprint $table) {
            $table->id();
            $table->string('fonte'); // ficticia, csv...
            $table->date('data_referencia');
            $table->unsignedInteger('produtos');
            $table->unsignedInteger('vendas');
            $table->unsignedInteger('custos');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('importacoes');
    }
};
