<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Support\Vocabulary;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    use HasTranslations;

    /** Fields with a `_bn` twin; see the HasTranslations trait. */
    protected array $translatable = [
        'name',
        'description',
        'body',
        'highlights',
    ];

    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
        'course_type' => 'boolean',
        'highlights' => 'array',
        'highlights_bn' => 'array',
        'proposal_conditions' => 'array',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    /** The service this one sits under, as a training sits under Skill Training. */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** The services listed under this one, such as the trainings of Skill Training. */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    /** Services that stand on their own in their area, not under another service. */
    public function scopeMain(Builder $q): Builder
    {
        return $q->whereNull('parent_id');
    }

    /** The public page of this service: under its parent when it has one. */
    public function url(): string
    {
        return $this->parent_id && $this->parent
            ? route('services.child', [$this->category, $this->parent, $this->slug])
            : route('services.detail', [$this->category, $this]);
    }

    public function providerSignature(): BelongsTo
    {
        return $this->belongsTo(Signature::class, 'provider_signature_id');
    }

    public function getDepartmentNameAttribute(): ?string
    {
        return Vocabulary::label('departments', $this->department);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /** A service is addressed under the main service it belongs to. */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** True once there is more to read than the card already shows. */
    public function hasDetail(): bool
    {
        return filled($this->body) || filled($this->highlights);
    }
}
