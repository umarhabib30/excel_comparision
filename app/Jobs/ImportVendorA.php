<?php

namespace App\Jobs;

use App\Models\JobStatus;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use App\Jobs\ExportExcelJob;

class ImportVendorA implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $filePath;
    protected $source;

    public function __construct($filePath, $source)
    {
        $this->filePath = $filePath;
        $this->source = $source;
    }

    public function handle()
    {
        if (!file_exists($this->filePath)) {
            throw new \Exception("File not found: {$this->filePath}");
        }

        $handle = fopen($this->filePath, 'r');
        if (!$handle) {
            throw new \Exception("Unable to open the file: {$this->filePath}");
        }

        // Read and validate headers
        $headers = fgetcsv($handle, 0, "\t");
        if (!$headers) {
            fclose($handle);
            throw new \Exception("The file appears to be empty or invalid.");
        }

        $columnMap = array_flip($headers);
        foreach (['NPA', 'NXX', 'RATE_INTER', 'RATE_INTRA'] as $requiredColumn) {
            if (!isset($columnMap[$requiredColumn])) {
                fclose($handle);
                throw new \Exception("Required column '{$requiredColumn}' not found in the file.");
            }
        }

        $batch = [];
        $batchSize = 1000;

        while (($row = fgetcsv($handle, 0, "\t")) !== false) {
            $npa = trim((string)($row[$columnMap['NPA']] ?? ''));
            $nxx = trim((string)($row[$columnMap['NXX']] ?? ''));
            $rateInter = $row[$columnMap['RATE_INTER']] ?? null;
            $rateIntra = $row[$columnMap['RATE_INTRA']] ?? null;

            if ($npa === '' || $nxx === '' || !is_numeric($rateInter) || !is_numeric($rateIntra)) {
                continue;
            }

            $batch[] = [
                'combined_id' => strtolower($npa . $nxx),
                'npa' => $npa,
                'nxx' => $nxx,
                'rate_inter' => (float)$rateInter,
                'rate_intra' => (float)$rateIntra,
                'source' => $this->source,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if (count($batch) >= $batchSize) {
                $this->bulkUpsert($batch);
                $batch = [];
            }
        }

        if (!empty($batch)) {
            $this->bulkUpsert($batch);
        }

        fclose($handle);

        DB::table('job_statuses')->updateOrInsert(
            ['id' => 1],
            ['vendor_a_records' => true, 'updated_at' => now()]
        );

        ExportExcelJob::dispatch(); // Trigger follow-up job
    }

    protected function bulkUpsert(array $batch)
    {
        DB::table('vendor_a_s')->upsert(
            $batch,
            ['combined_id', 'source'], // Unique keys
            ['npa', 'nxx', 'rate_inter', 'rate_intra', 'updated_at'] // Fields to update
        );
    }
}
