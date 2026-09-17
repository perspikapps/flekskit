<?php

namespace Modules\Fiskal\Actions;

use Modules\Fiskal\Support\Breakdown;
use Modules\Fiskal\Support\CountryTally;

/**
 * Render a breakdown as CSV, for the accountant who will ask for it.
 */
class ExportBreakdownCsv
{
    public function handle(Breakdown $breakdown): string
    {
        $handle = fopen('php://temp', 'r+');

        fputcsv($handle, ['Period', $breakdown->start.' to '.$breakdown->end]);
        fputcsv($handle, []);
        fputcsv($handle, ['Country', 'Actual', 'Planned', 'Total']);

        foreach ($breakdown->tallies as $tally) {
            fputcsv($handle, [$tally->name, $tally->actual, $tally->planned, $tally->total()]);
        }

        fputcsv($handle, []);
        fputcsv($handle, ['Transport days', $breakdown->transportDays]);
        fputcsv($handle, ['Undefined days', $breakdown->undefinedDays]);
        fputcsv($handle, ['Days in period', $breakdown->totalDays]);

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }
}
