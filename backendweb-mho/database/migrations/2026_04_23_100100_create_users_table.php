<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id('user_id');
            $table->uuid('uuid')->unique();

            $table->unsignedBigInteger('parent_user_id')->nullable();
            $table->foreign('parent_user_id')
                ->references('user_id')
                ->on('users')
                ->onDelete('cascade');

            $table->string('email')->unique()->nullable();
            $table->string('password_hash')->nullable();

            $table->enum('role', [
                'admin',
                'doctor',
                'receptionist',
                'patient',
                'laboratory_personnel',
                'triage_staff'
            ]);

            $table->enum('status', [
                'active',
                'inactive',
                'suspended'
            ])->default('active');

            // The patient's interface language, chosen in the app and restored
            // on sign-in. Null means "never chosen" - the app then inherits the
            // language already selected on the device.
            $table->string('language_pref', 8)->nullable();

            $table->text('firstname')->nullable();
            $table->text('lastname')->nullable();
            $table->text('middlename')->nullable();
            $table->date('birthdate')->nullable();
            $table->text('sex')->nullable();
            $table->text('civil_status')->nullable();
            $table->text('nationality')->nullable();

            $table->text('address')->nullable();

            $table->unsignedBigInteger('barangay_id')->nullable();
            $table->foreign('barangay_id')
                ->references('barangay_id')
                ->on('barangays')
                ->nullOnDelete();

            $table->text('contact_number')->nullable();

            $table->text('emergency_contact')->nullable();
            $table->text('emergency_contact_number')->nullable();

            $table->text('occupation')->nullable();

            $table->text('philhealth_number')->nullable();
            $table->boolean('philhealth_member')->default(false);

            $table->string('prc_license')->nullable();
            $table->text('ptr_number')->nullable();
            $table->string('designation')->nullable();

            $table->enum('employment_status', [
                'contractual',
                'permanent'
            ])->nullable();

            $table->boolean('active_in_service')->nullable();

            $table->string('signature_path')->nullable();
            $table->string('prof_path')->nullable();

            $table->string('employee_number')->nullable();
            $table->date('hire_date')->nullable();

            $table->boolean('is_dependent')->default(false);
            $table->boolean('account_activated')->default(false);

    
            $table->boolean('from_opol')->default(false);

            $table->enum('relationship', [
                'mother',
                'father',
                'guardian'
            ])->nullable();

            $table->boolean('is_first_login')->default(true);
            $table->boolean('must_change_credentials')->default(false);

            $table->string('password_reset_token')->nullable();
            $table->dateTime('password_reset_expires_at')->nullable();

            // Firebase Cloud Messaging device token for the Expo mobile app's
            // push notifications. Null until the device registers.
            $table->string('fcm_token')->nullable()->index();

            // Blind-index columns: deterministic HMAC of the plaintext, so the
            // encrypted columns above remain searchable by equality.
            $table->string('firstname_hash', 64)->nullable()->index();
            $table->string('lastname_hash', 64)->nullable()->index();
            $table->string('middlename_hash', 64)->nullable()->index();
            $table->string('address_hash', 64)->nullable()->index();
            $table->string('contact_number_hash', 64)->nullable()->index();
            $table->string('nationality_hash', 64)->nullable()->index();
            $table->string('philhealth_number_hash', 64)->nullable()->index();

            $table->unsignedSmallInteger('birth_year')->nullable()->index();

            $table->softDeletes();
            $table->timestamps();

            $table->index('role');
            $table->index('status');
            $table->index('parent_user_id');
            $table->index('barangay_id');
            $table->index('is_dependent');
            $table->index('account_activated');
            $table->index('created_at');
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};