<?php

namespace Modules\Monkey\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Monkey\Enums\RuleActionType;

class MonitoringRule extends Model
{
    use HasFactory;

    protected $table = 'monkey_monitoring_rules';

    protected $fillable = [
        'name', 'action_type', 'threshold_balance', 'inactivity_days',
        'action_amount', 'action_percentage', 'warning_days', 'frequency',
        'is_enabled', 'excluded_users',
    ];

    protected $casts = [
        'action_type' => RuleActionType::class,
        'threshold_balance' => 'decimal:2',
        'action_amount' => 'decimal:2',
        'action_percentage' => 'decimal:2',
        'is_enabled' => 'boolean',
        'excluded_users' => 'array',
    ];

    public function executions(): HasMany
    {
        return $this->hasMany(RuleExecution::class, 'rule_id');
    }
}
