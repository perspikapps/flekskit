<?php

namespace Modules\KlickSplit\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\KlickSplit\Enums\Direction;
use Modules\KlickSplit\Enums\RunStatus;
use Modules\KlickSplit\Enums\Trigger;

/**
 * One split or merge-back execution for a mapping, with its redacted log.
 *
 * @property int $id
 * @property int $mapping_id
 * @property Direction $direction
 * @property Trigger $trigger
 * @property RunStatus $status
 * @property string|null $source_ref
 * @property string|null $source_sha
 * @property string|null $result_sha
 * @property string|null $pull_request_url
 * @property string|null $log
 * @property-read Mapping $mapping
 */
class SyncRun extends Model
{
    protected $table = 'klicksplit_sync_runs';

    protected $fillable = [
        'mapping_id',
        'direction',
        'trigger',
        'status',
        'source_ref',
        'source_sha',
        'result_sha',
        'pull_request_url',
        'log',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'direction' => Direction::class,
            'trigger' => Trigger::class,
            'status' => RunStatus::class,
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function mapping(): BelongsTo
    {
        return $this->belongsTo(Mapping::class);
    }
}
