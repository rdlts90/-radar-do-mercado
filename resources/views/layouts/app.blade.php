<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Resumo') · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-100 font-sans text-stone-900 antialiased" @production data-guardar-telas @endproduction>

    @if ($demo ?? false)
        <div class="sticky top-0 z-20 bg-amber-400 px-4 py-2 text-center text-sm font-semibold text-amber-950">
            Dados de demonstração: mercado fictício
        </div>
    @endif

    <header class="bg-emerald-800 text-white">
        <div class="mx-auto flex max-w-5xl items-baseline justify-between gap-3 px-4 pt-4 pb-2">
            <a href="{{ route('resumo') }}" class="text-lg font-bold">{{ config('app.name') }}</a>
            @isset($referencia)
                <span class="text-sm text-emerald-100">Dados até {{ $referencia->format('d/m/Y') }}</span>
            @endisset
        </div>

        @isset($contagem)
            @php
                $abas = [['Resumo', route('resumo'), request()->routeIs('resumo'), null]];
                foreach (\App\Alertas\TipoAlerta::cases() as $t) {
                    $abas[] = [$t->titulo(), route('alertas', $t), request()->route('tipo') === $t, $contagem[$t->value]];
                }
                $abas[] = ['Resultados', route('resultados'), request()->routeIs('resultados'), null];
            @endphp
            <nav class="mx-auto flex max-w-5xl gap-1 overflow-x-auto px-2 text-sm" aria-label="Telas">
                @foreach ($abas as [$nome, $url, $ativa, $quantos])
                    <a href="{{ $url }}"
                       @class([
                           'shrink-0 rounded-t-lg px-3 py-2 font-medium whitespace-nowrap',
                           'bg-stone-100 text-emerald-900' => $ativa,
                           'text-emerald-50 hover:bg-emerald-700' => ! $ativa,
                       ])
                       @if ($ativa) aria-current="page" @endif>
                        {{ $nome }}
                        @if ($quantos !== null)
                            <span @class([
                                'ml-1 rounded-full px-1.5 text-xs',
                                'bg-emerald-800 text-white' => $ativa,
                                'bg-emerald-950/40' => ! $ativa,
                            ])>{{ $quantos }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>
        @endisset
    </header>

    <main class="mx-auto max-w-5xl px-4 py-5">
        @yield('conteudo')
    </main>
</body>
</html>
