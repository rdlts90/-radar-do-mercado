<?php

namespace App\Fontes;

use App\Fontes\Registros\CustoRegistro;
use App\Fontes\Registros\ProdutoRegistro;
use App\Fontes\Registros\VendaRegistro;
use Carbon\CarbonImmutable;
use Closure;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Mercado fictício para demonstração: ~200 produtos e 90 dias de vendas.
 * Mesma semente + mesma data de referência = exatamente os mesmos dados.
 *
 * Produtos comuns são gerados para NÃO disparar alertas. Os produtos de CASOS
 * foram montados à mão para disparar (ou quase disparar) cada alerta,
 * e os testes conferem esses casos pelo código.
 *
 * Convenção interna: "o" = quantos dias antes da data de referência (0 = o próprio dia).
 */
class FonteFicticia implements FonteDeDados
{
    public const DIAS = 90;

    public const CASOS = [
        // Falta na gôndola
        'falta_leite' => '90001',            // vendia todo dia, parou há 4 dias, sistema mostra estoque
        'falta_pao_forma' => '90002',        // parou há exatamente 3 dias (limite)
        'quase_falta' => '90003',            // vendeu em 19 de 28 dias (68%): NÃO deve alertar
        // Dinheiro parado
        'parado_panetone' => '90004',        // última venda há 75 dias
        'parado_kit_presente' => '90005',    // nunca vendeu nos 90 dias
        'quase_parado' => '90006',           // última venda há 29 dias: NÃO deve alertar
        // Margem corroída
        'margem_baixa_cafe' => '90007',      // margem de 10,6%
        'margem_queda_oleo' => '90008',      // custo subiu, margem caiu de 27% para 16,4%
        'quase_margem' => '90009',           // caiu 4,5 pontos e ficou em 17,5%: NÃO deve alertar
        // Comprar agora
        'comprar_arroz' => '90010',          // vende muito, estoque para ~2,5 dias
        'comprar_fermento' => '90011',       // vende pouco, estoque para ~3 dias
        'comprar_acucar_zerado' => '90012',  // estoque zerado
        'quase_comprar' => '90013',          // estoque para ~7,5 dias: NÃO deve alertar
        // Casos de borda
        'sem_custo' => '90014',
        'estoque_negativo' => '90015',
        'novo_iogurte' => '90016',           // cadastrado há 10 dias, já vendendo
        'novo_sem_venda' => '90017',         // cadastrado há 5 dias, ainda sem venda
        'preco_zero' => '90018',
        // Resultados (comparados com a foto de 7 dias atrás, ver FOTO_ANTERIOR)
        'resolvido_margem' => '90019',       // preço subiu há 6 dias: margem corrigida
        'sumiu_sem_venda' => '90020',        // estoque zerado sem nenhuma venda: saiu sem prova
        // Risco de vencimento
        'risco_iogurte' => '90021',          // laticínio com estoque para ~30 dias (validade típica 20)
        // Lucro a mais: preço corrigido há 27 dias (foto de 28 dias atrás), categorias diferentes
        'lucro_cerveja' => '90022',          // muito volume, diferença pequena (Bebidas)
        'lucro_queijo' => '90023',           // pouco volume, diferença grande (Açougue e Frios)
        'lucro_papel' => '90024',            // volume e diferença médios (Limpeza)
    ];

    /** Perecíveis comuns: estoque para [mín, máx] dias, dentro da validade e acima do mínimo de "Comprar agora". */
    private const DIAS_DE_ESTOQUE_PERECIVEL = [
        'Laticínios' => [10, 15],
    ];

    /** Quantos dias antes da data de referência foi a importação anterior da demonstração. */
    public const DIAS_FOTO_ANTERIOR = 7;

    /** Uma importação mais antiga, ainda dentro dos 30 dias dos resultados. */
    public const DIAS_FOTO_MAIS_ANTIGA = 28;

    /**
     * Alertas das importações anteriores: [caso, tipo de alerta, dados da foto, dias atrás].
     * Os dois primeiros produtos comuns que mais vendem entram como "Possível falta" e "Comprar agora" resolvidos
     * na foto de DIAS_FOTO_ANTERIOR.
     */
    public const FOTO_ANTERIOR = [
        ['resolvido_margem', 'margem_corroida', ['preco_centavos' => 329], self::DIAS_FOTO_ANTERIOR],
        ['sumiu_sem_venda', 'dinheiro_parado', ['estoque' => 6], self::DIAS_FOTO_ANTERIOR],
        ['parado_panetone', 'dinheiro_parado', ['estoque' => 48], self::DIAS_FOTO_ANTERIOR],
        ['lucro_cerveja', 'margem_corroida', ['preco_centavos' => 399], self::DIAS_FOTO_MAIS_ANTIGA],
        ['lucro_queijo', 'margem_corroida', ['preco_centavos' => 4790], self::DIAS_FOTO_MAIS_ANTIGA],
        ['lucro_papel', 'margem_corroida', ['preco_centavos' => 2090], self::DIAS_FOTO_MAIS_ANTIGA],
    ];

