<?php
namespace App\Services;

use App\Models\Chat;
use App\Models\Message;


class CrossModeContextService
{
    public function forChat(Chat $chat, string $query = ''): string
    {
        if (! $chat->user?->memory_enabled) return '';
        // Only this account and this character; never merge companion identities.
        $otherChats = Chat::query()->where('user_id', $chat->user_id)
            ->where('character_id', $chat->character_id)->whereKeyNot($chat->id)
            ->with('summary')->latest('updated_at')->limit(12)->get();
        $terms = collect(preg_split('/[^a-z0-9]+/i', strtolower($query)) ?: [])
            ->filter(fn ($term) => strlen($term) > 3)->unique()->take(8);
        $ranked = $otherChats->sortByDesc(function ($other) use ($terms) {
            $text = strtolower($other->title.' '.$other->pinned_memory.' '.$other->summary?->summary.' '.$other->summary?->manual_notes);
            return $terms->sum(fn ($term) => substr_count($text, $term));
        })->take(4);
        // Chat-scoped facts belong exclusively to their source conversation.
        $parts = [];
        foreach ($ranked as $other) {
            $history = Message::query()->where('chat_id', $other->id)->whereIn('role', ['user', 'assistant'])
                ->latest('id')->limit(6)->get()->reverse()
                ->map(fn ($message) => strtoupper($message->role).': '.mb_substr($message->content, 0, 700))->implode("\n");
            $parts[] = 'Saved conversation: '.mb_substr($other->title, 0, 120)."\n".
                mb_substr(implode("\n", array_filter([$other->pinned_memory, $other->summary?->summary, $other->summary?->manual_notes, $history])), 0, 2200);
        }
        return mb_substr(implode("\n\n", $parts), 0, 7000);
    }
}
