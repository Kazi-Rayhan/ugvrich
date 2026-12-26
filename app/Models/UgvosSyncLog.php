<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One synchronization run with UGVOS. A run may take several jobs; its cursor says where to go on. */
class UgvosSyncLog extends Model
{
    public const SCHEDULED = 'scheduled';

    public const MANUAL = 'manual';

    public const RUNNING = 'running';

    public const SUCCESS = 'success';

    public const FAILED = 'failed';

    protected $guarded = ['id'];

    protected $casts = ['started_at' => 'datetime', 'completed_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function lastSuccess(): ?self
    {
        return static::where('status', self::SUCCESS)->latest('id')->first();
    }
}
