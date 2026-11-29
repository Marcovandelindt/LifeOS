<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entity_links', function (Blueprint $table): void {
            $table->id();
            $table->string('source_type');
            $table->string('source_id');
            $table->string('target_type');
            $table->string('target_id');
            $table->string('relation', 64)->default('related');
            $table->timestampTz('created_at');

            $table->unique(['source_type', 'source_id', 'target_type', 'target_id', 'relation']);
            $table->index(['source_type', 'source_id']);
            $table->index(['target_type', 'target_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entity_links');
    }
};