    /** Código que aparece nas vendas mas não existe no cadastro de produtos. */
    public const CODIGO_SEM_CADASTRO = '99999';

    /** [marca, fator de preço, fator de venda] — marcas fictícias. */
    private const MARCAS = [
        ['Bom Dia', 1.00, 1.00],
        ['Da Terra', 0.92, 0.70],
        ['Vale Verde', 1.08, 0.45],
    ];

    /** Fator de movimento pelo dia da semana (0 = domingo). */
    private const FATOR_DIA_SEMANA = [0 => 0.8, 1 => 1.0, 2 => 1.0, 3 => 1.0, 4 => 1.0, 5 => 1.2, 6 => 1.4];

    /** Produtos vendidos em 3 marcas: [nome, preço R$, vendas/dia da marca líder]. */
    private const CATALOGO_COM_MARCA = [
        'Mercearia' => [
            ['Arroz tipo 1 5kg', 26.90, 3], ['Feijão carioca 1kg', 8.49, 4], ['Açúcar cristal 2kg', 9.29, 2.5],
            ['Macarrão espaguete 500g', 4.79, 3], ['Farinha de trigo 1kg', 5.49, 1.5], ['Fubá 1kg', 4.29, 1],
            ['Sal refinado 1kg', 2.99, 1], ['Molho de tomate 300g', 2.89, 2.5], ['Extrato de tomate 140g', 3.29, 1],
            ['Sardinha em lata 125g', 6.49, 1], ['Milho em conserva 170g', 4.19, 1], ['Biscoito recheado 130g', 3.49, 3],
            ['Biscoito cream cracker 350g', 5.99, 1.5], ['Achocolatado 400g', 8.99, 1.2], ['Farofa pronta 250g', 4.49, 0.8],
            ['Maionese 500g', 9.49, 1], ['Margarina 500g', 8.79, 2], ['Leite condensado 395g', 7.49, 1.5],
            ['Creme de leite 200g', 3.99, 1.5], ['Gelatina 20g', 1.99, 1], ['Tempero completo 300g', 5.49, 0.7],
            ['Vinagre 750ml', 3.49, 0.8], ['Aveia em flocos 200g', 4.99, 0.6], ['Café torrado 250g', 11.90, 2],
        ],
        'Bebidas' => [
            ['Refrigerante cola 2L', 9.99, 5], ['Refrigerante guaraná 2L', 8.49, 4], ['Suco em pó 25g', 1.49, 2],
            ['Água mineral 500ml', 2.29, 6], ['Água mineral 1,5L', 3.99, 2], ['Cerveja lata 350ml', 3.99, 10],
            ['Suco de caixinha 1L', 7.49, 1], ['Energético 250ml', 8.99, 0.6],
        ],
        'Limpeza' => [
            ['Detergente 500ml', 2.49, 3], ['Sabão em pó 800g', 13.90, 1.2], ['Água sanitária 1L', 3.79, 1.5],
            ['Amaciante 2L', 14.90, 0.8], ['Desinfetante 500ml', 4.99, 1], ['Esponja de louça', 2.49, 1.2],
            ['Papel higiênico 12 rolos', 21.90, 1.5], ['Saco de lixo 50L', 6.99, 0.8],
        ],
        'Higiene' => [
            ['Sabonete 85g', 2.49, 3], ['Creme dental 90g', 4.99, 1.5], ['Shampoo 350ml', 14.90, 0.5],
            ['Desodorante 150ml', 12.90, 0.6], ['Absorvente 8un', 5.49, 0.7], ['Escova de dentes', 6.99, 0.4],
        ],
        'Laticínios' => [
            ['Iogurte 170g', 2.99, 2], ['Requeijão 200g', 7.99, 1.2], ['Manteiga 200g', 12.90, 0.6],
        ],
    ];

