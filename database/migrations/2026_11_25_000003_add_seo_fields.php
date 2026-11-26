<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['products', 'categories', 'pages'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('meta_title', 70)->nullable();
                $table->string('meta_description', 170)->nullable();
            });
        }

        Schema::table('product_images', function (Blueprint $table) {
            $table->string('alt', 150)->nullable()->after('path');
        });

        Schema::create('slug_redirects', function (Blueprint $table) {
            $table->id();
            $table->string('model_type', 40);
            $table->unsignedBigInteger('model_id');
            $table->string('old_slug');
            $table->timestamps();
            $table->unique(['model_type', 'old_slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slug_redirects');

        Schema::table('product_images', function (Blueprint $table) {
            $table->dropColumn('alt');
        });

        foreach (['products', 'categories', 'pages'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropColumn(['meta_title', 'meta_description']);
            });
        }
    }
};
