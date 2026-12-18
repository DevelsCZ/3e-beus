<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The machines of the workshop.
 *
 * `type` is translated, so Core's `Translatable` owns it and nothing casts it. A model name
 * ("Hermle C50") is the same in every language. `parameters` is the list of a machine's
 * figures as an editor wrote them, label and value, in the order they are shown. `group`
 * says which list the machine stands in on the site. The photo is a media record in Core's
 * main-image collection, not a column.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('machines', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('name', 160);
            $table->text('type')->nullable();
            $table->string('group', 32)->default('cnc');
            $table->json('parameters')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by_id')->nullable();
            $table->unsignedBigInteger('updated_by_id')->nullable();
            $table->unsignedBigInteger('deleted_by_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'group', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('machines');
    }
};
