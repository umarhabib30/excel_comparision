<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ExcelToTxtJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $excelPath;
    protected $txtPath;
    /**
     * Create a new job instance.
     */
    public function __construct(string $excelPath, string $txtOutputPath)
    {
        $this->excelPath = $excelPath;
        $this->txtPath = $txtOutputPath;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
         try {
            $spreadsheet = IOFactory::load($this->excelPath);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, true);

            $txtHandle = fopen($this->txtPath, 'w');
            if (!$txtHandle) {
                throw new \Exception("Unable to open file for writing: {$this->txtPath}");
            }

            foreach ($rows as $row) {
                $values = array_values($row);
                fwrite($txtHandle, implode("\t", $values) . PHP_EOL);
            }

            fclose($txtHandle);

        } catch (\Exception $e) {
            Log::error('Excel to TXT conversion failed: ' . $e->getMessage());

        }
    }
}
