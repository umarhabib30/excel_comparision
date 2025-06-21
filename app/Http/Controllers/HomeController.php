<?php

namespace App\Http\Controllers;

use App\Exports\ResultExport;
use App\Models\JobStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class HomeController extends Controller
{
    public function index()
    {
        $jobstatus = JobStatus::first();

        $data = [
            'title' => 'Home',
            'comparision_done' => $jobstatus ? $jobstatus->comparison_done : false,
            'import_done' => ($jobstatus->vendor_a_records && $jobstatus->vendor_b_records) ?? false,
            'file_path' => $jobstatus->file_path ?? null,
            'name' =>  rand(1000, 9999),
        ];

        return view('home', $data);
    }

    public function Exceldownload($name)
    {
        $jobstatus = JobStatus::find(1);

        if ($jobstatus->file_path) {
            $filePath = storage_path('app/public/' . $jobstatus->file_path);
            if (file_exists($filePath)) {

                // Reset the job status
                $jobstatus->update([
                    'vendor_a_records' => false,
                    'vendor_b_records' => false,
                    'file_path' => null,
                    'comparison_done' => false,
                ]);

                // Return the file as a download response
                return response()->download($filePath);
            } else {
                return redirect()->back()->with('error', 'File not found.');
            }
        } else if ($jobstatus->comparison_done == 1) {
            // Export result to Excel
            $date_time = now()->format('Y-m-d_H-i');
            $fileName = "comparison_result_{$date_time}.xlsx";

            Excel::store(new ResultExport, $fileName, 'public');

            // Update job status
            $jobstatus->update([
                'file_path' => $fileName,
            ]);
            return redirect()->back()->with('success', 'File is ready to download, Please download now');
        } else {
            return redirect()->back()->with('error', 'Comparison not done or file path is missing.');
        }
    }

    public function resetResults()
    {
        $jobstatus = JobStatus::first();

        $jobstatus->update([
            'vendor_a_records' => false,
            'vendor_b_records' => false,
            'file_path' => null,
            'comparison_done' => false,
        ]);
        return redirect('/')->with('success', 'Results have been reset successfully.');
    }
}
