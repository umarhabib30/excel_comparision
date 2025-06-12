<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ImportTxtFile extends Controller
{
    public function import(Request $request)
    {
        $file = $request->file('txt_file');
        $handle = fopen($file, 'r');

        $header = fgetcsv($handle, 1000, "\t"); // Read header row

        // Map column names to indices
        $columns = array_flip($header);

        while (($line = fgetcsv($handle, 1000, "\t")) !== false) {
            // Skip if line is malformed
            if (count($line) < count($columns)) {
                continue;
            }

            $npa = $line[$columns['NPA']] ?? null;
            $nxx = $line[$columns['NXX']] ?? null;
            $rate_inter = $line[$columns['RATE_INTER']] ?? null;
            $rate_intra = $line[$columns['RATE_INTRA']] ?? null;

            DB::table('vendor_a_s')->insert([
                'combined_id' => $npa . $nxx,
                'npa' => $npa,
                'nxx' => $nxx,
                'rate_inter' => $rate_inter,
                'rate_intra' => $rate_intra,
                'source' => $file->getClientOriginalName(),
            ]);
        }

        fclose($handle);

        return redirect()->back()->with('success', 'TXT file imported successfully.');
    }


    function convertExcelToTxt(string $excelPath, string $txtOutputPath): bool
    {
        try {
            // Load Excel file
            $spreadsheet = IOFactory::load($excelPath);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, true);

            // Open TXT file for writing
            $txtHandle = fopen($txtOutputPath, 'w');
            if (!$txtHandle) {
                throw new \Exception("Unable to open file for writing: {$txtOutputPath}");
            }

            foreach ($rows as $row) {
                // Convert associative row to array of values
                $values = array_values($row);

                // Write line with tab separation
                fwrite($txtHandle, implode("\t", $values) . PHP_EOL);
            }

            fclose($txtHandle);
            return true;
        } catch (\Exception $e) {
            Log::error('Excel to TXT conversion failed: ' . $e->getMessage());
            return false;
        }
    }
}
