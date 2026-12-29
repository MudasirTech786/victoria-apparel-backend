<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_cards', function (Blueprint $table): void {
            $table->id();
            // Filled from the primary key inside the create transaction, so concurrent requests
            // cannot allocate the same public number.
            $table->string('job_card_number')->nullable()->unique();
            $table->string('job_card_person')->nullable();
            $table->string('company_name')->nullable()->index();
            $table->index('job_card_person');
            $table->date('card_date')->index();
            $table->string('paper')->index();
            $table->string('gsm', 32)->nullable();
            $table->string('card_size', 100);
            $table->unsignedInteger('tag_quantity')->default(0);
            $table->unsignedInteger('sheet_quantity')->default(1);
            $table->string('cutting_size', 100)->nullable();
            $table->string('lamination', 32)->nullable();
            $table->string('press', 32)->nullable();
            $table->string('color')->nullable();
            $table->boolean('varnish')->default(false);
            $table->boolean('screen_printing')->default(false);
            $table->boolean('uv')->default(false);
            $table->boolean('pasting')->default(false);
            $table->boolean('die')->default(false);
            $table->boolean('die_cutting')->default(false);
            $table->boolean('eyelet')->default(false);
            $table->boolean('cord')->default(false);
            $table->string('status', 32)->default('Pending')->index();
            $table->string('dc_number')->nullable();
            $table->unsignedInteger('dc_quantity')->default(0);
            $table->string('invoice_number')->nullable();
            $table->unsignedInteger('invoice_quantity')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['card_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_cards');
    }
};
