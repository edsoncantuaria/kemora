@extends('layouts.app', ['title' => 'Algo deu errado'])
@section('content')
<div class="auth"><div class="card card-pad text-center" style="padding:40px 24px;">
<div class="eyebrow" style="justify-content:center;">Erro 500</div>
<h1 style="font-size:28px;margin-bottom:10px;">Algo deu errado</h1>
<p class="muted mb-4">Ocorreu um erro interno. Tente novamente em instantes.</p>
<a class="btn" href="{{ url('/') }}">Ir para o início</a>
</div></div>
@endsection
