<?php

namespace App\Models;

use App\Enums\AdminSegment;
use Database\Factories\AdminRoleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'slug',
    'description',
    'segments',
])]
class AdminRole extends Model
{
    /** @use HasFactory<AdminRoleFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'segments' => 'array',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'staff_role_id');
    }

    public function segmentLevel(string $segment): string
    {
        $level = $this->segments[$segment] ?? 'none';

        return in_array($level, AdminSegment::levelValues(), true) ? $level : 'none';
    }

    public function allows(string $segment, string $requiredLevel = 'view'): bool
    {
        return AdminSegment::levelRank($this->segmentLevel($segment)) >= AdminSegment::levelRank($requiredLevel);
    }
}
