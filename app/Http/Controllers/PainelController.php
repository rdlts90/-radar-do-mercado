<?php

namespace App\Http\Controllers;

use App\Alertas\Alerta;
use App\Alertas\CarregaAnalise;
use App\Alertas\MotorDeAlertas;
use App\Alertas\Resumo;
use App\Alertas\TipoAlerta;
use App\Apresentacao\TextoDoAlerta;
use App\Models\Importacao;
use Illuminate\View\View;

class PainelController extends Controller
{
    public function __construct(private readonly TextoDoAlerta $texto) {}

    public function resumo(): View
    {
        [$importacao, $alertas] = $this->dados() ?? [null, null];
        if ($importacao === null) {
            return view('sem-dados');
        }

        $resumo = new Resumo(config('mercado.resumo.quantidade'), config('mercado.resumo.maximo_por_tipo'));
        $principais = $resumo->principais($alertas);
        $totais = $resumo->totaisPorNatureza($alertas);

        return view('resumo', [
            ...$this->comum($importacao, $alertas),
            'principais' => $principais,
            'totais' => $totais,
            'whatsapp' => $this->texto->whatsapp($principais, $totais, $importacao->data_referencia, $importacao->ehDemonstracao()),
        ]);
    }

    public function alertas(TipoAlerta $tipo): View
    {
        [$importacao, $alertas] = $this->dados() ?? [null, null];
        if ($importacao === null) {
            return view('sem-dados');
        }

        return view('alertas', [
            ...$this->comum($importacao, $alertas),
            'tipo' => $tipo,
            'lista' => array_values(array_filter($alertas, fn (Alerta $a) => $a->tipo === $tipo)),
        ]);
    }

    /** @return array{Importacao, list<Alerta>}|null */
    private function dados(): ?array
    {
        $importacao = Importacao::latest('id')->first();
        if ($importacao === null) {
            return null;
        }

        $produtos = (new CarregaAnalise)->produtos($importacao->data_referencia);

        return [$importacao, (new MotorDeAlertas(config('mercado.alertas')))->avaliar($produtos)];
    }

    /** Variáveis que o layout usa em todas as telas. */
    private function comum(Importacao $importacao, array $alertas): array
    {
        $contagem = array_fill_keys(array_map(fn ($t) => $t->value, TipoAlerta::cases()), 0);
        foreach ($alertas as $alerta) {
            $contagem[$alerta->tipo->value]++;
        }

        return [
            'texto' => $this->texto,
            'demo' => $importacao->ehDemonstracao(),
            'referencia' => $importacao->data_referencia,
            'contagem' => $contagem,
        ];
    }
}
