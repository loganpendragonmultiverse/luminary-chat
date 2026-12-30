<?php

namespace App\Http\Controllers;

use App\Models\Character;
use App\Models\Chat;
use App\Models\MemoryEntry;
use App\Models\Message;
use App\Services\MemoryContextService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StudioController extends Controller
{
    public function branch(Request $request, Message $message)
    {
        $chat = $message->chat;
        abort_unless($chat && $chat->user_id === $request->user()->id && $chat->character?->user_id === $chat->user_id, 404);
        $copy = DB::transaction(function () use ($chat, $message) {
            // A separate character also isolates automatic extraction and companion context.
            $person = $chat->character->replicate(['template_key', 'is_system', 'is_default', 'slug']);
            $person->forceFill(['slug' => 'branch-'.Str::uuid(), 'is_system' => false, 'is_default' => false,
                'name' => Str::limit($person->name, 65, '').' · Branch'])->save();
            $copy = $chat->replicate(['creation_token', 'room_id', 'pinned_memory', 'archived_at']);
            $copy->forceFill(['character_id' => $person->id, 'branch_parent_id' => $chat->id, 'title' => Str::limit($chat->title, 100, '').' · Branch',
                'is_archived' => false, 'is_pinned' => false])->save();
            foreach ($chat->messages()->where('id', '<=', $message->id)->lazyById(200) as $source) {
                $copy->messages()->create($source->only(['role', 'content', 'model', 'token_count', 'edited_at']));
            }

            return $copy;
        });

        return redirect()->route('chats.show', $copy)->with('status', 'Branch created with a separate character and fresh memory.');
    }

    public function preview(Request $request, Chat $chat, MemoryContextService $context)
    {
        abort_unless($chat->user_id === $request->user()->id, 404);
        $text = $request->validate(['draft' => 'nullable|string|max:12000'])['draft'] ?? '';
        $entries = $request->user()->memory_enabled ? $context->forChat($chat, $text) : collect();

        $available = MemoryEntry::query()->where('user_id', $chat->user_id)
            ->where('character_id', $chat->character_id)->whereNull('superseded_by_id')
            ->where('status','!=','deleted')->where(fn($q) => $q->whereNull('chat_id')->orWhere('chat_id',$chat->id))
            ->latest('id')->paginate(20);
        $related = Chat::where('user_id', $chat->user_id)
            ->where(fn($q) => $q->where('branch_parent_id',$chat->id)->orWhere('id',$chat->branch_parent_id))
            ->with(['memoryEntries' => fn($q)=>$q->where('user_id',$chat->user_id)->where('status','active')
                ->where('is_locked',false)->whereNull('superseded_by_id')
                ->where(fn($q)=>$q->whereNull('expires_at')->orWhere('expires_at','>',now()))->limit(50)])
            ->get();
        $sources = $chat->messages()->reorder()->latest('id')->limit(60)->get();
        $excerpts = $entries->mapWithKeys(fn($entry)=>[$entry->id=>'['.$entry->category.'] '.$entry->title.': '.$entry->content]);
        $tokens = (int) ceil(mb_strlen($excerpts->implode("\n"))/4);
        $rate = $request->validate(['rate'=>'nullable|numeric|min:0|max:1000000'])['rate'] ?? null;
        return response()->view('recall', compact('chat','entries','text','available','related','excerpts','rate','tokens','sources'))->header('Cache-Control', 'private, no-store');
    }

    public function promote(Request $request, Chat $chat, MemoryEntry $entry)
    {
        abort_unless($chat->user_id === $request->user()->id && $entry->user_id === $chat->user_id &&
            $entry->chat_id === $chat->id && $entry->character_id === $chat->character_id &&
            ! $entry->is_locked && ! $entry->superseded_by_id && $entry->status !== 'deleted', 404);
        $entry->update(['chat_id' => null]);

        return redirect()->route('studio.preview', $chat)->with('status', 'Saved for this character.');
    }

    public function tools(Request $request)
    {
        $checks = [
            'PHP 8.3+' => PHP_VERSION_ID >= 80300,
            'Storage' => is_writable(storage_path('app')) && is_writable(storage_path('framework')),
            'Outgoing mail configured' => ! in_array(config('mail.default'), ['log', 'array', null], true),
            'Venice or OpenRouter key saved' => filled($request->user()->venice_api_key) || filled($request->user()->openrouter_api_key),
        ];
        foreach (['mbstring', 'openssl', 'fileinfo', 'dom', 'curl', 'pdo_sqlite'] as $ext) {
            $checks[$ext] = extension_loaded($ext);
        }
        $package = null;
        if ($request->isMethod('POST')) {
            $file = $request->validate(['package' => 'required|file|max:8192'])['package'];
            $package = json_decode($file->get(), true, 64);
            $valid = validator(['data' => $package], [
                'data' => 'required|array', 'data.package_version' => 'required|in:pendragon-chat-package.v1',
                'data.chat.title' => 'required|string|max:255', 'data.character.name' => 'required|string|max:255',
                'data.messages' => 'present|array|max:20000', 'data.messages.*.role' => 'required|in:user,assistant,system',
                'data.messages.*.content' => 'present|string', 'data.memory_entries' => 'sometimes|array',
            ]);
            if ($valid->fails()) {
                return back()->withErrors(['package' => 'Use a Luminary conversation JSON export.']);
            }
        }

        return response()->view('studio-tools', compact('checks','package'))->header('Cache-Control','no-store, private');
    }
}
