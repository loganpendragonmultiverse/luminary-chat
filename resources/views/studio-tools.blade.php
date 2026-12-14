@extends('layouts.app', ['title'=>'Setup & recovery'])
@section('content')
<main class="auth-shell"><section class="auth-card">
<p class="eyebrow">Luminary · Your account</p><h1>Setup & recovery</h1>
@foreach($checks as $label=>$ready)<p>{{ $label }} · <strong>{{ $ready?'Ready':'Check setup' }}</strong></p>@endforeach
<p>Save a key in settings, then choose a model. These checks report local configuration. They never send a paid request. A log mailer writes messages locally.</p>
<a href="{{ route('settings.index') }}">Provider settings</a> · <a href="{{ route('account.export') }}">Download account data</a>
<h2>Restore a conversation</h2><p>Choose an exported chat package. Review it before adding a new character and conversation. Keep exports private.</p>
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
<form method="post" enctype="multipart/form-data" action="{{ route('studio.inspect') }}">@csrf<input type="file" required name="package" accept=".json"><button class="chip-button">Preview</button></form>
@isset($package)
<div class="info-block"><strong>{{ $package['chat']['title'] }}</strong>
<p>{{ $package['character']['name'] }} · {{ count($package['messages']) }} messages · {{ count($package['memory_entries']??[]) }} memories</p>
<form method="post" action="{{ route('chats.import') }}">@csrf<textarea hidden name="chat_json">{{ json_encode($package, JSON_THROW_ON_ERROR) }}</textarea><button class="primary-button">Import a copy</button></form></div>
@endisset
<p><a href="{{ route('chats.index') }}">Back to conversations</a></p>
</section></main>
@endsection
