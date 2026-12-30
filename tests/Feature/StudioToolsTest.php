<?php

namespace Tests\Feature;

use App\Models\Character;
use App\Models\Chat;
use App\Models\MemoryEntry;
use App\Models\Message;
use App\Models\User;
use App\Services\MemoryContextService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StudioToolsTest extends TestCase
{
    use RefreshDatabase;

    public function test_sample_tools_and_branch_are_private_and_local(): void
    {
        Http::preventStrayRequests();
        $this->get('/sample')->assertOk()->assertSee('observatory');
        $user = User::factory()->create(['memory_enabled' => true]);
        $person = Character::create(['user_id' => $user->id, 'name' => 'Sky', 'slug' => 'sky', 'short_description' => 'A guide', 'personality' => 'Calm', 'scenario' => 'At night', 'first_message' => 'Hi', 'default_model' => 'test', 'temperature' => 0.9, 'max_tokens' => 900, 'top_p' => 0.95, 'is_active' => true]);
        $chat = Chat::create(['user_id' => $user->id, 'character_id' => $person->id, 'title' => 'Sky', 'model' => 'test', 'temperature' => 0.9, 'max_tokens' => 900, 'top_p' => 0.95]);
        $pivot = $chat->messages()->create(['role' => 'user', 'content' => 'First']);
        $chat->messages()->create(['role' => 'assistant', 'content' => 'Later']);
        $entry = $chat->memoryEntries()->create(['user_id' => $user->id, 'character_id' => $person->id, 'title' => '夜空', 'content' => '星空', 'category' => 'general', 'source' => 'manual']);
        $this->actingAs(User::factory()->create())->post(route('studio.branch', $pivot))->assertNotFound();
        $this->actingAs($user)->get(route('studio.tools'))->assertOk();
        $this->post(route('studio.preview', $chat), ['draft' => '星空'])->assertOk()->assertSee('1 keyword');
        $this->post(route('studio.branch', $pivot))->assertRedirect();
        $branch = Chat::latest('id')->firstOrFail();
        $this->assertNotEquals($chat->character_id, $branch->character_id);
        $this->assertSame(['First'], $branch->messages()->pluck('content')->all());
        $this->post(route('studio.promote', [$chat, $entry]))->assertRedirect();
        $this->assertNull($entry->fresh()->chat_id);
        $this->assertEmpty(app(MemoryContextService::class)->forChat($branch));
        $this->assertSame(2, $chat->messages()->count());
        $file = tempnam(sys_get_temp_dir(), 'luminary-');
        try {
            $export = $this->get(route('account.export'))->assertOk()->json();
            $this->assertArrayNotHasKey('venice_api_key', $export['account']);
            file_put_contents($file, json_encode($export, JSON_THROW_ON_ERROR));
            $args = ['file' => $file, 'email' => $user->email];
            $this->artisan('luminary:restore', $args)->assertSuccessful();
            $this->artisan('luminary:restore', $args + ['--apply' => true])->assertFailed();
            Character::where('user_id', $user->id)->delete();
            $this->artisan('luminary:restore', $args + ['--apply' => true])->assertSuccessful();
            $this->assertSame(2, Chat::where('user_id', $user->id)->count());
            $this->assertSame(3, Message::count());
            $this->assertSame(1, MemoryEntry::count());
        } finally {
            unlink($file);
        }
        Http::assertNothingSent();
    }
    public function test_recall_controls_and_branch_transfer_are_scoped(): void
    {
        Http::preventStrayRequests();
        $user = User::factory()->create(['memory_enabled' => true]);
        $person = Character::create(['user_id' => $user->id, 'name' => 'Sky', 'slug' => 'sky', 'short_description' => 'A guide', 'personality' => 'Calm', 'scenario' => 'At night', 'first_message' => 'Hi', 'default_model' => 'test', 'temperature' => 0.9, 'max_tokens' => 900, 'top_p' => 0.95, 'is_active' => true]);
        $chat = Chat::create(['user_id' => $user->id, 'character_id' => $person->id, 'title' => 'Sky', 'model' => 'test', 'temperature' => 0.9, 'max_tokens' => 900, 'top_p' => 0.95]);
        $pivot = $chat->messages()->create(['role' => 'user', 'content' => 'First']);
        $chat->messages()->create(['role' => 'assistant', 'content' => 'Later']);
        $entry = $chat->memoryEntries()->create(['user_id' => $user->id, 'character_id' => $person->id, 'title' => '夜空', 'content' => '星空', 'category' => 'general', 'source' => 'manual']);

        $this->actingAs(User::factory()->create())->post(route('recall.edit', [$chat,$entry]))->assertNotFound();
        $this->actingAs($user)->post(route('recall.edit',[$chat,$entry]),[
            'scope'=>'chat','source_message_id'=>$pivot->id,'expires_at'=>now()->subDay()->format('Y-m-d\TH:i'),'is_pinned'=>1
        ])->assertRedirect();
        $this->assertSame($pivot->id,$entry->fresh()->source_message_id);
        $service=app(MemoryContextService::class);
        $this->assertEmpty($service->forChat($chat));
        $entry->update(['expires_at'=>null]);
        $this->post(route('recall.budget',$chat),['memory_budget'=>0])->assertRedirect();
        $this->assertEmpty($service->forChat($chat->fresh()));
        $this->post(route('studio.branch',$pivot))->assertRedirect();
        $branch=Chat::latest('id')->firstOrFail();
        $this->get(route('studio.preview',$branch))->assertOk()->assertSee('Copy into this chat');
        $this->post(route('recall.adopt',[$branch,$chat,$entry]))->assertRedirect();
        $entry->update(['content'=>'Changed']);
        $this->assertSame('星空',$branch->memoryEntries()->firstOrFail()->content);
        $this->post(route('recall.adopt',[$chat,$chat,$entry]))->assertNotFound();
    }
}
