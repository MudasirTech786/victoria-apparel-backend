<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_cards', function (Blueprint $table): void {
            $table->unsignedInteger('label_quantity')->default(0)->after('tag_quantity');
            $table->unsignedInteger('cutting_size_quantity')->default(0)->after('cutting_size');
            $table->boolean('paper_cutting')->default(false)->after('die_cutting');
        });
    }

    public function down(): void
    {
        Schema::table('job_cards', function (Blueprint $table): void {
            $table->dropColumn(['label_quantity', 'cutting_size_quantity', 'paper_cutting']);
        });
    }
};
