<?php

namespace App\Models;

use Database\Factories\WorkspaceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Workspace extends Model
{
    /** @use HasFactory<WorkspaceFactory> */
    use HasFactory;

    protected $fillable = ['name', 'secret_key', 'key_rotated_at'];

    protected function casts(): array
    {
        return [
            'key_rotated_at' => 'datetime',
        ];
    }

    public function rotateSecretKey(): void
    {
        $this->update([
            'secret_key' => bin2hex(random_bytes(32)),
            'key_rotated_at' => new \DateTimeImmutable(),
        ]);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function affiliates(): HasMany
    {
        return $this->hasMany(Affiliate::class);
    }

    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class);
    }

    public function promoCodes(): HasMany
    {
        return $this->hasMany(PromoCode::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function commissionEntries(): HasMany
    {
        return $this->hasMany(CommissionEntry::class);
    }
}
