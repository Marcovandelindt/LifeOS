<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('external_identifiers', function (Blueprint $table): void {
            $table->id();
            $table->string('source', 64);
            $table->string('external_id');
            $table->string('identifiable_type');
            $table->string('identifiable_id');
            $table->timestampTz('created_at');

            $table->unique(['source', 'external_id']);
            $table->index(['identifiable_type', 'identifiable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('external_identifiers');
    }
};