    /** Produtos sem marca: [nome, preço R$, vendas/dia, granel (kg)?]. */
    private const CATALOGO_SEM_MARCA = [
        'Hortifrúti' => [
            ['Banana prata kg', 5.99, 8, true], ['Tomate kg', 7.99, 6, true], ['Batata kg', 5.49, 6, true],
            ['Cebola kg', 4.99, 5, true], ['Alho kg', 29.90, 0.8, true], ['Laranja kg', 3.99, 5, true],
            ['Maçã kg', 9.99, 3, true], ['Cenoura kg', 4.99, 3, true], ['Limão kg', 4.49, 2, true],
            ['Mamão kg', 6.99, 2, true], ['Pimentão kg', 9.99, 1.5, true], ['Abacate kg', 7.99, 1, true],
            ['Alface unidade', 2.99, 4, false], ['Couve maço', 3.49, 1.5, false], ['Ovos dúzia', 11.90, 5, false],
        ],
        'Padaria' => [
            ['Pão francês kg', 15.90, 7, true], ['Pão de queijo kg', 32.90, 1, true],
            ['Bolo caseiro', 18.90, 0.8, false], ['Rosca doce', 9.90, 1, false],
        ],
        'Açougue e Frios' => [
            ['Frango inteiro kg', 12.90, 3, true], ['Carne moída kg', 34.90, 3, true], ['Linguiça toscana kg', 22.90, 2, true],
            ['Mussarela kg', 49.90, 1.5, true], ['Presunto kg', 39.90, 1.5, true], ['Salsicha kg', 14.90, 1.5, true],
        ],
    ];

    private Randomizer $rng;

    /** @var list<string> data (Y-m-d) por "o" */
    private array $datas = [];

    /** @var list<float> fator do dia da semana por "o" */
    private array $fatores = [];

    /** @var list<ProdutoRegistro>|null */
    private ?array $produtos = null;

    /** @var list<VendaRegistro> */
    private array $vendas = [];

    /** @var list<CustoRegistro> */
    private array $custos = [];

    public function __construct(
        private readonly int $semente,
        private readonly CarbonImmutable $dataReferencia,
    ) {}

    public function nome(): string
    {
        return 'ficticia';
    }

    public function dataReferencia(): CarbonImmutable
    {
        return $this->dataReferencia;
    }

    public function produtos(): iterable
    {
        $this->gerar();

        return $this->produtos;
    }

    public function vendas(): iterable
    {
        $this->gerar();

        return $this->vendas;
    }

    public function historicoCustos(): iterable
    {
        $this->gerar();

        return $this->custos;
    }

    private function gerar(): void
    {
        if ($this->produtos !== null) {
            return;
        }

        $this->rng = new Randomizer(new Mt19937($this->semente));
        $this->produtos = [];

        for ($o = 0; $o < self::DIAS; $o++) {
            $dia = $this->dataReferencia->subDays($o);
            $this->datas[$o] = $dia->toDateString();
            $this->fatores[$o] = self::FATOR_DIA_SEMANA[$dia->dayOfWeek];
        }

        $codigo = 10001;

        foreach (self::CATALOGO_COM_MARCA as $categoria => $itens) {
            foreach ($itens as [$nome, $preco, $porDia]) {
                foreach (self::MARCAS as [$marca, $fatorPreco, $fatorVenda]) {
                    $this->produtoComum((string) $codigo++, "{$nome} {$marca}", $categoria, $preco * $fatorPreco, $porDia * $fatorVenda, false);
                }
            }
        }

        foreach (self::CATALOGO_SEM_MARCA as $categoria => $itens) {
            foreach ($itens as [$nome, $preco, $porDia, $granel]) {
                $this->produtoComum((string) $codigo++, $nome, $categoria, $preco, $porDia, $granel);
            }
        }

        $this->casosPlantados();
    }

    /**
     * Produto "saudável": margem entre 22% e 40%, eventual aumento de custo pequeno (até 4%),
     * estoque para 15 a 45 dias (perecíveis: ver DIAS_DE_ESTOQUE_PERECIVEL) e, se vende quase todo dia, venda no último dia.
     */
    private function produtoComum(string $codigo, string $nome, string $categoria, float $precoReais, float $porDia, bool $granel): void
    {
        $preco = $this->precoComercial($precoReais);
        $porDia = max(0.4, $porDia);

        $custo = (int) round($preco * (1 - $this->rng->getFloat(0.22, 0.40)));

        if ($this->rng->getInt(0, 1) === 1) {
            $custoAnterior = (int) round($custo / (1 + $this->rng->getFloat(0.01, 0.04)));
            $this->custo(89, $codigo, $custoAnterior);
            $this->custo($this->rng->getInt(10, 80), $codigo, $custo);
        } else {
            $this->custo(89, $codigo, $custo);
        }

        for ($o = 89; $o >= 0; $o--) {
            $quantidade = $this->quantidade($porDia, $o, $granel);

            if ($quantidade == 0 && $o === 0 && $porDia >= 0.7) {
                $quantidade = $granel ? 0.5 : 1;
            }

            if ($quantidade > 0) {
                $this->venda($o, $codigo, $quantidade, $preco);
            }
        }

        $dias = $this->rng->getFloat(15, 45);
        if ([$minimo, $maximo] = self::DIAS_DE_ESTOQUE_PERECIVEL[$categoria] ?? null) {
            $dias = $minimo + ($dias - 15) / 30 * ($maximo - $minimo); // mesmo sorteio, outra faixa
        }
        $estoque = $porDia * $dias;
        $estoque = $granel ? round($estoque, 3) : ceil($estoque);

        $this->produtos[] = new ProdutoRegistro($codigo, $nome, $categoria, $preco, $custo, $estoque);
    }

