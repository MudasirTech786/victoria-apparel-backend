<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_cards', function (Blueprint $table): void {
            $table->string('paper_label')->nullable()->after('cutting_size_quantity');
            $table->string('satin_label')->nullable()->after('paper_label');
            $table->string('pu_patch')->nullable()->after('satin_label');
            $table->string('tissue_paper')->nullable()->after('pu_patch');
            $table->string('in_lay_card')->nullable()->after('tissue_paper');
            $table->string('hang_tag')->nullable()->after('in_lay_card');
            $table->string('thermel_sticker')->nullable()->after('hang_tag');
            $table->boolean('ultrasonic_cutting')->default(false)->after('paper_cutting');
            $table->boolean('leather_stamping')->default(false)->after('ultrasonic_cutting');
        });
    }

    public function down(): void
    {
        Schema::table('job_cards', function (Blueprint $table): void {
            $table->dropColumn([
                'paper_label', 'satin_label', 'pu_patch', 'tissue_paper', 'in_lay_card', 'hang_tag', 'thermel_sticker',
                'ultrasonic_cutting', 'leather_stamping',
            ]);
        });
    }
};
