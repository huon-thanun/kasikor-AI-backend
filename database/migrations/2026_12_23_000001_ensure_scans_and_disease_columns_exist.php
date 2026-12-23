<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('diseases', function (Blueprint $table) {
            $table->unsignedBigInteger('category_id')->nullable()->change();

            if (! Schema::hasColumn('diseases', 'label_key')) {
                $table->string('label_key', 150)->nullable()->unique()->after('id');
            }

            if (! Schema::hasColumn('diseases', 'crop_key')) {
                $table->string('crop_key', 100)->nullable()->index()->after('label_key');
            }

            if (! Schema::hasColumn('diseases', 'crop_name_en')) {
                $table->string('crop_name_en', 150)->nullable()->after('crop_key');
            }

            if (! Schema::hasColumn('diseases', 'name_en')) {
                $table->string('name_en', 200)->nullable()->after('crop_name_en');
            }

            if (! Schema::hasColumn('diseases', 'name_km')) {
                $table->string('name_km', 200)->nullable()->after('name_en');
            }

            if (! Schema::hasColumn('diseases', 'is_healthy')) {
                $table->boolean('is_healthy')->default(false)->after('name_km');
            }

            if (! Schema::hasColumn('diseases', 'description_km')) {
                $table->text('description_km')->nullable()->after('description');
            }

            if (! Schema::hasColumn('diseases', 'symptoms_km')) {
                $table->text('symptoms_km')->nullable()->after('symptoms');
            }

            if (! Schema::hasColumn('diseases', 'care_guide_km')) {
                $table->text('care_guide_km')->nullable()->after('prevention');
            }

            if (! Schema::hasColumn('diseases', 'is_published')) {
                $table->boolean('is_published')->default(false)->after('status');
            }
        });

        if (! Schema::hasTable('scans')) {
            Schema::create('scans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')
                    ->constrained('users')
                    ->cascadeOnDelete();

                $table->string('image_path');
                $table->string('status', 30);
                $table->string('top_label_key', 150)->nullable();
                $table->decimal('top_confidence', 5, 4)->nullable();
                $table->json('predictions');
                $table->string('model_version', 100);
                $table->unsignedInteger('latency_ms');
                $table->boolean('feedback_correct')->nullable();
                $table->string('feedback_label_key', 150)->nullable();
                $table->string('feedback_note', 500)->nullable();
                $table->timestamps();

                $table->index(['user_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        // Non-destructive guard migration; schema rollback is handled by 2026_12_21_000001.
    }
};
