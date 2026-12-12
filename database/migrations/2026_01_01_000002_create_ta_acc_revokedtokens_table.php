<?php

use App\Enums\TableName;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(TableName::REVOKED_TOKENS->value, function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->constrained(TableName::USERS->value)
                ->cascadeOnDelete();
            $table->string('token_jti', 255)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(TableName::REVOKED_TOKENS->value);
    }
};
