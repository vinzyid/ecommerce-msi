<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('return_status', 20)->nullable()->after('status');
            $table->string('return_reason', 40)->nullable()->after('return_status');
            $table->text('return_description')->nullable()->after('return_reason');
            $table->timestamp('return_requested_at')->nullable()->after('completed_at');
            $table->timestamp('return_resolved_at')->nullable()->after('return_requested_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['return_status', 'return_reason', 'return_description', 'return_requested_at', 'return_resolved_at']);
        });
    }
};
