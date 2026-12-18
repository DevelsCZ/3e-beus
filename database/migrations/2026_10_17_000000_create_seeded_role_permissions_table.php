<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What `AccessSeeder` has handed a role so far, by name.
 *
 * Every deploy seeds again. Without this the seed could not tell a permission declared since
 * (which it hands out) from one an administrator took away under Roles (which stays away).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seeded_role_permissions', function (Blueprint $table): void {
            $table->id();
            $table->string('role');
            $table->string('permission');
            $table->timestamp('seeded_at')->nullable();

            $table->unique(['role', 'permission']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seeded_role_permissions');
    }
};
