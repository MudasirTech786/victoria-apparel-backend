<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_cards', function (Blueprint $table): void {
            $table->string('machine_man')->nullable()->after('lamination');
            $table->boolean('foil')->default(false)->after('cord');
            $table->boolean('emboss')->default(false)->after('foil');
        });
    }

    public function down(): void
    {
        Schema::table('job_cards', function (Blueprint $table): void {
            $table->dropColumn(['machine_man', 'foil', 'emboss']);
        });
    }
};
