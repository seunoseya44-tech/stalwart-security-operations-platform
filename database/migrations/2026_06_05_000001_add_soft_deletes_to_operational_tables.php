<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tables = [
        'site_settings',
        'service_categories',
        'services',
        'clients',
        'client_locations',
        'guards',
        'guard_deployments',
        'vehicles',
        'vehicle_alerts',
        'quote_requests',
        'contact_messages',
        'incident_reports',
        'blog_categories',
        'blog_posts',
        'testimonials',
        'job_posts',
        'job_applications',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->softDeletes();
            });
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->tables) as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropSoftDeletes();
            });
        }
    }
};
