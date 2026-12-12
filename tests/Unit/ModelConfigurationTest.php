<?php

namespace Tests\Unit;

use App\Enums\TableName;
use App\Models\Author;
use App\Models\Book;
use App\Models\Publisher;
use App\Models\RevokedToken;
use App\Models\User;
use PHPUnit\Framework\TestCase;

class ModelConfigurationTest extends TestCase
{
    public function test_all_models_use_explicit_ta_prefixed_table_names(): void
    {
        $this->assertSame(TableName::USERS->value, (new User)->getTable());
        $this->assertSame(TableName::REVOKED_TOKENS->value, (new RevokedToken)->getTable());
        $this->assertSame(TableName::AUTHORS->value, (new Author)->getTable());
        $this->assertSame(TableName::PUBLISHERS->value, (new Publisher)->getTable());
        $this->assertSame(TableName::BOOKS->value, (new Book)->getTable());

        foreach (TableName::cases() as $table) {
            $this->assertStringStartsWith('ta_', $table->value);
        }
    }

    public function test_user_model_auth_password_and_jwt_claims_configuration(): void
    {
        $user = new User;
        $user->name = 'Catalog Admin';
        $user->email = 'admin@catalog.test';
        $user->password_hash = '$2y$12$examplehashedpasswordvalue';

        $this->assertSame('password_hash', $user->getAuthPasswordName());
        $this->assertSame('$2y$12$examplehashedpasswordvalue', $user->getAuthPassword());
        $this->assertContains('password_hash', $user->getHidden());
        $this->assertSame([
            'name' => 'Catalog Admin',
            'email' => 'admin@catalog.test',
        ], $user->getJWTCustomClaims());
    }

    public function test_revoked_token_model_disables_updated_at_timestamp(): void
    {
        $this->assertNull(RevokedToken::UPDATED_AT);
        $this->assertSame('created_at', RevokedToken::CREATED_AT);
    }
}
