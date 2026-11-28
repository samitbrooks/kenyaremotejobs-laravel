<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pro_conversion_events', function (Blueprint $table): void {
            $table->id();
            $table->uuid('visitor');
            $table->string('variant', 12)->nullable();
            $table->string('event', 24);
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pro_conversion_events');
    }
};
