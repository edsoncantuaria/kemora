@extends('layouts.app', ['title' => 'Acesso não permitido'])
@section('content')
<div class="auth"><div class="card card-pad text-center" style="padding:40px 24px;">
<div class="eyebrow" style="justify-content:center;">Erro 403</div>
<h1 style="font-size:18px;margin-bottom:10px;">Acesso não permitido</h1>
<p class="muted mb-4">Você não tem permissão para ver esta página.</p>
<a class="btn" href="{{ url('/') }}">Ir para o início</a>
</div></div>
@endsection
