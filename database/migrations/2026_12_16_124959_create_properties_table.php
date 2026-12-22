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
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('title', 160);
            $table->string('slug', 180)->unique();
            $table->text('description');
            $table->string('category', 32)->index();
            $table->string('purpose', 32)->index();
            $table->string('availability', 32);
            $table->decimal('sale_price', 12, 2)->nullable()->index();
            $table->decimal('rent_price', 12, 2)->nullable()->index();
            $table->string('address', 180);
            $table->string('neighborhood', 80)->index();
            $table->string('city', 80)->index();
            $table->string('state', 2);
            $table->json('details')->nullable();
            $table->boolean('is_published')->default(false)->index();
            $table->boolean('is_featured')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
