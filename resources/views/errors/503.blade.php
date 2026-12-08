@extends('layouts.app', ['title' => 'Serviço indisponível'])
@section('content')
<div class="auth"><div class="card card-pad text-center" style="padding:40px 24px;">
<div class="eyebrow" style="justify-content:center;">Erro 503</div>
<h1 style="font-size:28px;margin-bottom:10px;">Serviço indisponível</h1>
<p class="muted mb-4">O Zelo está temporariamente indisponível. Tente de novo em alguns minutos.</p>
<a class="btn" href="{{ url('/') }}">Ir para o início</a>
</div></div>
@endsection
