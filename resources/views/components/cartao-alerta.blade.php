@props(['alerta', 'texto', 'posicao' => null, 'detalhes' => false])

@php
    // Uma cor por natureza, para o dono não confundir tipos de dinheiro.
    [$etiqueta, $valor] = match ($alerta->natureza()) {
        \App\Alertas\Natureza::VendaEmRisco => ['bg-rose-100 text-rose-800', 'text-rose-700'],
        \App\Alertas\Natureza::DinheiroParado => ['bg-amber-100 text-amber-900', 'text-amber-700'],
        \App\Alertas\Natureza::Margem => ['bg-indigo-100 text-indigo-800', 'text-indigo-700'],
    };
@endphp

<article id="produto-{{ $alerta->codigo }}" class="flex scroll-mt-14 flex-col rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-200">
    <div class="flex flex-wrap items-center gap-2 text-xs">
        <span class="rounded-full px-2 py-0.5 font-semibold {{ $etiqueta }}">{{ $alerta->natureza()->rotulo() }}</span>
        @if ($alerta->tipo->titulo() !== $alerta->natureza()->rotulo())
            <span class="text-stone-500">{{ $alerta->tipo->titulo() }}</span>
        @endif
        @if (($alerta->dados['curva'] ?? null) && $alerta->tipo === \App\Alertas\TipoAlerta::ComprarAgora)
            <span class="rounded-full bg-stone-100 px-2 py-0.5 font-semibold text-stone-700">Curva {{ $alerta->dados['curva'] }}</span>
        @endif
    </div>

    <h3 class="mt-2 font-semibold leading-snug">
        @if ($posicao)<span class="text-stone-400">{{ $posicao }}.</span>@endif
        {{ $alerta->produto }}
    </h3>

    <p class="mt-1 text-2xl font-bold tabular-nums {{ $valor }}">{{ \App\Apresentacao\Formata::reais($alerta->valorCentavos) }}</p>
    <p class="text-xs text-stone-500">{{ $texto->legenda($alerta) }}</p>

    <p class="mt-3 text-sm">{{ $texto->acao($alerta) }}</p>

    @if ($detalhes)
        <details class="mt-3 text-sm">
            <summary class="cursor-pointer font-medium text-emerald-800">Por que estou vendo isso?</summary>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-stone-600">
                @foreach ($texto->porque($alerta) as $linha)
                    <li>{{ $linha }}</li>
                @endforeach
            </ul>
        </details>
    @else
        <a href="{{ route('alertas', $alerta->tipo) }}#produto-{{ $alerta->codigo }}"
           class="mt-3 self-start text-sm font-medium text-emerald-800 hover:underline">Por que estou vendo isso? →</a>
    @endif
</article>
