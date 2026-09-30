<?php

namespace Perspikapps\KlickPlanning\Enums;

/**
 * Capabilities a planner may (or may not) support.
 *
 * Consumers must check Planner::supports() before calling a write
 * method, because a planner is free to implement only a subset.
 */
enum PlanningCapability: string
{
    case WorkWindows = 'work_windows';
    case ScheduleWorkWindows = 'schedule_work_windows';
    case Missions = 'missions';
    case Maintenance = 'maintenance';
}
