<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table
                ->foreignId('assigned_to')
                ->nullable()
                ->after('user_id')
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('escalated_at')->nullable()->after('completed_at');

            $table->index('assigned_to');
            $table->index('escalated_at');
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex(['assigned_to']);
            $table->dropIndex(['escalated_at']);
            $table->dropConstrainedForeignId('assigned_to');
            $table->dropColumn('escalated_at');
        });
    }
};
