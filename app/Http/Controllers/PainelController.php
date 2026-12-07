<?php

namespace App\Http\Controllers;

use App\Alertas\Alerta;
use App\Alertas\CarregaAnalise;
use App\Alertas\MotorDeAlertas;
use App\Alertas\Resumo;
use App\Alertas\TipoAlerta;
use App\Apresentacao\TextoDoAlerta;
use App\Apresentacao\TextoDoResultado;
use App\Models\Importacao;
use App\Resultados\CarregaResultados;
use App\Resultados\Resultados;
use Illuminate\Support\Facades\Cache;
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
            'linhaResultados' => $this->linhaResultados($importacao),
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

    public function resultados(TextoDoResultado $textoResultado): View
    {
        [$importacao, $alertas] = $this->dados() ?? [null, null];
        if ($importacao === null) {
            return view('sem-dados');
        }

        $temHistorico = (new CarregaResultados)->temHistorico($importacao->data_referencia);

        return view('resultados', [
            ...$this->comum($importacao, $alertas),
            'textoResultado' => $textoResultado,
            'temHistorico' => $temHistorico,
            'resultados' => $temHistorico ? $this->resultadosDe($importacao) : null,
            'periodo' => config('mercado.resultados.periodo_dias'),
        ]);
    }

    /** Linha do resumo com o que já voltou depois de agir nos alertas, ou null se ainda não voltou nada. */
    private function linhaResultados(Importacao $importacao): ?string
    {
        $resultados = $this->resultadosDe($importacao);

        return $resultados->temGanho() ? (new TextoDoResultado)->linhaDoResumo($resultados) : null;
    }

    /** @return array{Importacao, list<Alerta>}|null */
    private function dados(): ?array
    {
        $importacao = Importacao::latest('id')->first();
        if ($importacao === null) {
            return null;
        }

        $alertas = $this->lembrar($importacao, 'alertas', fn () => (new MotorDeAlertas(config('mercado.alertas')))
            ->avaliar((new CarregaAnalise)->produtos($importacao->data_referencia)));

        return [$importacao, $alertas];
    }

    private function resultadosDe(Importacao $importacao): Resultados
    {
        return $this->lembrar($importacao, 'resultados', fn () => (new CarregaResultados)->resultados($importacao->data_referencia));
    }

    /**
     * Os cálculos só mudam com uma importação nova (ou com outra configuração):
     * calcula uma vez e guarda. No plano grátis da hospedagem, recalcular a cada tela leva segundos.
     */
    private function lembrar(Importacao $importacao, string $nome, callable $calcula): mixed
    {
        $chave = "painel.{$nome}.{$importacao->id}.{$importacao->created_at?->timestamp}.".md5(json_encode(config('mercado')));

        return Cache::rememberForever($chave, $calcula);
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
