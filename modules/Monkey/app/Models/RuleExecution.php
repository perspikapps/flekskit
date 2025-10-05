<?php

namespace Modules\Monkey\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;

class RuleExecution extends Model
{
    use HasFactory;

    protected $table = 'monkey_rule_executions';

    protected $fillable = [
        'rule_id', 'user_id', 'amount', 'details', 'notification_sent',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'notification_sent' => 'boolean',
    ];

    public function rule(): BelongsTo
    {
        return $this->belongsTo(MonitoringRule::class, 'rule_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
