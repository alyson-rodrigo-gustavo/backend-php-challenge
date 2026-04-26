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
        Schema::create('episodes', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->unsignedBigInteger('id_integration')->unique();

            $table->uuid('show_id');

            $table->string('name');
            $table->integer('season')->nullable();
            $table->integer('number')->nullable();

            $table->string('type')->nullable();
            $table->date('airdate')->nullable();
            $table->time('airtime')->nullable();
            $table->dateTime('airstamp')->nullable();

            $table->integer('runtime')->nullable();
            $table->decimal('rating', 3, 1)->nullable();

            $table->text('summary')->nullable();

            $table->timestamps();

            $table->foreign('show_id')
                ->references('id')
                ->on('shows')
                ->cascadeOnDelete();

            $table->index('show_id');
            $table->index('season');
            $table->index('number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('episodes');
    }
};
