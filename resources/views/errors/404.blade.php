@extends('layouts.app', ['title' => 'Página não encontrada'])
@section('content')
<div class="auth"><div class="card card-pad text-center" style="padding:40px 24px;">
<div class="eyebrow" style="justify-content:center;">Erro 404</div>
<h1 style="font-size:28px;margin-bottom:10px;">Página não encontrada</h1>
<p class="muted mb-4">O endereço que você abriu não existe ou foi movido.</p>
<a class="btn" href="{{ url('/') }}">Ir para o início</a>
</div></div>
@endsection
