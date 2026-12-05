<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->enum('type', ['lost', 'found'])->index();
            $table->string('title');
            $table->text('description');
            $table->date('date_occurred');
            $table->string('location')->index();
            $table->string('image_path')->nullable();
            $table->enum('status', [
                'pending_approval',
                'published',
                'claim_pending',
                'recovered',
                'closed',
                'rejected',
            ])->default('published')->index();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
