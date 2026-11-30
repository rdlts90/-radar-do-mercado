<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historico_custos', function (Blueprint $table) {
            $table->id();
            $table->date('data');
            $table->string('codigo');
            $table->integer('custo_centavos');

            $table->index(['codigo', 'data']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historico_custos');
    }
};
