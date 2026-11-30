<?php

namespace App\Resultados;

use App\Alertas\CarregaAnalise;
use App\Alertas\MotorDeAlertas;
use App\Alertas\TipoAlerta;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Grava no banco a foto dos alertas de um dia (o histórico usado pelos resultados). */
final class FotoDosAlertas
{
    /** Fotografa os alertas calculados com os dados atuais, substituindo a foto do mesmo dia. */
    public function tirar(CarbonImmutable $data): void
    {
        DB::table('fotos_alertas')->where('data', $data->toDateString())->delete();

        $produtos = (new CarregaAnalise)->produtos($data);
        foreach ((new MotorDeAlertas(config('mercado.alertas')))->avaliar($produtos) as $alerta) {
            $this->gravar($data, $alerta->tipo, $alerta->codigo, $alerta->produto, $alerta->valorCentavos, $alerta->dados);
        }
    }

    /** @param array<string, mixed> $dados */
    public function gravar(CarbonImmutable $data, TipoAlerta $tipo, string $codigo, string $produto, ?int $valorCentavos, array $dados): void
    {
        DB::table('fotos_alertas')->insert([
            'data' => $data->toDateString(),
            'tipo' => $tipo->value,
            'codigo' => $codigo,
            'produto' => $produto,
            'valor_centavos' => $valorCentavos,
            'dados' => json_encode($dados),
        ]);
    }
}
