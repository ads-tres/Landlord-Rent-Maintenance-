<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Only when an admin sets it. Otherwise the free weeks count from the first day in the app.
            $table->date('pilot_started_on')->nullable()->after('is_pilot');
        });

        // What landlords pay for the app itself, entered by hand by an admin.
        Schema::create('landlord_fees', function (Blueprint $table) {
            $table->id();
            // Kept without the landlord after an account is deleted, so income totals stay right.
            $table->foreignId('landlord_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('paid_on');
            $table->unsignedBigInteger('amount'); // santim
            $table->unsignedTinyInteger('months');
            $table->string('reference', 100)->nullable();
            $table->timestamps();
            $table->index('paid_on');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('landlord_fees');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('pilot_started_on'));
    }
};
