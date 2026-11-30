@extends('layouts.app')

@section('titulo', 'Resumo')

@section('conteudo')
    <h1 class="text-xl font-bold">O que fazer esta semana</h1>
    <p class="mt-1 text-sm text-stone-600">
        As {{ count($principais) }} ações que mais valem dinheiro agora. Cada cor é um tipo de dinheiro diferente.
    </p>

    @if ($linhaResultados)
        <a href="{{ route('resultados') }}"
           class="mt-3 block rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-900 ring-1 ring-emerald-200 hover:ring-emerald-600">
            {{ $linhaResultados }} <span class="font-medium">Ver resultados →</span>
        </a>
    @endif

    @if ($principais === [])
        <p class="mt-6 rounded-xl bg-white p-6 text-center text-stone-600 shadow-sm">Nenhum alerta agora. Tudo em ordem.</p>
    @else
        <div class="mt-4 grid gap-3 md:grid-cols-2">
            @foreach ($principais as $i => $alerta)
                <x-cartao-alerta :alerta="$alerta" :texto="$texto" :posicao="$i + 1" />
            @endforeach
        </div>

        <div class="mt-4">
            <button type="button" data-copiar="texto-whatsapp" data-aviso="aviso-whatsapp"
                    class="w-full rounded-xl bg-green-600 px-4 py-3 font-semibold text-white shadow-sm hover:bg-green-700 active:bg-green-800 md:w-auto">
                Copiar resumo para WhatsApp
            </button>
            <p id="aviso-whatsapp" class="mt-2 text-sm font-medium text-green-800" role="status"></p>
            <textarea id="texto-whatsapp" readonly rows="12"
                      class="sr-only mt-2 w-full rounded-lg border border-stone-300 bg-white p-3 text-sm">{{ $whatsapp }}</textarea>
        </div>
    @endif

    <h2 class="mt-8 text-lg font-bold">Total de cada tipo</h2>
    <p class="mt-1 text-sm text-stone-600">Somando todos os alertas. São dinheiros de natureza diferente: não some um com o outro.</p>
    <div class="mt-3 grid gap-3 sm:grid-cols-3">
        @foreach (\App\Alertas\Natureza::cases() as $natureza)
            <div @class([
                'rounded-xl p-4 ring-1',
                'bg-rose-50 ring-rose-200' => $natureza === \App\Alertas\Natureza::VendaEmRisco,
                'bg-amber-50 ring-amber-200' => $natureza === \App\Alertas\Natureza::DinheiroParado,
                'bg-indigo-50 ring-indigo-200' => $natureza === \App\Alertas\Natureza::Margem,
            ])>
                <p class="text-sm font-semibold">{{ $natureza->rotulo() }}</p>
                <p class="mt-1 text-xl font-bold tabular-nums">{{ \App\Apresentacao\Formata::reais($totais[$natureza->value]) }}</p>
                <p class="text-xs text-stone-600">{{ $texto->legendaTotal($natureza) }}</p>
            </div>
        @endforeach
    </div>

    <h2 class="mt-8 text-lg font-bold">Todos os alertas</h2>
    <div class="mt-3 grid gap-2 sm:grid-cols-2">
        @foreach (\App\Alertas\TipoAlerta::cases() as $tipo)
            <a href="{{ route('alertas', $tipo) }}"
               class="flex items-center justify-between rounded-xl bg-white px-4 py-3 shadow-sm ring-1 ring-stone-200 hover:ring-emerald-600">
                <span class="font-medium">{{ $tipo->titulo() }}</span>
                <span class="text-sm text-stone-500">{{ $contagem[$tipo->value] }} {{ $contagem[$tipo->value] === 1 ? 'produto' : 'produtos' }} →</span>
            </a>
        @endforeach
    </div>
@endsection
