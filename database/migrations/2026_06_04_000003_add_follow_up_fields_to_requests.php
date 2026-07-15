<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quote_requests', function (Blueprint $table) {
            $table->foreignId('converted_client_id')->nullable()->after('internal_note')->constrained('clients')->nullOnDelete();
        });

        Schema::table('contact_messages', function (Blueprint $table) {
            $table->string('assigned_to')->nullable()->after('status');
            $table->text('internal_note')->nullable()->after('assigned_to');
            $table->timestamp('replied_at')->nullable()->after('internal_note');
        });
    }

    public function down(): void
    {
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->dropColumn(['assigned_to', 'internal_note', 'replied_at']);
        });

        Schema::table('quote_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('converted_client_id');
        });
    }
};
