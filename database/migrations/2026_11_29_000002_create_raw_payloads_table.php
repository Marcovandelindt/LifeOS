<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('raw_payloads', function (Blueprint $table): void {
            $table->id();
            $table->foreignUlid('import_batch_id')->constrained('import_batches')->cascadeOnDelete();
            $table->string('source', 64);
            $table->string('source_key')->nullable();
            $table->jsonb('payload');
            $table->timestampTz('fetched_at');

            $table->index(['source', 'source_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('raw_payloads');
    }
};
