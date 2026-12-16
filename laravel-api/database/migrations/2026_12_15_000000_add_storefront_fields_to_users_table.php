<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'first_name')) {
                $table->string('first_name')->default('');
            }
            if (! Schema::hasColumn('users', 'last_name')) {
                $table->string('last_name')->default('');
            }
            if (! Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 32)->default('');
            }
            if (! Schema::hasColumn('users', 'address')) {
                $table->text('address')->nullable();
            }
            if (! Schema::hasColumn('users', 'city')) {
                $table->string('city')->default('');
            }
            if (! Schema::hasColumn('users', 'postal_code')) {
                $table->string('postal_code')->default('');
            }
            if (! Schema::hasColumn('users', 'role')) {
                $table->string('role', 24)->default('customer')->index();
            }
            if (! Schema::hasColumn('users', 'active')) {
                $table->boolean('active')->default(true);
            }
            if (! Schema::hasColumn('users', 'must_reset_password')) {
                $table->boolean('must_reset_password')->default(false);
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'role')) {
                $table->dropIndex(['role']);
            }

            $columns = [
                'first_name',
                'last_name',
                'phone',
                'address',
                'city',
                'postal_code',
                'role',
                'active',
                'must_reset_password',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
