@extends('layouts.app', ['title' => 'Muitas tentativas'])
@section('content')
<div class="auth"><div class="card card-pad text-center" style="padding:40px 24px;">
<div class="eyebrow" style="justify-content:center;">Erro 429</div>
<h1 style="font-size:28px;margin-bottom:10px;">Muitas tentativas</h1>
<p class="muted mb-4">Aguarde um momento antes de tentar novamente.</p>
<a class="btn" href="{{ url('/') }}">Ir para o início</a>
</div></div>
@endsection