    private function casosPlantados(): void
    {
        $c = self::CASOS;
        $todoDia = fn (int $o) => true;
        $nunca = fn (int $o) => false;
        $paraDias = fn (float $dias) => fn (float $media) => ceil($media * $dias);

        // Falta na gôndola
        $this->plantado($c['falta_leite'], 'Leite integral 1L Vale Verde', 'Laticínios', 549, 419,
            fn ($o) => $o >= 4, 12, $paraDias(12));
        $this->plantado($c['falta_pao_forma'], 'Pão de forma 500g', 'Padaria', 899, 630,
            fn ($o) => $o >= 3, 4, $paraDias(12));
        $this->plantado($c['quase_falta'], 'Biscoito de polvilho 100g', 'Mercearia', 449, 310,
            fn ($o) => $o >= 31 || ($o >= 4 && $o % 3 !== 0), 1.5, $paraDias(15));

        // Dinheiro parado
        $this->plantado($c['parado_panetone'], 'Panetone 400g', 'Mercearia', 2490, 1400,
            fn ($o) => $o >= 75, 2, 48);
        $this->plantado($c['parado_kit_presente'], 'Kit presente sabonetes', 'Higiene', 3490, 2200,
            $nunca, 0, 12);
        $this->plantado($c['quase_parado'], 'Cera líquida 750ml', 'Limpeza', 1290, 840,
            fn ($o) => $o >= 29 && $o % 5 === 4, 1, 20);

        // Margem corroída
        $this->plantado($c['margem_baixa_cafe'], 'Café torrado 500g Bom Dia', 'Mercearia', 1890, 1690,
            $todoDia, 3, $paraDias(15));
        $this->plantado($c['margem_queda_oleo'], 'Óleo de soja 900ml Da Terra', 'Mercearia', 849, 710,
            $todoDia, 5, $paraDias(15), custos: [[89, 620], [20, 710]]);
        $this->plantado($c['quase_margem'], 'Feijão preto 1kg Vale Verde', 'Mercearia', 999, 824,
            $todoDia, 2, $paraDias(15), custos: [[89, 779], [40, 824]]);

        // Comprar agora
        $this->plantado($c['comprar_arroz'], 'Arroz tipo 1 5kg Campo Bom', 'Mercearia', 2790, 2150,
            $todoDia, 8, fn ($media) => floor($media * 2.5));
        $this->plantado($c['comprar_fermento'], 'Fermento em pó 100g', 'Mercearia', 449, 300,
            $todoDia, 1, fn ($media) => floor($media * 3));
        $this->plantado($c['comprar_acucar_zerado'], 'Açúcar cristal 5kg Campo Bom', 'Mercearia', 2190, 1640,
            fn ($o) => $o >= 5, 4, 0);
        $this->plantado($c['quase_comprar'], 'Vinagre de maçã 750ml', 'Mercearia', 689, 450,
            $todoDia, 2, $paraDias(7.5));

        // Casos de borda
        $this->plantado($c['sem_custo'], 'Detergente neutro 500ml Campo Bom', 'Limpeza', 269, null,
            $todoDia, 3, $paraDias(15));
        $this->plantado($c['estoque_negativo'], 'Refrigerante cola 2L Campo Bom', 'Bebidas', 899, 630,
            $todoDia, 5, -6);
        $this->plantado($c['novo_iogurte'], 'Iogurte grego 100g', 'Laticínios', 399, 260,
            fn ($o) => $o <= 9, 3, 30, custos: [[10, 260]]);
        $this->plantado($c['novo_sem_venda'], 'Biscoito integral 200g Campo Bom', 'Mercearia', 599, 400,
            $nunca, 0, 24, custos: [[5, 400]]);
        $this->plantado($c['preco_zero'], 'Sacola retornável', 'Outros', 0, 120,
            $todoDia, 1, 50);

        // Resultados
        $this->plantado($c['resolvido_margem'], 'Molho de tomate 340g', 'Mercearia', 389, 290,
            $todoDia, 4, $paraDias(15), precoAntes: [self::DIAS_FOTO_ANTERIOR, 329]);
        $this->plantado($c['sumiu_sem_venda'], 'Vela aromática 200g', 'Casa', 1990, 1100,
            $nunca, 0, 0);

        // Risco de vencimento
        $this->plantado($c['risco_iogurte'], 'Iogurte natural 170g', 'Laticínios', 399, 260,
            $todoDia, 3, $paraDias(30));

        // Lucro a mais (preço antigo até o dia da foto mais antiga, inclusive)
        $antiga = self::DIAS_FOTO_MAIS_ANTIGA;
        $this->plantado($c['lucro_cerveja'], 'Cerveja lata 350ml Campo Bom', 'Bebidas', 449, 340,
            $todoDia, 10, $paraDias(15), precoAntes: [$antiga, 399]);
        $this->plantado($c['lucro_queijo'], 'Queijo prato kg', 'Açougue e Frios', 5490, 4200,
            $todoDia, 1.5, $paraDias(15), precoAntes: [$antiga, 4790]);
        $this->plantado($c['lucro_papel'], 'Papel higiênico 12 rolos Campo Bom', 'Limpeza', 2390, 1850,
            $todoDia, 1.5, $paraDias(15), precoAntes: [$antiga, 2090]);

        // Vendas de um código que não existe no cadastro
        for ($o = 89; $o >= 0; $o -= 2) {
            $this->venda($o, self::CODIGO_SEM_CADASTRO, 1, 350);
        }
    }

