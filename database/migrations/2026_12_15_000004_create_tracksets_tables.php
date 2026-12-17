<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tracksets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies');
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('company_id');
        });

        // Steps of a track set
        Schema::create('trackset_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trackset_id')->constrained('tracksets')->cascadeOnDelete();
            $table->unsignedSmallInteger('sequence');      // step order: 1, 2, 3 ...
            $table->string('action');                      // step name, e.g. "PDI"
            $table->jsonb('allowed_roles')->nullable();    // role ids allowed to move into this step
            $table->timestamp('created_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();

            $table->index(['trackset_id', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trackset_details');
        Schema::dropIfExists('tracksets');
    }
};
