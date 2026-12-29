<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The quarterly limit of sales without a registered business (MA-360): the limits by the day they start to apply,
 * what Kasia sold outside the shop, and which warnings already went out.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_limits', function (Blueprint $table) {
            $table->id();
            $table->date('valid_from')->unique();
            // Grosze per quarter: 225% of the minimum wage.
            $table->unsignedInteger('amount');
            $table->timestamps();
        });

        Schema::create('outside_sales', function (Blueprint $table) {
            $table->id();
            $table->date('sold_on')->index();
            $table->unsignedInteger('amount');
            // What was sold, never to whom.
            $table->string('description', 120);
            $table->timestamps();
        });

        Schema::create('sales_limit_notices', function (Blueprint $table) {
            $table->id();
            // Support\Quarter::key(), e.g. 2026-4
            $table->string('quarter', 6);
            // Percent of the limit: 80 or 100.
            $table->unsignedTinyInteger('threshold');
            $table->timestamp('created_at')->nullable();
            $table->unique(['quarter', 'threshold']);
        });

        DB::table('sales_limits')->insert([
            ['valid_from' => '2026-01-01', 'amount' => 1081350, 'created_at' => now(), 'updated_at' => now()],
            ['valid_from' => '2027-01-01', 'amount' => 1113750, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_limit_notices');
        Schema::dropIfExists('outside_sales');
        Schema::dropIfExists('sales_limits');
    }
};
