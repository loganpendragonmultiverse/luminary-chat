<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Recall · Luminary</title><style>body{margin:4vh auto;padding:1rem;max-width:46rem;background:#171825;color:#ececf5;font:17px/1.55 system-ui}article,textarea{display:block;padding:1rem;border-radius:14px;background:#26273a;color:inherit;margin:1rem 0;overflow-wrap:anywhere}a,small{color:#c7bbff}button{border:0;background:#d7caff;padding:.7rem 1rem;border-radius:12px;cursor:pointer}textarea{width:95%}</style>
<a href="{{ route('chats.show',$chat) }}">← {{ $chat->title }}</a>
<h1>Memory preview</h1>
<p>See which saved entries rank highest for a draft. This preview stays on your server. Final context also depends on your memory settings and the model budget.</p>
<form method="post" action="{{ route('studio.preview',$chat) }}">@csrf
<label>Draft message<textarea name="draft" maxlength="12000">{{ $text }}</textarea></label><label>Optional input rate in USD per million tokens <input type="number" name="rate" value="{{ $rate }}" min="0" step="any"></label><button>Preview recall</button></form>
@forelse($entries as $item)
<article><small>{{ $item->chat_id ? 'Conversation' : 'Character' }} · {{ $item->is_pinned ? 'Pinned · ' : '' }}{{ $item->matched_terms }} keyword matches · importance {{ $item->importance }} · confidence {{ $item->confidence }}</small>
<h2>{{ $item->title }}</h2><p>{{ $item->content }}</p>
@if($item->chat_id && !$item->is_locked)
<form method="post" action="{{ route('studio.promote',[$chat,$item]) }}">@csrf<button>Share across this character’s chats</button></form>
@endif</article>
@empty<p>No eligible memories yet.</p>@endforelse
@include('recall-controls')
</html>
