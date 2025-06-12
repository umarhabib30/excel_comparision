<?php

namespace App\Jobs;

use App\Exports\ResultExport;
use App\Models\JobStatus;
use App\Models\VendorA;
use App\Models\VendorB;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;

class ExportExcelJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected int $batchSize = 1000;


    public function handle(): void
    {
        try {
            $jobStatus = JobStatus::first();

            if ($jobStatus->vendor_a_records === 0 || $jobStatus->vendor_b_records === 0) {
                return;
            }

            if ($jobStatus->comparison_done) {
                // Export result to Excel
                $date_time = now()->format('Y-m-d_H-i');
                $fileName = "comparison_result_{$date_time}.xlsx";

                Excel::store(new ResultExport, $fileName, 'public');

                // Update job status
                $jobStatus->update([
                    'file_path' => $fileName,
                ]);
            } else {
                // Clear previous results
                DB::table('results')->truncate();

                // Load VendorB as an in-memory map
                $vendorBMap = VendorB::cursor()
                    ->mapWithKeys(fn($record) => [$record->combined_id => $record])
                    ->all();

                // Process VendorA records in chunks
                $buffer = [];

                VendorA::chunk($this->batchSize, function ($records) use ($vendorBMap, &$buffer) {
                    foreach ($records as $recordA) {
                        $combinedId = $recordA->combined_id;

                        if (!isset($vendorBMap[$combinedId])) {
                            continue;
                        }

                        $recordB = $vendorBMap[$combinedId];

                        $rateInterA = (float) $recordA->rate_inter;
                        $rateInterB = (float) $recordB->rate_inter;
                        $rateIntraA = (float) $recordA->rate_intra;
                        $rateIntraB = (float) $recordB->rate_intra;

                        $isSameInter = round($rateInterA, 4) === round($rateInterB, 4);
                        $isSameIntra = round($rateIntraA, 4) === round($rateIntraB, 4);

                        $rateInter = $isSameInter ? $rateInterA : min($rateInterA, $rateInterB);
                        $interSource = $isSameInter
                            ? null
                            : ($rateInterA < $rateInterB ? $recordA->source : $recordB->source);

                        $rateIntra = $isSameIntra ? $rateIntraA : min($rateIntraA, $rateIntraB);
                        $intraSource = $isSameIntra
                            ? null
                            : ($rateIntraA < $rateIntraB ? $recordA->source : $recordB->source);

                        $buffer[] = [
                            'npa' => $recordA->npa,
                            'nxx' => $recordA->nxx,
                            'rate_inter' => $rateInter,
                            'inter_source' => $interSource,
                            'rate_intra' => $rateIntra,
                            'intra_source' => $intraSource,
                            'is_same' => ($isSameInter && $isSameIntra) ? 'Yes' : 'No',
                        ];

                        // Flush buffer to DB
                        if (count($buffer) >= $this->batchSize) {
                            DB::table('results')->insert($buffer);
                            $buffer = [];
                        }
                    }

                    // Final flush after chunk
                    if (!empty($buffer)) {
                        DB::table('results')->insert($buffer);
                        $buffer = [];
                    }
                });

                $jobStatus->update([
                    'comparison_done' => true,
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('ExportExcelJob failed: ' . $e->getMessage(), [
                'exception' => $e,
            ]);
        }
    }
}
