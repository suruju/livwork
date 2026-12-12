<?php

namespace App\Models;

use App\Enums\PageStatus;
use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'title',
    'slug',
    'content',
    'meta_description',
    'status',
])]
class Page extends Model
{
    /** @use HasFactory<PageFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PageStatus::class,
        ];
    }

    #[Scope]
    protected function published(Builder $query): Builder
    {
        return $query->where('status', PageStatus::Published);
    }

    public function isPublished(): bool
    {
        return $this->status === PageStatus::Published;
    }

    public function publicUrl(): string
    {
        return route('pages.show', $this->slug);
    }
}
