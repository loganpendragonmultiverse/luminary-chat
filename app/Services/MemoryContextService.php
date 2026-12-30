<?php

namespace App\Services;

use App\Models\Chat;
use App\Models\MemoryEntry;
use Illuminate\Support\Collection;

class MemoryContextService
{
    public function forChat(Chat $chat, string $query = '', int $limit = 24): Collection
    {
        $terms = collect(preg_split('/[^\\p{L}\\p{N}\\p{M}]+/u', mb_strtolower($query)) ?: [])
            ->filter(fn ($term) => mb_strlen($term) >= 2)
            ->unique()
            ->take(10);

        $ranked = MemoryEntry::query()
            ->where(fn($q)=>$q->whereNull('expires_at')->orWhere('expires_at','>',now()))
            ->where('user_id', $chat->user_id)
            ->where('character_id', $chat->character_id)
            ->where('status', '!=', 'deleted')
            ->whereNull('superseded_by_id')
            ->where(function ($builder) use ($chat) {
                $builder->whereNull('chat_id')->orWhere('chat_id', $chat->id);
            })
            ->lazyById(200)
            ->map(function (MemoryEntry $memory) use ($terms, $chat) {
                $haystack = mb_strtolower($memory->title.' '.$memory->content.' '.$memory->category);
                $relevance = $terms->sum(fn ($term) => substr_count($haystack, $term));
                $memory->matched_terms = $relevance;
                $memory->context_score = ($memory->is_pinned ? 5 : 0)
                    + ($memory->chat_id === $chat->id ? 1.5 : 0)
                    + ($memory->importance * 2)
                    + $memory->confidence
                    + ($relevance * 1.25);

                return $memory;
            })
            ->chunk(200)
            ->reduce(function (Collection $best, $chunk) use ($limit) {
                return $best->concat($chunk)->sortByDesc('context_score')->take(max(1, min($limit, 40)))->values();
            }, collect())
            ->take(max(1, min($limit, 40)))
            ->values();

        $selected = collect();
        $characterBudget = $chat->memory_budget ?? 6000;
        $used = 0;
        foreach ($ranked as $memory) {
            $size = mb_strlen('['.$memory->category.'] '.$memory->title.': '.$memory->content) + ($used > 0 ? 1 : 0);
            if ($used + $size > $characterBudget) {
                continue;
            }
            $selected->push($memory);
            $used += $size;
        }

        return $selected->values();
    }
}
