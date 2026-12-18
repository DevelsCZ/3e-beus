<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Laravel's notifications table, which the admin panel reads.
 *
 * An application-level table like users, cache and jobs — it belongs to the project rather
 * than to any plugin, because what gets notified is the project's business. The panel's
 * `databaseNotifications()` reads it, and without the table the first page load fails on a
 * missing relation rather than on anything the operator did.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            // JSON, not text: Filament asks for `data->>'format'`, which PostgreSQL answers
            // only on a json column. SQLite and MySQL read it either way.
            $table->json('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
