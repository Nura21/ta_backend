<?php

use App\Enums\TableName;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(TableName::PUBLISHERS->value, function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150)->index();
            $table->text('address')->nullable();
            $table->string('website', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(TableName::PUBLISHERS->value);
    }
};
