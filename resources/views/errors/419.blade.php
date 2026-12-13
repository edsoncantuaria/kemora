@extends('layouts.app', ['title' => 'Sessão expirada'])
@section('content')
<div class="auth"><div class="card card-pad text-center" style="padding:40px 24px;">
<div class="eyebrow" style="justify-content:center;">Erro 419</div>
<h1 style="font-size:18px;margin-bottom:10px;">Sessão expirada</h1>
<p class="muted mb-4">Sua sessão expirou por segurança. Atualize a página e tente de novo.</p>
<a class="btn" href="{{ url()->previous() }}">Voltar</a>
</div></div>
@endsection
