<?php

namespace Modules\Fiskal\Actions;

use Modules\Fiskal\Support\Estimation\EstimationCountry;
use Modules\Fiskal\Support\Estimation\EstimationResult;

/**
 * Render the estimation plan matrix as CSV: months as rows, every country plus
 * Unallocated as columns, each row summing to that month's undefined days.
 */
class ExportEstimationCsv
{
    /**
     * @param  array<int, EstimationCountry>  $countries
     */
    public function handle(EstimationResult $result, array $countries): string
    {
        $handle = fopen('php://temp', 'r+');

        $header = ['Month', 'Undefined days'];
        foreach ($countries as $country) {
            $header[] = $country->name;
        }
        $header[] = 'Unallocated';

        fputcsv($handle, $header);

        foreach ($result->months as $month) {
            $row = [$month, $result->undefinedByMonth[$month] ?? 0];

            foreach ($countries as $country) {
                $row[] = $result->rows[$country->id][$month]->allocated ?? 0;
            }

            $row[] = $result->unallocatedByMonth[$month] ?? 0;

            fputcsv($handle, $row);
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }
}