    /**
     * @param  Closure(int): bool  $vendeEm  em quais dias ("o") o produto vende
     * @param  Closure(float): float|float|int  $estoque  fixo ou calculado pela média diária dos últimos 28 dias
     * @param  list<array{int, int}>|null  $custos  [[o, custo em centavos], ...]
     * @param  array{int, int}|null  $precoAntes  [o, preço]: desse dia para trás vendia por esse preço
     */
    private function plantado(
        string $codigo, string $nome, string $categoria, int $preco, ?int $custo,
        Closure $vendeEm, float $porDia, Closure|float|int $estoque, ?array $custos = null, ?array $precoAntes = null,
    ): void {
        $custos ??= $custo === null ? [] : [[89, $custo]];
        foreach ($custos as [$o, $valor]) {
            $this->custo($o, $codigo, $valor);
        }

        $ultimos28 = 0;
        for ($o = 89; $o >= 0; $o--) {
            if (! $vendeEm($o)) {
                continue;
            }
            $quantidade = max(1, $this->poisson($porDia * $this->fatores[$o]));
            $this->venda($o, $codigo, $quantidade, $precoAntes !== null && $o >= $precoAntes[0] ? $precoAntes[1] : $preco);
            if ($o < 28) {
                $ultimos28 += $quantidade;
            }
        }

        if ($estoque instanceof Closure) {
            $estoque = $estoque($ultimos28 / 28);
        }

        $this->produtos[] = new ProdutoRegistro($codigo, $nome, $categoria, $preco, $custo, (float) $estoque);
    }

    private function quantidade(float $porDia, int $o, bool $granel): float
    {
        $unidades = $this->poisson($porDia * $this->fatores[$o]);

        if (! $granel || $unidades === 0) {
            return $unidades;
        }

        return round($unidades * $this->rng->getFloat(0.3, 1.5), 3);
    }

    /** Sorteio de Poisson (algoritmo de Knuth): quantas vendas num dia com média $media. */
    private function poisson(float $media): int
    {
        $limite = exp(-$media);
        $k = 0;
        $p = 1.0;

        do {
            $k++;
            $p *= $this->rng->nextFloat();
        } while ($p > $limite);

        return $k - 1;
    }

    /** R$ 29,05 → 2909 centavos (preço terminando em 9, como no mercado). */
    private function precoComercial(float $reais): int
    {
        return (int) (round($reais * 10) * 10 - 1);
    }

    private function venda(int $o, string $codigo, float $quantidade, int $preco): void
    {
        $this->vendas[] = new VendaRegistro($this->datas[$o], $codigo, $quantidade, $preco);
    }

    private function custo(int $o, string $codigo, int $centavos): void
    {
        $this->custos[] = new CustoRegistro($this->datas[$o], $codigo, $centavos);
    }
}
