<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up() : void
    {
        Schema::create('profiles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('username')->unique();
            $table->string('name')->nullable();
            $table->text('bio')->nullable();
            $table->integer('likes')->default(0);
            $table->integer('followers')->default(0);
            $table->integer('posts')->default(0);
            $table->boolean('verified')->default(false);
            $table->boolean('is_public')->default(true);
            $table->boolean('is_private')->default(false);
            $table->string('page_title')->nullable();
            $table->string('meta_description')->nullable();
            $table->timestamp('scraped_at')->nullable();
            $table->string('method')->nullable();
            $table->timestamps();

            $table->index(['username', 'scraped_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down() : void
    {
        Schema::dropIfExists('profiles');
    }
};
