@extends('layouts.app')

@section('titulo', $tipo->titulo())

@section('conteudo')
    <h1 class="text-xl font-bold">{{ $tipo->titulo() }}</h1>
    <p class="mt-1 max-w-3xl text-sm text-stone-600">{{ $texto->descricao($tipo) }}</p>

    @if ($lista === [])
        <p class="mt-6 rounded-xl bg-white p-6 text-center text-stone-600 shadow-sm">Nenhum produto neste alerta agora.</p>
    @else
        <p class="mt-3 text-sm font-medium text-stone-700">
            {{ count($lista) }} {{ count($lista) === 1 ? 'produto' : 'produtos' }}, do mais importante para o menos importante.
        </p>
        <div class="mt-3 grid items-start gap-3 md:grid-cols-2">
            @foreach ($lista as $alerta)
                <x-cartao-alerta :alerta="$alerta" :texto="$texto" :detalhes="true" />
            @endforeach
        </div>
    @endif
@endsection
