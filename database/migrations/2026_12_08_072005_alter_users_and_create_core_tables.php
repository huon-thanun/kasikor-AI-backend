
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Create default roles without duplicating existing records.
        DB::table('roles')->insertOrIgnore([
            ['name' => 'admin', 'description' => 'System administrator'],
            ['name' => 'farmer', 'description' => 'Farmer and normal user'],
        ]);

        $farmerRoleId = DB::table('roles')
            ->where('name', 'farmer')
            ->value('id');

        // Extend existing Laravel users table.
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')
                ->nullable()
                ->after('id')
                ->constrained('roles')
                ->restrictOnDelete();

            $table->string('phone_number', 20)
                ->nullable()
                ->unique();

            $table->string('firebase_uid', 128)
                ->nullable()
                ->unique();

            $table->timestamp('phone_verified_at')->nullable();
        });

        // Existing users receive the farmer role.
        DB::table('users')
            ->whereNull('role_id')
            ->update(['role_id' => $farmerRoleId]);

        // Make role_id required after assigning existing users.
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id')->nullable(false)->change();
            $table->string('email')->nullable()->change();
        });

        // 3. farmer_profiles
        Schema::create('farmer_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->unique()
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('gender', 20)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('province', 100)->nullable();
            $table->string('district', 100)->nullable();
            $table->string('commune', 100)->nullable();
            $table->string('village', 100)->nullable();
            $table->decimal('farm_size', 10, 2)->nullable();
            $table->string('farm_size_unit', 20)->nullable();
            $table->unsignedSmallInteger('farming_experience_years')
                ->nullable();

            $table->timestamps();
        });

        // 4. crop_categories
        Schema::create('crop_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->timestamps();
        });

        // 5. crops
        Schema::create('crops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')
                ->constrained('crop_categories')
                ->restrictOnDelete();

            $table->string('name', 150);
            $table->string('scientific_name', 150)->nullable();
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index('name');
        });

        // 6. disease_categories
        Schema::create('disease_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // 7. diseases
        Schema::create('diseases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')
                ->constrained('disease_categories')
                ->restrictOnDelete();

            $table->string('name', 150);
            $table->string('scientific_name', 150)->nullable();
            $table->text('description')->nullable();
            $table->text('symptoms')->nullable();
            $table->text('causes')->nullable();
            $table->text('prevention')->nullable();
            $table->string('severity', 20)->nullable();
            $table->string('image_path')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index('name');
        });

        // 8. crop_diseases
        Schema::create('crop_diseases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crop_id')
                ->constrained('crops')
                ->cascadeOnDelete();

            $table->foreignId('disease_id')
                ->constrained('diseases')
                ->cascadeOnDelete();

            $table->timestamps();

            $table->unique(['crop_id', 'disease_id']);
        });

        // 9. care_guides
        Schema::create('care_guides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('disease_id')
                ->constrained('diseases')
                ->cascadeOnDelete();

            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('treatment_type', 50)->nullable();
            $table->string('estimated_duration', 100)->nullable();
            $table->timestamps();
        });

        // 10. care_guide_steps
        Schema::create('care_guide_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('care_guide_id')
                ->constrained('care_guides')
                ->cascadeOnDelete();

            $table->unsignedSmallInteger('step_number');
            $table->string('title', 200);
            $table->text('instruction');
            $table->string('image_path')->nullable();
            $table->timestamps();

            $table->unique(['care_guide_id', 'step_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('care_guide_steps');
        Schema::dropIfExists('care_guides');
        Schema::dropIfExists('crop_diseases');
        Schema::dropIfExists('diseases');
        Schema::dropIfExists('disease_categories');
        Schema::dropIfExists('crops');
        Schema::dropIfExists('crop_categories');
        Schema::dropIfExists('farmer_profiles');

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['role_id']);
            $table->dropUnique(['phone_number']);
            $table->dropUnique(['firebase_uid']);
            $table->dropColumn([
                'role_id',
                'phone_number',
                'firebase_uid',
                'phone_verified_at',
            ]);
        });

        // email intentionally remains nullable to avoid data loss.
    }
};
