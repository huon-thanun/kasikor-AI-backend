
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 18. quizzes
        Schema::create('quizzes', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('difficulty', 20)->default('easy');
            $table->string('status', 20)->default('draft');
            $table->unsignedSmallInteger('time_limit')->nullable();
            $table->decimal('passing_score', 5, 2)->default(50.00);
            $table->timestamps();
        });

        // 19. quiz_questions
        Schema::create('quiz_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')
                ->constrained('quizzes')
                ->cascadeOnDelete();

            $table->text('question_text');
            $table->string('question_type', 30)->default('single_choice');
            $table->decimal('points', 6, 2)->default(1.00);
            $table->unsignedSmallInteger('question_order');
            $table->string('image_path')->nullable();
            $table->timestamps();

            $table->unique(['quiz_id', 'question_order']);
        });

        // 20. quiz_options
        Schema::create('quiz_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')
                ->constrained('quiz_questions')
                ->cascadeOnDelete();

            $table->text('option_text');
            $table->boolean('is_correct')->default(false);
            $table->unsignedTinyInteger('option_order');
            $table->timestamps();

            $table->unique(['question_id', 'option_order']);
        });

        // 21. quiz_attempts
        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')
                ->constrained('quizzes')
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->decimal('score', 8, 2)->nullable();
            $table->decimal('total_points', 8, 2)->nullable();
            $table->decimal('percentage', 5, 2)->nullable();
            $table->boolean('passed')->nullable();
            $table->string('status', 20)->default('in_progress');
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });

        // 22. quiz_attempt_answers
        Schema::create('quiz_attempt_answers', function (Blueprint $table) {
            $table->id();

            $table->foreignId('attempt_id')
                ->constrained('quiz_attempts')
                ->cascadeOnDelete();

            $table->foreignId('question_id')
                ->constrained('quiz_questions')
                ->cascadeOnDelete();

            $table->foreignId('option_id')
                ->constrained('quiz_options')
                ->restrictOnDelete();

            $table->boolean('is_correct')->default(false);
            $table->decimal('points_earned', 6, 2)->default(0.00);
            $table->timestamps();

            $table->unique([
                'attempt_id',
                'question_id',
                'option_id',
            ], 'quiz_attempt_answer_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_attempt_answers');
        Schema::dropIfExists('quiz_attempts');
        Schema::dropIfExists('quiz_options');
        Schema::dropIfExists('quiz_questions');
        Schema::dropIfExists('quizzes');
    }
};
