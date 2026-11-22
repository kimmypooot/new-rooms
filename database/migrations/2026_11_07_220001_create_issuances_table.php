<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Legacy `rood_orders`: the issuances and their PDFs. `category` is the
     * legacy `reference_type` (see App\Enums\IssuanceCategory). Deleted rows
     * are kept (soft delete) until `rooms:purge-deleted` removes them.
     */
    public function up(): void
    {
        Schema::create('issuances', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('category');
            $table->string('title', 1024);
            $table->date('issued_on');
            $table->string('file_path', 1024);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['category', 'issued_on']);
            $table->index('deleted_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('issuances');
    }
};
