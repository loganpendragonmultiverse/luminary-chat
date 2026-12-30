<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('memory_entries', function (Blueprint $table) {
            $table->timestamp('expires_at')->nullable();
            $table->foreignId('source_message_id')->nullable()->constrained('messages')->nullOnDelete();
        });
        Schema::table('chats', function (Blueprint $table) {
            $table->foreignId('branch_parent_id')->nullable()->constrained('chats')->nullOnDelete();
            $table->unsignedSmallInteger('memory_budget')->default(6000);
        });
    }

    public function down(): void
    {
        Schema::table('memory_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('source_message_id');
            $table->dropColumn('expires_at');
        });
        Schema::table('chats', function (Blueprint $table) {
            $table->dropConstrainedForeignId('branch_parent_id');
            $table->dropColumn('memory_budget');
        });
    }
};
