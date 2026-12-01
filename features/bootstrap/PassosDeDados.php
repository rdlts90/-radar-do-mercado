<?php

use App\Alertas\TipoAlerta;
use App\Importacao\Importador;
use App\Models\Importacao;
use App\Resultados\FotoDosAlertas;
use Behat\Step\Given;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;

/**
 * Frases "Dado" que montam o mercado do cenário.
 * "ele" sempre se refere ao último produto citado. Produto sem "cadastrado há" existe há 89 dias.
 * Os dados só vão para o banco no primeiro "Quando".
 */
trait PassosDeDados
{
    private const HOJE_PADRAO = '27/11/2026';

    private const CADASTRO_PADRAO = 89;

    private ?CarbonImmutable $hoje = null;

    /** @var array<string, array{codigo: string, preco: int, custo: ?int, estoque: float, cadastro: int}> */
    private array $produtos = [];

    /** @var array<string, array<int, float>> */
    private array $vendas = [];

    /** @var array<string, list<array{int, int}>> */
    private array $custos = [];

    /** @var array<string, array<int, int>> nome => [dias atrás => preço da venda], quando difere do preço atual */
    private array $precosDeVenda = [];

    /** @var list<array{string, string, TipoAlerta, array<string, mixed>}> [data, nome, tipo, dados] */
    private array $fotos = [];

    private ?string $ultimoProduto = null;

    private bool $dadosCarregados = false;

    #[Given('que o mercado fictício foi carregado')]
    public function queOMercadoFicticioFoiCarregado(): void
    {
        Artisan::call('mercado:demo');
        $this->dadosCarregados = true;
    }

    #[Given('/^que hoje é (\d{2}\/\d{2}\/\d{4})$/')]
    public function queHojeE(string $data): void
    {
        $this->hoje = $this->data($data);
    }

    #[Given('/^o produto "([^"]+)" com preço R\$ ([\d.,]+), custo R\$ ([\d.,]+) e estoque (-?[\d.,]+)$/')]
    public function oProdutoComCusto(string $nome, string $preco, string $custo, string $estoque): void
    {
        $this->novoProduto($nome, $this->centavos($preco), $this->centavos($custo), $this->numero($estoque));
    }

    #[Given('/^o produto "([^"]+)" sem custo cadastrado, com preço R\$ ([\d.,]+) e estoque (-?[\d.,]+)$/')]
    public function oProdutoSemCusto(string $nome, string $preco, string $estoque): void
    {
        $this->novoProduto($nome, $this->centavos($preco), null, $this->numero($estoque));
    }

    #[Given('/^ele é da categoria "([^"]+)"$/')]
    public function eDaCategoria(string $categoria): void
    {
        $this->produtos[$this->ultimo()]['categoria'] = $categoria;
    }

    #[Given('/^que a validade típica de "([^"]+)" é de (\d+) dias$/')]
    public function queAValidadeTipica(string $categoria, string $dias): void
    {
        config(["mercado.alertas.risco_de_vencimento.validade_dias.{$categoria}" => (int) $dias]);
    }

    #[Given('/^ele foi cadastrado há (\d+) dias$/')]
    public function foiCadastradoHa(string $dias): void
    {
        $nome = $this->ultimo();
        $this->produtos[$nome]['cadastro'] = (int) $dias;
        if ($this->produtos[$nome]['custo'] !== null) {
            $this->custos[$nome] = [[(int) $dias, $this->produtos[$nome]['custo']]];
        }
    }

    #[Given('/^ele vende ([\d.,]+) por dia$/')]
    public function vendePorDia(string $quantidade): void
    {
        $this->vendeEntre($this->produtos[$this->ultimo()]['cadastro'], 0, $this->numero($quantidade));
    }

    #[Given('/^ele vendia ([\d.,]+) por dia e parou há (\d+) dias$/')]
    public function vendiaEParou(string $quantidade, string $dias): void
    {
        $this->vendeEntre($this->produtos[$this->ultimo()]['cadastro'], (int) $dias, $this->numero($quantidade));
    }

    #[Given('/^ele vendeu em (\d+) dos 28 dias antes de parar há (\d+) dias$/')]
    public function vendeuEmDosDias(string $diasComVenda, string $parouHa): void
    {
        $this->vendeEntre((int) $parouHa + (int) $diasComVenda - 1, (int) $parouHa, 1);
    }

    #[Given('/^a última venda dele foi há (\d+) dias$/')]
    public function ultimaVendaHa(string $dias): void
    {
        $this->vendeEntre((int) $dias, (int) $dias, 1);
    }

    #[Given('ele nunca vendeu')]
    public function nuncaVendeu(): void
    {
        // Só documenta: sem frase de venda, o produto não tem vendas.
    }

    #[Given('/^o custo dele (?:subiu|baixou) de R\$ ([\d.,]+) para R\$ ([\d.,]+) há (\d+) dias$/')]
    public function oCustoMudou(string $antes, string $depois, string $dias): void
    {
        $nome = $this->ultimo();
        $this->produtos[$nome]['custo'] = $this->centavos($depois);
        $this->custos[$nome] = [
            [$this->produtos[$nome]['cadastro'], $this->centavos($antes)],
            [(int) $dias, $this->centavos($depois)],
        ];
    }

