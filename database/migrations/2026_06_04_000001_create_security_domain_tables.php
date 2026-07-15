<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('group')->default('general');
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('type')->default('text');
            $table->timestamps();
        });

        Schema::create('service_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('icon')->nullable();
            $table->text('image')->nullable();
            $table->text('short_description')->nullable();
            $table->longText('full_description')->nullable();
            $table->json('benefits')->nullable();
            $table->text('who_needs_this')->nullable();
            $table->json('faqs')->nullable();
            $table->json('gallery')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type')->default('corporate');
            $table->string('contact_person')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('service_requested')->nullable();
            $table->date('contract_start_date')->nullable();
            $table->date('contract_end_date')->nullable();
            $table->string('billing_status')->default('unpaid');
            $table->string('account_officer')->nullable();
            $table->timestamps();
        });

        Schema::create('client_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type')->nullable();
            $table->text('address')->nullable();
            $table->timestamps();
        });

        Schema::create('guards', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('guard_id_number')->unique();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('gender')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->text('address')->nullable();
            $table->string('state_of_origin')->nullable();
            $table->string('next_of_kin')->nullable();
            $table->string('next_of_kin_phone')->nullable();
            $table->string('employment_status')->default('active');
            $table->string('rank')->default('Officer');
            $table->date('date_employed')->nullable();
            $table->string('assigned_branch')->nullable();
            $table->string('deployment_status')->default('available');
            $table->json('documents')->nullable();
            $table->json('training_records')->nullable();
            $table->timestamps();
        });

        Schema::create('guard_deployments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->string('site_location');
            $table->unsignedInteger('guards_required')->default(1);
            $table->json('assigned_guard_ids')->nullable();
            $table->string('shift_type')->default('morning');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('supervisor')->nullable();
            $table->string('status')->default('pending');
            $table->text('special_instructions')->nullable();
            $table->text('supervisor_report')->nullable();
            $table->timestamps();
        });

        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->string('owner_name')->nullable();
            $table->string('vehicle_type')->nullable();
            $table->string('plate_number')->unique();
            $table->string('brand_model')->nullable();
            $table->string('colour')->nullable();
            $table->string('chassis_number')->nullable();
            $table->string('tracking_device_id')->nullable();
            $table->string('sim_number')->nullable();
            $table->date('installation_date')->nullable();
            $table->string('subscription_status')->default('active');
            $table->string('last_known_location')->nullable();
            $table->string('tracking_status')->default('tracking');
            $table->date('subscription_expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('vehicle_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('status')->default('new');
            $table->text('message')->nullable();
            $table->timestamps();
        });

        Schema::create('quote_requests', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('company_name')->nullable();
            $table->string('phone');
            $table->string('email');
            $table->string('location');
            $table->string('service_needed');
            $table->string('property_type')->nullable();
            $table->unsignedInteger('number_of_guards')->nullable();
            $table->date('preferred_start_date')->nullable();
            $table->text('message')->nullable();
            $table->string('document_path')->nullable();
            $table->string('status')->default('new');
            $table->string('assigned_to')->nullable();
            $table->text('internal_note')->nullable();
            $table->timestamps();
        });

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('subject');
            $table->text('message');
            $table->string('status')->default('new');
            $table->timestamps();
        });

        Schema::create('incident_reports', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('type');
            $table->dateTime('incident_at')->nullable();
            $table->string('location');
            $table->foreignId('guard_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->text('description')->nullable();
            $table->text('action_taken')->nullable();
            $table->text('witnesses')->nullable();
            $table->boolean('police_contacted')->default(false);
            $table->json('evidence_paths')->nullable();
            $table->string('status')->default('new');
            $table->timestamps();
        });

        Schema::create('risk_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->string('client_name');
            $table->string('location');
            $table->string('property_type')->nullable();
            $table->text('current_security_setup')->nullable();
            $table->text('main_concern')->nullable();
            $table->date('preferred_assessment_date')->nullable();
            $table->text('site_overview')->nullable();
            $table->text('security_weaknesses')->nullable();
            $table->string('risk_level')->nullable();
            $table->text('recommended_solutions')->nullable();
            $table->string('status')->default('requested');
            $table->timestamps();
        });

        Schema::create('vip_protection_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('client_name');
            $table->string('vip_name');
            $table->date('movement_date')->nullable();
            $table->string('pickup_location');
            $table->string('destination');
            $table->unsignedInteger('personnel_required')->default(1);
            $table->boolean('vehicle_required')->default(false);
            $table->string('risk_level')->default('medium');
            $table->text('special_instruction')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        Schema::create('equipment_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::create('security_equipment', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name');
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->text('image')->nullable();
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2)->nullable();
            $table->unsignedInteger('stock_quantity')->default(0);
            $table->boolean('installation_available')->default(true);
            $table->string('warranty_period')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('installation_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->string('service_location');
            $table->json('equipment_installed')->nullable();
            $table->string('technician_assigned')->nullable();
            $table->date('installation_date')->nullable();
            $table->string('status')->default('scheduled');
            $table->text('installation_report')->nullable();
            $table->date('next_maintenance_date')->nullable();
            $table->timestamps();
        });

        Schema::create('blog_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::create('blog_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('excerpt')->nullable();
            $table->longText('body')->nullable();
            $table->string('author')->default('Operations Team');
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->string('status')->default('draft');
            $table->timestamps();
        });

        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('client_name');
            $table->string('client_company')->nullable();
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('message');
            $table->string('service_used')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('job_posts', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('type')->default('full-time');
            $table->string('location');
            $table->text('requirements')->nullable();
            $table->string('salary_range')->nullable();
            $table->date('deadline')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('job_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_post_id')->nullable()->constrained()->nullOnDelete();
            $table->string('applicant_name');
            $table->string('phone');
            $table->string('email');
            $table->string('position_applied_for');
            $table->string('cv_path')->nullable();
            $table->string('passport_photo_path')->nullable();
            $table->string('id_upload_path')->nullable();
            $table->text('guarantor_details')->nullable();
            $table->string('status')->default('new');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_applications');
        Schema::dropIfExists('job_posts');
        Schema::dropIfExists('testimonials');
        Schema::dropIfExists('blog_posts');
        Schema::dropIfExists('blog_categories');
        Schema::dropIfExists('installation_jobs');
        Schema::dropIfExists('security_equipment');
        Schema::dropIfExists('equipment_categories');
        Schema::dropIfExists('vip_protection_bookings');
        Schema::dropIfExists('risk_assessments');
        Schema::dropIfExists('incident_reports');
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('quote_requests');
        Schema::dropIfExists('vehicle_alerts');
        Schema::dropIfExists('vehicles');
        Schema::dropIfExists('guard_deployments');
        Schema::dropIfExists('guards');
        Schema::dropIfExists('client_locations');
        Schema::dropIfExists('clients');
        Schema::dropIfExists('services');
        Schema::dropIfExists('service_categories');
        Schema::dropIfExists('site_settings');
    }
};
