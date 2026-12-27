<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            // Chosen visit time slot, e.g. "10-12" (see Inquiry::VISIT_TIMES).
            // visit_date already exists and now stores a Y-m-d date.
            $table->string('visit_time', 20)->nullable()->after('visit_date');
        });
    }

    public function down(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->dropColumn('visit_time');
        });
    }
};
