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
        Schema::create('website_visits', function (Blueprint $table) {
            $table->id();
            $table->char('visitor_hash', 64)->index();
            $table->string('page_path', 255)->nullable();
            $table->date('visit_date')->index();
            $table->timestamps();

            $table->index(
                ['visit_date', 'visitor_hash'],
                'website_visits_date_visitor_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_visits');
    }
};
