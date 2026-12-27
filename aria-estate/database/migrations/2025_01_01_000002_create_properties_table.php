<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('transaction', 10)->default('sale'); // sale | rent
            $table->string('type', 20)->default('apartment');
            $table->string('city')->default('تبریز');
            $table->string('neighborhood');
            $table->string('address')->nullable();
            $table->unsignedBigInteger('price')->default(0);
            $table->unsignedBigInteger('mortgage')->default(0);
            $table->unsignedBigInteger('rent')->default(0);
            $table->unsignedInteger('area');
            $table->unsignedTinyInteger('rooms')->default(0);
            $table->unsignedTinyInteger('bathrooms')->default(1);
            $table->integer('floor')->nullable();
            $table->unsignedSmallInteger('year_built')->nullable();
            $table->boolean('parking')->default(false);
            $table->boolean('elevator')->default(false);
            $table->boolean('storage')->default(false);
            $table->boolean('balcony')->default(false);
            $table->string('image')->nullable();
            $table->json('gallery')->nullable();
            $table->boolean('featured')->default(false);
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index(['transaction', 'status']);
            $table->index('neighborhood');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
