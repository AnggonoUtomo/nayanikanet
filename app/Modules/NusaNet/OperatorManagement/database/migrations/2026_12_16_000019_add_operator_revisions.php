<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['operators', 'operator_memberships'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->unsignedBigInteger('revision')->default(0));
        }
    }

    public function down(): void
    {
        foreach (['operator_memberships', 'operators'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('revision'));
        }
    }
};
