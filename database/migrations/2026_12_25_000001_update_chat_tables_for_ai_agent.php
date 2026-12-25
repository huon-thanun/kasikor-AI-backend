<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_conversations', function (Blueprint $table) {
            if (! Schema::hasColumn('chat_conversations', 'scan_id')) {
                $table->foreignId('scan_id')
                    ->nullable()
                    ->after('title')
                    ->constrained('scans')
                    ->nullOnDelete();
            }
        });

        Schema::table('chat_messages', function (Blueprint $table) {
            $table->string('sender_type', 20)->nullable()->change();

            if (! Schema::hasColumn('chat_messages', 'role')) {
                $table->string('role', 20)->default('user')->after('conversation_id');
            }

            if (! Schema::hasColumn('chat_messages', 'content')) {
                $table->text('content')->nullable()->after('role');
            }

            if (! Schema::hasColumn('chat_messages', 'model')) {
                $table->string('model', 150)->nullable()->after('content');
            }

            $table->index(['conversation_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->dropIndex(['conversation_id', 'id']);
            $table->dropColumn(['role', 'content', 'model']);
        });

        Schema::table('chat_conversations', function (Blueprint $table) {
            $table->dropForeign(['scan_id']);
            $table->dropColumn('scan_id');
        });
    }
};
