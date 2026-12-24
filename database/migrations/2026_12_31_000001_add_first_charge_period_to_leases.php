<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leases', function (Blueprint $table) {
            // First month (YYYY-MM) the app charges rent for. Null: from the start of the lease.
            // Set when a lease that began earlier is added and its older months were already paid.
            $table->string('first_charge_period', 7)->nullable()->after('due_calendar');
        });
    }

    public function down(): void
    {
        Schema::table('leases', fn (Blueprint $table) => $table->dropColumn('first_charge_period'));
    }
};
