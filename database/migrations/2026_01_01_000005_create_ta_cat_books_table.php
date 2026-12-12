<?php

use App\Enums\TableName;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(TableName::BOOKS->value, function (Blueprint $table): void {
            $table->id();
            $table->string('title', 200)->index();
            $table->string('isbn', 20)->unique()->nullable();
            $table->unsignedSmallInteger('published_year');
            $table->text('description')->nullable();
            $table->foreignId('author_id')
                ->index()
                ->constrained(TableName::AUTHORS->value)
                ->restrictOnDelete();
            $table->foreignId('publisher_id')
                ->index()
                ->constrained(TableName::PUBLISHERS->value)
                ->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(TableName::BOOKS->value);
    }
};
