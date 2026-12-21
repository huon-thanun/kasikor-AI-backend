<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('diseases', function (Blueprint $table) {
            $table->string('label_key', 100)->nullable()->unique()->after('category_id');
            $table->string('name_km', 200)->nullable()->after('name');
            $table->text('symptoms_km')->nullable()->after('symptoms');
            $table->text('prevention_km')->nullable()->after('prevention');
            $table->text('treatment_km')->nullable()->after('prevention_km');
        });

        Schema::table('scan_histories', function (Blueprint $table) {
            $table->json('top3')->nullable()->after('image_path');
            $table->string('best_label', 100)->nullable()->after('top3');
            $table->decimal('confidence', 5, 4)->nullable()->after('best_label');
            $table->string('model_version', 100)->nullable()->after('model_name');
        });
    }

    public function down(): void
    {
        Schema::table('scan_histories', function (Blueprint $table) {
            $table->dropColumn(['top3', 'best_label', 'confidence', 'model_version']);
        });

        Schema::table('diseases', function (Blueprint $table) {
            $table->dropUnique(['label_key']);
            $table->dropColumn(['label_key', 'name_km', 'symptoms_km', 'prevention_km', 'treatment_km']);
        });
    }
};
