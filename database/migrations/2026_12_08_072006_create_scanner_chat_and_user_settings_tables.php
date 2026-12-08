
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 11. scan_histories
        Schema::create('scan_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->foreignId('crop_id')
                ->nullable()
                ->constrained('crops')
                ->nullOnDelete();

            $table->string('image_path');
            $table->string('model_provider', 100)->nullable();
            $table->string('model_name', 150)->nullable();
            $table->string('status', 30)->default('processing');
            $table->text('error_message')->nullable();
            $table->timestamp('scanned_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'scanned_at']);
        });

        // 12. scan_results
        Schema::create('scan_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scan_history_id')
                ->constrained('scan_histories')
                ->cascadeOnDelete();

            $table->foreignId('disease_id')
                ->nullable()
                ->constrained('diseases')
                ->nullOnDelete();

            $table->unsignedTinyInteger('rank');
            $table->decimal('confidence', 5, 2);
            $table->timestamps();

            $table->unique(['scan_history_id', 'rank']);
        });

        // 13. scan_feedback
        Schema::create('scan_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scan_history_id')
                ->unique()
                ->constrained('scan_histories')
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->boolean('is_correct')->nullable();

            $table->foreignId('actual_disease_id')
                ->nullable()
                ->constrained('diseases')
                ->nullOnDelete();

            $table->text('comment')->nullable();
            $table->timestamps();
        });

        // 14. chat_conversations
        Schema::create('chat_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('title')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index(['user_id', 'updated_at']);
        });

        // 15. chat_messages
        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')
                ->constrained('chat_conversations')
                ->cascadeOnDelete();

            $table->string('sender_type', 20);
            $table->string('message_type', 30)->default('text');
            $table->longText('message')->nullable();
            $table->string('image_path')->nullable();
            $table->string('model_provider', 100)->nullable();
            $table->string('model_name', 150)->nullable();
            $table->unsignedInteger('token_usage')->nullable();
            $table->timestamps();

            $table->index(['conversation_id', 'created_at']);
        });

        // 16. user_consents
        Schema::create('user_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('consent_type', 50);
            $table->string('version', 30);
            $table->boolean('is_accepted')->default(false);
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();

            $table->unique([
                'user_id',
                'consent_type',
                'version',
            ], 'user_consent_unique');
        });

        // 17. user_devices
        Schema::create('user_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('device_name', 150)->nullable();
            $table->string('device_type', 30)->nullable();
            $table->string('fcm_token', 512)->nullable()->unique();
            $table->timestamp('last_active_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_devices');
        Schema::dropIfExists('user_consents');
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_conversations');
        Schema::dropIfExists('scan_feedback');
        Schema::dropIfExists('scan_results');
        Schema::dropIfExists('scan_histories');
    }
};
