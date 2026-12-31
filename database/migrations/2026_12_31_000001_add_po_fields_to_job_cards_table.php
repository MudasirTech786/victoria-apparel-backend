<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_cards', function (Blueprint $table): void {
            $table->string('po_number')->nullable()->after('invoice_quantity');
            $table->unsignedInteger('po_quantity')->nullable()->after('po_number');
        });
    }

    public function down(): void
    {
        Schema::table('job_cards', function (Blueprint $table): void {
            $table->dropColumn(['po_number', 'po_quantity']);
        });
    }
};
