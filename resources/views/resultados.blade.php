@extends('layouts.app')

@section('titulo', 'Resultados')

@section('conteudo')
    <h1 class="text-xl font-bold">Resultados dos ajustes</h1>
    <p class="mt-1 text-sm text-stone-600">
        O que voltou depois que você agiu nos alertas dos últimos {{ $periodo }} dias. Só conta dinheiro com prova nas vendas.
    </p>

    @if (! $temHistorico)
        <p class="mt-6 rounded-xl bg-white p-6 text-center text-stone-600 shadow-sm">{{ __('resultados.primeira_importacao') }}</p>
    @else
        <h2 class="mt-6 text-lg font-bold">Total de cada tipo</h2>
        <p class="mt-1 text-sm text-stone-600">São dinheiros de natureza diferente: não some um com o outro.</p>
        <div class="mt-3 grid gap-3 sm:grid-cols-3">
            @foreach (\App\Alertas\Natureza::cases() as $natureza)
                <div @class([
                    'rounded-xl p-4 ring-1',
                    'bg-rose-50 ring-rose-200' => $natureza === \App\Alertas\Natureza::VendaEmRisco,
                    'bg-amber-50 ring-amber-200' => $natureza === \App\Alertas\Natureza::DinheiroParado,
                    'bg-indigo-50 ring-indigo-200' => $natureza === \App\Alertas\Natureza::Margem,
                ])>
                    <p class="text-sm font-semibold">{{ $textoResultado->total($natureza) }}</p>
                    <p class="mt-1 text-xl font-bold tabular-nums">{{ \App\Apresentacao\Formata::reais($resultados->totais[$natureza->value]) }}</p>
                </div>
            @endforeach
        </div>

        @if ($resultados->abertos > 0)
            <p class="mt-4 rounded-xl bg-white px-4 py-3 text-sm shadow-sm ring-1 ring-stone-200">
                {{ $textoResultado->abertos($resultados->abertos) }}: veja nas listas de alertas.
            </p>
        @endif

        @if ($resultados->itens === [])
            <p class="mt-6 rounded-xl bg-white p-6 text-center text-stone-600 shadow-sm">{{ __('resultados.nenhum', ['dias' => $periodo]) }}</p>
        @else
            <div class="mt-6 grid gap-3 md:grid-cols-2">
                @foreach ($resultados->itens as $item)
                    <article id="produto-{{ $item->codigo }}" class="flex flex-col rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-200">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span @class([
                                'rounded-full px-2 py-0.5 font-semibold',
                                'bg-emerald-100 text-emerald-800' => $item->resolvido(),
                                'bg-stone-200 text-stone-700' => ! $item->resolvido(),
                            ])>{{ $textoResultado->situacao($item) }}</span>
                            <span class="text-stone-500">{{ $item->tipo->titulo() }}</span>
                        </div>

                        <h3 class="mt-2 font-semibold leading-snug">{{ $item->produto }}</h3>

                        @if ($item->resolvido())
                            <p class="mt-1 text-2xl font-bold tabular-nums text-emerald-700">{{ \App\Apresentacao\Formata::reais($item->valorCentavos) }}</p>
                            <p class="text-xs text-stone-500">{{ $textoResultado->legenda($item) }}</p>
                        @endif

                        @foreach ($textoResultado->explicacao($item) as $linha)
                            <p class="mt-2 text-sm text-stone-700">{{ $linha }}</p>
                        @endforeach
                    </article>
                @endforeach
            </div>
        @endif
    @endif
@endsection
