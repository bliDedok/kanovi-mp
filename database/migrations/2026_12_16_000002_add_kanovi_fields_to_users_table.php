<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('location_id')->nullable()->after('id')->constrained('locations')->nullOnDelete();
            $table->string('username', 50)->unique()->after('location_id');
            $table->enum('role', ['kasir', 'barista', 'pemilik'])->default('kasir')->after('password');
            $table->boolean('is_active')->default(true)->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['location_id']);
            $table->dropUnique(['username']);
            $table->dropColumn(['location_id', 'username', 'role', 'is_active']);
        });
    }
};
