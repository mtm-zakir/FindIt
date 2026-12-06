<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table): void {
            $table->index(['status', 'type']);
            $table->index(['user_id', 'status']);
            $table->index('date_occurred');
            $table->index('created_at');
        });

        Schema::table('claims', function (Blueprint $table): void {
            $table->index(['user_id', 'status']);
            $table->index(['item_id', 'status']);
            $table->index('created_at');
        });

        if (Schema::hasTable('user_notifications')) {
            Schema::table('user_notifications', function (Blueprint $table): void {
                $table->index(['user_id', 'read_at']);
                $table->index(['user_id', 'created_at']);
            });
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->index('is_active');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('items', function (Blueprint $table): void {
            $table->dropIndex(['status', 'type']);
            $table->dropIndex(['user_id', 'status']);
            $table->dropIndex(['date_occurred']);
            $table->dropIndex(['created_at']);
        });

        Schema::table('claims', function (Blueprint $table): void {
            $table->dropIndex(['user_id', 'status']);
            $table->dropIndex(['item_id', 'status']);
            $table->dropIndex(['created_at']);
        });

        if (Schema::hasTable('user_notifications')) {
            Schema::table('user_notifications', function (Blueprint $table): void {
                $table->dropIndex(['user_id', 'read_at']);
                $table->dropIndex(['user_id', 'created_at']);
            });
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['is_active']);
            $table->dropIndex(['created_at']);
        });
    }
};
