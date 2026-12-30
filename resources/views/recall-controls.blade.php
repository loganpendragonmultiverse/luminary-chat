
<section>
<h2>Review this turn</h2>
@if($errors->any()) <p role="alert">{{ $errors->first() }}</p> @endif
<p>Only the ranked entry block is shown here. The conversation, summaries, character instructions and cross-mode history are separate. Uncheck entries to leave them out of the next reply. Previously quoted facts may still appear in history.</p>
<form method="post" action="{{ route('recall.budget',$chat) }}">@csrf
<label>Entry budget in characters, including pinned entries
<input name="memory_budget" type="number" min="0" max="6000" value="{{ $chat->memory_budget ?? 6000 }}" required></label>
<button>Set budget</button></form>
<form method="post" action="{{ route('messages.store',$chat) }}">@csrf
<input type="hidden" name="content" value="{{ $text }}">
<input type="hidden" name="review_recall" value="1">
@foreach($excerpts as $id=>$excerpt)
<article><label><input type="checkbox" name="recall_ids[]" checked value="{{ $id }}"> {{ $excerpt }}</label></article>
@endforeach
<p>All selected entries use roughly {{ $tokens }} input tokens (four characters per token).
@if($rate !== null) Approximate cost $ {{ number_format($tokens*(float)$rate/1000000,6) }}. @endif</p>
@if($text !== '')<p>Send this reviewed draft to your provider</p><blockquote>{{ $text }}</blockquote><button>Send reviewed draft</button>@endif
</form></section>
<section>
<h2>Memory controls</h2>
<p>Expiry uses {{ config('app.timezone') }}. It stops future recall without deleting revision history. Character scope makes an entry available to other conversations with this character.</p>
@foreach($available as $item)
<article><details><summary>{{ $item->title }} · {{ $item->chat_id ? 'Conversation' : 'Character' }} {{ $item->expires_at?->isPast() ? '· Expired' : '' }}</summary>
<p>{{ $item->content }}</p>
@if(!$item->is_locked)
<form method="post" action="{{ route('recall.edit',[$chat,$item]) }}">@csrf
<p><label>Recall scope <select name="scope">
<option value="chat" @selected($item->chat_id)>This chat only</option>
<option value="character" @selected(!$item->chat_id)>This character</option>
</select></label></p>
<p><label>Expires <input type="datetime-local" name="expires_at" value="{{ $item->expires_at?->format('Y-m-d\TH:i') }}"></label></p>
<p><label>Source message <select name="source_message_id" style="max-width:100%">
<option value="">No message</option>
@foreach($sources as $source)<option value="{{ $source->id }}" @selected($source->id===$item->source_message_id)>#{{ $source->id }} · {{ \Illuminate\Support\Str::limit($source->content,60) }}</option>@endforeach
@if($item->source_message_id && !$sources->contains('id',$item->source_message_id))<option value="keep" selected>Retain existing reference</option>@endif
</select></label></p>
<label><input type="checkbox" name="is_pinned" value="1" @checked($item->is_pinned)> Pin</label>
<button>Save controls</button>
</form>
<form method="post" action="{{ route('memory.destroy',$item) }}">@csrf @method('DELETE')
<p>Retire from future recall in {{ $item->chat_id ? 'this chat' : 'every chat with this character' }}. Prior messages and revisions stay intact.</p><button>Retire entry</button></form>
@else<p>Unlock this entry before changing it.</p>@endif
</details></article>
@endforeach
{{ $available->links() }}
</section>
<section><h2>Related branches</h2>
<p>Adopt a single conversation fact as an independent copy. Changes to one storyline will not update the other.</p>
@forelse($related as $other)
<article><h3><a href="{{ route('studio.preview',$other) }}">{{ $other->title }}</a></h3>
@forelse($other->memoryEntries as $entry)
<form method="post" action="{{ route('recall.adopt',[$chat,$other,$entry]) }}">@csrf
<p>{{ $entry->title }} · {{ $entry->content }}</p><button>Copy into this chat</button></form>
@empty<p>No available facts to adopt.</p>@endforelse
</article>
@empty<p>Branch a message in your conversation to compare it here.</p>@endforelse</section>