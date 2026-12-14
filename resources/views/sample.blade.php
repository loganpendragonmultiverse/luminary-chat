@extends('layouts.app', ['title'=>'A night at the observatory'])
@section('content')
<main class="auth-shell"><section class="auth-card">
<p class="eyebrow">Interactive sample · No provider required</p>
<h1>One night at the observatory</h1>
<p>Aurora slides a chart across the desk. “The comet returns tonight. Do we wake the village or keep this one to ourselves?”</p>
<details class="info-block" name="path"><summary>Ring the bell</summary><p>Lanterns bloom along the road. Aurora grins and starts showing the children how to find north.</p><strong>Memory for this path</strong><p>You shared the comet with the village.</p></details>
<details class="info-block" name="path"><summary>Stay by the telescope</summary><p>She turns off the lamps. The glass fills with a thin green arc. “Next time,” she whispers, “we bring blankets.”</p><strong>Memory for this path</strong><p>You chose a quiet night with Aurora.</p></details>
<p>These are written examples. In a real chat, use Branch here to explore both paths separately. Live replies need a provider key and can cost money.</p>
<a class="primary-button" href="{{ route('register') }}">Create an account</a> <a href="{{ route('login') }}">Log in</a>
</section></main>
@endsection
