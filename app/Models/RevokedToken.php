<?php

namespace App\Models;

use App\Enums\TableName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RevokedToken extends Model
{
    public const UPDATED_AT = null;

    protected $table = TableName::REVOKED_TOKENS->value;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'token_jti',
        'expires_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
