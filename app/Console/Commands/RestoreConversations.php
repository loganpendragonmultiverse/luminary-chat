<?php

namespace App\Console\Commands;

use App\Models\Character;
use App\Models\Chat;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RestoreConversations extends Command
{
    protected $signature = 'luminary:restore {file} {email} {--apply}';

    protected $description = 'Preview or restore an account export into an empty local account';

    public function handle(): int
    {
        $path = $this->argument('file');
        if (! is_file($path) || filesize($path) > 67108864 || ! is_readable($path)) {
            $this->error('Choose a readable local export up to 64 MiB.');

            return self::FAILURE;
        }
        $input = json_decode(file_get_contents($path), true, 64);
        $email = $this->argument('email');
        $owner = User::where('email', $email)->first();
        if (! $owner || data_get($input, 'account.email') !== $owner->email ||
            data_get($input, 'package_version') !== 'luminary-account-export.v1' ||
            ! is_array($input['chats'] ?? null) || ! is_array($input['memory_entries'] ?? null)) {
            $this->error('A matching local account and a Luminary account export are required.');

            return self::FAILURE;
        }
        $this->info(count($input['chats']).' conversations and '.count($input['memory_entries']).' memory records. No credentials or permissions will be changed.');
        if (! $this->option('apply')) {
            return self::SUCCESS;
        }

        return DB::transaction(function () use ($owner, $input) {
            User::whereKey($owner->id)->lockForUpdate()->firstOrFail();
            if (Chat::where('user_id', $owner->id)->exists()) {
                $this->error('Restore requires an empty conversation history.');

                return self::FAILURE;
            }
            $profiles = [];
            $threads = [];
            $person = function (array $data, string $key) use (&$profiles, $owner) {
                if (isset($profiles[$key])) {
                    return $profiles[$key];
                }
                $allowed = ['name', 'short_description', 'personality', 'scenario', 'first_message', 'long_bio', 'writing_style', 'tone', 'companion_form', 'randomize_initial_chats', 'initial_chat_style', 'tags', 'lore_notes', 'persona_documents', 'default_model', 'temperature', 'max_tokens', 'top_p', 'is_active', 'is_favorite'];

                return $profiles[$key] = Character::create(['user_id' => $owner->id, 'slug' => 'restored-'.Str::uuid()] + array_intersect_key($data, array_flip($allowed)));
            };
            foreach ($input['characters'] ?? [] as $profile) {
                $person($profile['data'], 'id:'.$profile['id']);
            }
            foreach ($input['chats'] as $row) {
                $key = isset($row['character_id']) ? 'id:'.$row['character_id'] : 'legacy:'.$row['id'];
                $character = $person($row['character'], $key);
                $thread = Chat::create(['user_id' => $owner->id, 'character_id' => $character->id] +
                    array_intersect_key($row, array_flip(['title', 'model', 'temperature', 'max_tokens', 'top_p', 'is_pinned', 'pinned_memory', 'is_archived'])));
                $threads[$row['id']] = $thread;
                foreach ($row['messages'] as $message) {
                    if (! in_array($message['role'], ['assistant', 'user', 'system'], true)) {
                        throw new \InvalidArgumentException('Unexpected message role');
                    }
                    $thread->messages()->create(array_intersect_key($message, array_flip(['role', 'content', 'model', 'token_count', 'edited_at'])));
                }
                if (isset($row['summary'])) {
                    $thread->summary()->create(['summary' => $row['summary']['summary'] ?? '', 'manual_notes' => $row['summary']['manual_notes'] ?? '']);
                }
            }
            $skipped = 0;
            foreach ($input['memory_entries'] as $m) {
                $thread = isset($m['chat_id']) ? ($threads[$m['chat_id']] ?? null) : null;
                $character = $thread?->character ?? ($profiles['id:'.($m['character_id'] ?? '')] ?? null);
                if (! $character || (isset($m['chat_id']) && ! $thread)) {
                    $skipped++;

                    continue;
                }
                $character->memoryEntries()->create(['user_id' => $owner->id, 'chat_id' => $thread?->id] +
                    array_intersect_key($m, array_flip(['title', 'content', 'category', 'is_pinned', 'is_locked', 'confidence', 'importance', 'expires_at', 'status'])));
            }
            if ($skipped) {
                $this->warn($skipped.' unlinked legacy memories left in the original export.');
            }
            $this->info('Restored. Review the conversations and configure your provider separately.');

            return self::SUCCESS;
        });
    }
}