    #[Given('/^ele vendeu ([\d.,]+) por dia de (\d{2}\/\d{2}\/\d{4}) a (\d{2}\/\d{2}\/\d{4})(?: a R\$ ([\d.,]+))?$/')]
    public function vendeuDeA(string $quantidade, string $de, string $ate, string $preco = ''): void
    {
        $nome = $this->ultimo();
        $this->vendeEntre($this->diasAtras($de), $this->diasAtras($ate), $this->numero($quantidade));
        for ($dia = $this->diasAtras($de); $preco !== '' && $dia >= $this->diasAtras($ate); $dia--) {
            $this->precosDeVenda[$nome][$dia] = $this->centavos($preco);
        }
    }

    #[Given('/^que em (\d{2}\/\d{2}\/\d{4}) o "([^"]+)" estava em "([^"]+)"(?: com estoque para ([\d.,]+) dias| com ([\d.,]+) em estoque| vendendo a R\$ ([\d.,]+))?$/')]
    public function queEmEstavaEm(string $data, string $nome, string $titulo, string $cobertura = '', string $estoque = '', string $preco = ''): void
    {
        $tipo = array_values(array_filter(TipoAlerta::cases(), fn ($t) => $t->titulo() === $titulo))[0] ?? null;
        $this->confere($tipo !== null, "Não existe o alerta \"{$titulo}\".");

        $dados = array_filter([
            'cobertura_dias' => $cobertura === '' ? null : $this->numero($cobertura),
            'estoque' => $estoque === '' ? null : $this->numero($estoque),
            'preco_centavos' => $preco === '' ? null : $this->centavos($preco),
        ], fn ($v) => $v !== null);

        $this->fotos[] = [$data, $nome, $tipo, $dados];
    }

    #[Given('/^que os resultados olham os últimos (\d+) dias$/')]
    public function queOsResultadosOlham(string $dias): void
    {
        config(['mercado.resultados.periodo_dias' => (int) $dias]);
    }

    /** Chamado pelo primeiro "Quando": grava o mercado do cenário no banco (em memória). */
    protected function carregarDadosDoCenario(): void
    {
        if ($this->dadosCarregados || $this->produtos === []) {
            return;
        }

        $this->gravarFotosAnteriores();
        (new Importador)->importar(new FonteDoCenario($this->hoje(), $this->produtos, $this->vendas, $this->custos, $this->precosDeVenda));
        $this->dadosCarregados = true;
    }

    /** Cada data citada em "que em DATA ..." vira uma importação anterior, com a sua foto dos alertas. */
    private function gravarFotosAnteriores(): void
    {
        foreach (array_unique(array_column($this->fotos, 0)) as $data) {
            Importacao::create(['fonte' => 'cenario', 'data_referencia' => $this->data($data)->toDateString(), 'produtos' => 0, 'vendas' => 0, 'custos' => 0]);
        }

        foreach ($this->fotos as [$data, $nome, $tipo, $dados]) {
            $this->confere(isset($this->produtos[$nome]), "O produto \"{$nome}\" da foto não foi cadastrado no cenário.");
            (new FotoDosAlertas)->gravar($this->data($data), $tipo, $this->produtos[$nome]['codigo'], $nome, null, $dados);
        }
    }

    private function hoje(): CarbonImmutable
    {
        return $this->hoje ?? $this->data(self::HOJE_PADRAO);
    }

    private function data(string $data): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('d/m/Y', $data)->startOfDay();
    }

    /** "22/11/2026" → quantos dias antes de hoje */
    private function diasAtras(string $data): int
    {
        return (int) round($this->data($data)->diffInDays($this->hoje()));
    }

    private function novoProduto(string $nome, int $preco, ?int $custo, float $estoque): void
    {
        $this->produtos[$nome] = [
            'codigo' => (string) (count($this->produtos) + 1),
            'preco' => $preco,
            'custo' => $custo,
            'estoque' => $estoque,
            'cadastro' => self::CADASTRO_PADRAO,
        ];
        $this->custos[$nome] = $custo === null ? [] : [[self::CADASTRO_PADRAO, $custo]];
        $this->ultimoProduto = $nome;
    }

    private function vendeEntre(int $de, int $ate, float $quantidade): void
    {
        for ($dia = $de; $dia >= $ate; $dia--) {
            $this->vendas[$this->ultimo()][$dia] = $quantidade;
        }
    }

    private function ultimo(): string
    {
        $this->confere($this->ultimoProduto !== null, 'Use "Dado o produto ..." antes de falar "ele".');

        return $this->ultimoProduto;
    }

    /** "1.109,03" → 110903 */
    private function centavos(string $reais): int
    {
        return (int) round($this->numero($reais) * 100);
    }

    /** "1.109,5" → 1109.5 */
    private function numero(string $texto): float
    {
        return (float) str_replace(',', '.', str_replace('.', '', $texto));
    }
}
