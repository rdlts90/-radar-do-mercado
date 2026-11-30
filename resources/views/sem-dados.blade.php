@extends('layouts.app')

@section('titulo', 'Sem dados')

@section('conteudo')
    <div class="mx-auto max-w-md rounded-xl bg-white p-6 text-center shadow-sm">
        <h1 class="text-lg font-bold">Ainda não há dados do mercado</h1>
        <p class="mt-2 text-sm text-stone-600">
            Carregue os dados do sistema do mercado para ver onde está o dinheiro.
        </p>
        <p class="mt-4 text-xs text-stone-500">
            Para a demonstração, rode <code class="rounded bg-stone-100 px-1">php artisan mercado:demo</code>.
        </p>
    </div>
@endsection
