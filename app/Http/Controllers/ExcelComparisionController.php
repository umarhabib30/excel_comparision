<?php

namespace App\Http\Controllers;

use App\Jobs\ExportExcelJob;
use App\Jobs\ImportVendorA;
use App\Jobs\ImportVendorB;
use App\Models\VendorA;
use App\Models\VendorB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ResultExportFromTxt;
use App\Models\JobStatus;
use Illuminate\Support\Facades\File;

class ExcelComparisionController extends Controller
{
    public function importTxt(Request $request)
    {
        $request->validate([
            'file1' => 'required|file|mimes:txt',
            'file2' => 'required|file|mimes:txt',
        ]);

        VendorA::truncate();
        VendorB::truncate();

        // Clear previous files
        File::cleanDirectory(storage_path('app/uploads/vendor_a'));
        File::cleanDirectory(storage_path('app/uploads/vendor_b'));

        // Get original file names
        $originalName1 = $request->file('file1')->getClientOriginalName();
        $originalName2 = $request->file('file2')->getClientOriginalName();

        // Store using original names (inside a subfolder to avoid name conflicts)
        $path1 = $request->file('file1')->storeAs('uploads/vendor_a', $originalName1);
        $path2 = $request->file('file2')->storeAs('uploads/vendor_b', $originalName2);

        try{
            // Dispatch the jobs using the full storage path
            ImportVendorA::dispatch(storage_path('app/' . $path1), $originalName1);
            ImportVendorB::dispatch(storage_path('app/' . $path2), $originalName2);
        }catch (\Exception $e) {
            return redirect()->back()->with('error', 'Error processing files: ' . $e->getMessage());
        }

        return redirect()->back()->with('success', 'TXT files uploaded successfully amd comparision completed.');
    }

    public function runExportJob()
    {
        ExportExcelJob::dispatch();
        return redirect()->back()->with('success', 'Comparision is done please wait.');
    }



    // public function importTxt(Request $request)
    // {
    //     $request->validate([
    //         'file1' => 'required|file|mimes:txt',
    //         'file2' => 'required|file|mimes:txt',
    //     ]);

    //     // Store the files
    //     $originalName1 = $request->file('file1')->getClientOriginalName();
    //     $originalName2 = $request->file('file2')->getClientOriginalName();

    //     $path1 = $request->file('file1')->storeAs('uploads/vendor_a', $originalName1);
    //     $path2 = $request->file('file2')->storeAs('uploads/vendor_b', $originalName2);

    //     $fileAPath = storage_path('app/' . $path1);
    //     $fileBPath = storage_path('app/' . $path2);
    //     $resultFilePath = storage_path('app/results/result_comparison.txt');

    //     // Parse to map
    //     $vendorAMap = $this->parseFileToMap($fileAPath);
    //     $vendorBMap = $this->parseFileToMap($fileBPath);

    //     $allKeys = array_unique(array_merge(array_keys($vendorAMap), array_keys($vendorBMap)));

    //     // Ensure results folder exists
    //     if (!file_exists(dirname($resultFilePath))) {
    //         mkdir(dirname($resultFilePath), 0777, true);
    //     }

    //     $handle = fopen($resultFilePath, 'w');
    //     fputcsv($handle, ['NPA', 'NXX', 'Rate_Inter', 'Inter_Source', 'Rate_Intra', 'Intra_Source', 'Is_Same'], "\t");

    //     foreach ($allKeys as $combinedId) {
    //         if (!isset($vendorAMap[$combinedId]) || !isset($vendorBMap[$combinedId])) continue;

    //         [$npa, $nxx, $rateInterA, $rateIntraA, $sourceA] = $vendorAMap[$combinedId];
    //         [,, $rateInterB, $rateIntraB, $sourceB] = $vendorBMap[$combinedId];

    //         $isSameInter = round($rateInterA, 4) === round($rateInterB, 4);
    //         $isSameIntra = round($rateIntraA, 4) === round($rateIntraB, 4);

    //         $rateInter = $isSameInter ? $rateInterA : min($rateInterA, $rateInterB);
    //         $interSource = $isSameInter ? null : ($rateInterA < $rateInterB ? $sourceA : $sourceB);

    //         $rateIntra = $isSameIntra ? $rateIntraA : min($rateIntraA, $rateIntraB);
    //         $intraSource = $isSameIntra ? null : ($rateIntraA < $rateIntraB ? $sourceA : $sourceB);

    //         fputcsv($handle, [
    //             $npa,
    //             $nxx,
    //             $rateInter,
    //             $interSource,
    //             $rateIntra,
    //             $intraSource,
    //             ($isSameInter && $isSameIntra) ? 'Yes' : 'No'
    //         ], "\t");
    //     }

    //     fclose($handle);

    //     $dateTime = now()->format('Y-m-d_H-i-s');
    //     $excelFileName = "comparison_result_{$dateTime}.xlsx";
    //     $excelFilePath = "public/comparisons/{$excelFileName}";

    //     // Store the Excel file
    //     Excel::store(new ResultExportFromTxt($resultFilePath), $excelFilePath);

    //     // Store the file path somewhere – example: JobStatus table (or return it)
    //     JobStatus::updateOrCreate(
    //         ['id' => 1], // or whatever identifier you use
    //         ['comparison_done' => true, 'file_path' => $excelFilePath]
    //     );

    //     return redirect()->back()->with('success', 'TXT files compared and result generated.');
    // }

    // protected function parseFileToMap(string $filePath): array
    // {
    //     $map = [];
    //     $handle = fopen($filePath, 'r');

    //     while (($line = fgets($handle)) !== false) {
    //         $columns = preg_split('/\s+/', trim($line));
    //         if (count($columns) < 4) continue;

    //         $npa = $columns[0];
    //         $nxx = $columns[1];
    //         $rateInter = (float) $columns[2];
    //         $rateIntra = (float) $columns[3];
    //         $source = basename($filePath);

    //         $combinedId = strtolower($npa . $nxx);
    //         $map[$combinedId] = [$npa, $nxx, $rateInter, $rateIntra, $source];
    //     }

    //     fclose($handle);
    //     return $map;
    // }
}
