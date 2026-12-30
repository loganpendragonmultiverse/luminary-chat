<?php

namespace App\Http\Controllers;

use App\Models\Chat;
use App\Models\MemoryEntry;
use Illuminate\Http\Request;

class RecallController extends Controller
{
    public function budget(Request $request, Chat $chat)
    {
        abort_unless($request->user()->id === $chat->user_id, 404);
        $chat->update($request->validate(['memory_budget' => 'required|integer|min:0|max:6000']));

        return redirect()->route('studio.preview', $chat);
    }

    public function edit(Request $request, Chat $chat, MemoryEntry $entry)
    {
        abort_unless(
            $request->user()->id === $chat->user_id && $chat->user_id === $entry->user_id
            && $entry->character_id === $chat->character_id
            && (! $entry->chat_id || $entry->chat_id === $chat->id)
            && ! $entry->is_locked && ! $entry->superseded_by_id && $entry->status !== 'deleted',
            404
        );
        $data = $request->validate([
            'expires_at' => 'nullable|date_format:Y-m-d\TH:i',
            'scope' => 'required|in:chat,character',
            'source_message_id' => ['nullable', 'regex:/^(?:keep|[0-9]+)$/'],
            'is_pinned' => 'nullable|boolean',
        ]);
        $id = $data['source_message_id'] ?? null;
        if ($id === 'keep') {
            $id = $entry->source_message_id;
        } elseif ($id) {
            abort_unless($chat->messages()->whereKey($id)->exists(), 404);
        }
        $entry->update([
            'chat_id' => $data['scope'] === 'character' ? null : $chat->id,
            'expires_at' => $data['expires_at'] ?? null,
            'source_message_id' => $id,
            'is_pinned' => $request->boolean('is_pinned'),
        ]);

        return redirect()->route('studio.preview', $chat);
    }

    public function adopt(Request $request, Chat $chat, Chat $other, MemoryEntry $entry)
    {
        abort_unless($request->user()->id === $chat->user_id && $other->user_id === $chat->user_id
            && ($other->branch_parent_id === $chat->id || $chat->branch_parent_id === $other->id)
            && $entry->user_id === $chat->user_id && $entry->character_id === $other->character_id
            && $entry->chat_id === $other->id && ! $entry->superseded_by_id
            && $entry->status === 'active' && ! $entry->is_locked && ! $entry->expires_at?->isPast(), 404);
        $chat->memoryEntries()->firstOrCreate([
            'user_id' => $chat->user_id,
            'character_id' => $chat->character_id,
            'title' => $entry->title,
            'content' => $entry->content,
        ], $entry->only(['category', 'importance', 'confidence', 'expires_at']) + ['source' => 'branch_copy']);

        return redirect()->route('studio.preview', $chat);
    }
}
