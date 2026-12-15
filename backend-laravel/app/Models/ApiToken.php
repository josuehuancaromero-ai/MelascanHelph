<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ApiToken extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'token_hash',
        'last_used_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Emite un nuevo Bearer token opaco y guarda su hash SHA-256 en base de datos.
     */
    public static function issueFor(User $user, string $deviceName = 'ios-app', int $ttlDays = 30): string
    {
        $plainText = 'mls_' . Str::random(56);

        self::query()->create([
            'user_id' => $user->id,
            'name' => $deviceName,
            'token_hash' => hash('sha256', $plainText),
            'last_used_at' => now(),
            'expires_at' => now()->addDays($ttlDays),
        ]);

        return $plainText;
    }

    public static function findValid(string $plainTextToken): ?self
    {
        if (trim($plainTextToken) === '') {
            return null;
        }

        $record = self::query()
            ->with('user')
            ->where('token_hash', hash('sha256', $plainTextToken))
            ->first();

        if (! $record) {
            return null;
        }

        if ($record->expires_at && $record->expires_at->isPast()) {
            $record->delete();
            return null;
        }

        return $record;
    }
}
