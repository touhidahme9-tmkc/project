<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('institutions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 50)->unique();
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->string('logo_url')->nullable();
            $table->string('primary_color', 20)->default('#4F46E5');
            $table->enum('status', ['active', 'suspended', 'pending'])->default('active');
            $table->string('subscription_plan', 50)->default('standard');
            $table->timestamp('subscription_expires_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
        });

        Schema::create('institution_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained('institutions')->cascadeOnDelete();
            $table->string('timezone', 64)->default('UTC');
            $table->string('date_format', 32)->default('Y-m-d');
            $table->boolean('allow_student_registration')->default(true);
            $table->boolean('require_email_verification')->default(false);
            $table->boolean('require_admin_2fa')->default(false);
            $table->string('report_signatory_name')->nullable();
            $table->string('report_signatory_title')->nullable();
            $table->json('branding_config')->nullable();
            $table->json('security_config')->nullable();
            $table->timestamps();

            $table->unique('institution_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('institution_id')->nullable()->after('id')->constrained('institutions')->nullOnDelete();
            $table->string('phone', 30)->nullable()->after('email');
            $table->string('avatar_url')->nullable()->after('phone');
            $table->enum('status', ['active', 'suspended', 'pending'])->default('active')->after('avatar_url');
            $table->boolean('two_factor_enabled')->default(false)->after('status');
            $table->string('two_factor_secret')->nullable()->after('two_factor_enabled');
            $table->string('two_factor_otp', 10)->nullable()->after('two_factor_secret');
            $table->timestamp('two_factor_otp_expires_at')->nullable()->after('two_factor_otp');
            $table->timestamp('phone_verified_at')->nullable()->after('email_verified_at');
            $table->timestamp('last_login_at')->nullable()->after('remember_token');
            $table->softDeletes();

            $table->index(['institution_id', 'status']);
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->nullable()->constrained('institutions')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('slug', 100);
            $table->string('description')->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamps();

            $table->unique(['institution_id', 'slug']);
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 120)->unique();
            $table->string('module', 60);
            $table->string('description')->nullable();
            $table->timestamps();

            $table->index('module');
        });

        Schema::create('role_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['role_id', 'user_id']);
        });

        Schema::create('permission_role', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['permission_id', 'role_id']);
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained('institutions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('student_code', 60);
            $table->string('roll_number', 60)->nullable();
            $table->string('admission_number', 60)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('guardian_name')->nullable();
            $table->string('guardian_phone', 30)->nullable();
            $table->json('accessibility_accommodations')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['institution_id', 'student_code']);
            $table->unique('user_id');
            $table->index(['institution_id', 'roll_number']);
        });

        Schema::create('examiners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained('institutions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('employee_code', 60);
            $table->string('department', 120)->nullable();
            $table->string('designation', 120)->nullable();
            $table->string('qualification', 160)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['institution_id', 'employee_code']);
            $table->unique('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('examiners');
        Schema::dropIfExists('students');
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('institution_id');
            $table->dropColumn([
                'phone', 'avatar_url', 'status', 'two_factor_enabled',
                'two_factor_secret', 'two_factor_otp', 'two_factor_otp_expires_at',
                'phone_verified_at', 'last_login_at', 'deleted_at'
            ]);
        });
        Schema::dropIfExists('institution_settings');
        Schema::dropIfExists('institutions');
    }
};
