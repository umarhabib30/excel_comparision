<?php

namespace App\Http\Controllers;

use Elastic\Elasticsearch\ClientBuilder;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Row;
use Illuminate\Support\Facades\Log;

class CompareExcelController extends Controller
{
    protected $es;
    protected $indexName = 'rate_compare';

    public function __construct()
    {
        $this->es = ClientBuilder::create()
            ->setHosts(['localhost:9200'])
            ->setBasicAuthentication('elastic', 'cm=5KyGX1E6hUn0*nvYH')
            ->build();

        ini_set('memory_limit', '4G');   // Increase memory more if needed
        set_time_limit(0);
    }

    public function compareDownload(Request $request)
    {
        $file1 = $request->file('file1');
        $file2 = $request->file('file2');

        if (!$file1 || !$file2) {
            return response()->json(['error' => 'Both files are required'], 400);
        }

        // Clear & recreate index once before import
        $this->resetIndex();

        $this->importExcel($file1, 'file1');
        $this->importExcel($file2, 'file2');

        // Compare and stream Excel output directly
        return $this->streamComparisonExcel();
    }

    protected function resetIndex()
    {
        try {
            if ($this->es->indices()->exists(['index' => $this->indexName])) {
                $this->es->indices()->delete(['index' => $this->indexName]);
            }
        } catch (\Exception $e) {
            Log::warning('Index deletion failed or not exists: ' . $e->getMessage());
        }

        $this->es->indices()->create([
            'index' => $this->indexName,
            'body' => [
                'mappings' => [
                    'properties' => [
                        'npa' => ['type' => 'keyword'],
                        'nxx' => ['type' => 'keyword'],
                        'rate_inter' => ['type' => 'float'],
                        'rate_intra' => ['type' => 'float'],
                        'source' => ['type' => 'keyword'],
                    ],
                ],
                'settings' => [
                    'refresh_interval' => '-1' // disable refresh for faster bulk
                ]
            ],
        ]);
    }

    protected function importExcel($file, $source)
    {
        Excel::import(new class($this->es, $source, $this->indexName) implements OnEachRow, WithChunkReading
        {
            protected $es;
            protected $source;
            protected $indexName;
            protected $batchSize = 5000;
            protected $bulkParams = ['body' => []];
            protected $headers;
            protected $npaIndex;
            protected $nxxIndex;
            protected $rateInterIndex;
            protected $rateIntraIndex;

            public function __construct($es, $source, $indexName)
            {
                $this->es = $es;
                $this->source = $source;
                $this->indexName = $indexName;
            }

            public function onRow(Row $row)
            {
                $rowIndex = $row->getIndex();
                $row = $row->toArray();

                if ($rowIndex === 1) {
                    $this->headers = $row;
                    $this->npaIndex = array_search('NPA', $this->headers);
                    $this->nxxIndex = array_search('NXX', $this->headers);
                    $this->rateInterIndex = array_search('RATE_INTER', $this->headers);
                    $this->rateIntraIndex = array_search('RATE_INTRA', $this->headers);

                    if (
                        $this->npaIndex === false || $this->nxxIndex === false ||
                        $this->rateInterIndex === false || $this->rateIntraIndex === false
                    ) {
                        throw new \Exception('Required columns not found in Excel file');
                    }
                    return;
                }

                $npa = trim(strval($row[$this->npaIndex] ?? ''));
                $nxx = trim(strval($row[$this->nxxIndex] ?? ''));
                $rateInter = $row[$this->rateInterIndex] ?? null;
                $rateIntra = $row[$this->rateIntraIndex] ?? null;

                if ($npa === '' || $nxx === '' || !is_numeric($rateInter) || !is_numeric($rateIntra)) {
                    return;
                }

                $id = strtolower($npa . '_' . $nxx . '_' . $this->source);

                $this->bulkParams['body'][] = [
                    'index' => [
                        '_index' => $this->indexName,
                        '_id' => $id
                    ]
                ];

                $this->bulkParams['body'][] = [
                    'npa' => $npa,
                    'nxx' => $nxx,
                    'rate_inter' => (float)$rateInter,
                    'rate_intra' => (float)$rateIntra,
                    'source' => $this->source,
                ];

                if (count($this->bulkParams['body']) >= $this->batchSize * 2) {
                    $this->flushBulk();
                }
            }

            public function flushBulk()
            {
                if (!empty($this->bulkParams['body'])) {
                    $response = $this->es->bulk($this->bulkParams);
                    if (isset($response['errors']) && $response['errors']) {
                        // Log details but don't fail hard to avoid crashing on partial failures
                        Log::error('Bulk indexing had errors: ' . json_encode($response['items']));
                    }
                    $this->bulkParams = ['body' => []];
                }
            }

            public function chunkSize(): int
            {
                return 1000;
            }

            public function __destruct()
            {
                $this->flushBulk();
            }
        }, $file);

        // Refresh index after bulk import
        $this->es->indices()->refresh(['index' => $this->indexName]);
    }

    protected function streamComparisonExcel()
    {
        $scrollTimeout = '2m';
        $pageSize = 5000;

        $response = $this->es->search([
            'index' => $this->indexName,
            'scroll' => $scrollTimeout,
            'size' => $pageSize,
            'body' => [
                'query' => [
                    'match_all' => (object)[]
                ],
                '_source' => ['npa', 'nxx', 'rate_inter', 'rate_intra', 'source'],
            ],
        ]);

        $scrollId = $response['_scroll_id'];
        $hits = $response['hits']['hits'];

        // Instead of accumulating all docs in memory, process on the fly
        // Group by npa_nxx and build pairs as you go
        $grouped = [];

        $comparisonData = [];

        // Stream PhpSpreadsheet output
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $headers = [
            'NPA',
            'NXX',
            'RATE_INTER',
            'Best Rate Source (INTER)',
            'RATE_INTRA',
            'Best Rate Source (INTRA)',
            'Rates Match?'
        ];

        foreach (array_values($headers) as $index => $header) {
            $sheet->setCellValueByColumnAndRow($index + 1, 1, $header);
        }

        $rowNum = 2;

        // Helper to process grouped pairs
        $processPair = function ($key, $pair) use (&$sheet, &$rowNum) {
            $sources = array_keys($pair);
            if (count($sources) < 2) {
                return; // no pair to compare
            }

            $file1Source = $sources[0];
            $file2Source = $sources[1];

            $npa = $pair[$file1Source]['npa'];
            $nxx = $pair[$file1Source]['nxx'];

            $rateInter1 = (float)$pair[$file1Source]['rate_inter'];
            $rateInter2 = (float)$pair[$file2Source]['rate_inter'];
            $rateIntra1 = (float)$pair[$file1Source]['rate_intra'];
            $rateIntra2 = (float)$pair[$file2Source]['rate_intra'];

            $isSameInter = round($rateInter1, 4) === round($rateInter2, 4);
            $isSameIntra = round($rateIntra1, 4) === round($rateIntra2, 4);

            if ($isSameInter) {
                $bestRateInter = round($rateInter1, 4);
                $sourceInter = '';
            } else {
                $bestRateInter = min($rateInter1, $rateInter2);
                $sourceInter = $rateInter1 < $rateInter2 ? $file1Source : $file2Source;
            }

            if ($isSameIntra) {
                $bestRateIntra = round($rateIntra1, 4);
                $sourceIntra = '';
            } else {
                $bestRateIntra = min($rateIntra1, $rateIntra2);
                $sourceIntra = $rateIntra1 < $rateIntra2 ? $file1Source : $file2Source;
            }

            $isSame = ($isSameInter && $isSameIntra) ? 'Yes' : 'No';

            $sheet->setCellValueByColumnAndRow(1, $rowNum, $npa);
            $sheet->setCellValueByColumnAndRow(2, $rowNum, $nxx);
            $sheet->setCellValueByColumnAndRow(3, $rowNum, $bestRateInter);
            $sheet->setCellValueByColumnAndRow(4, $rowNum, $sourceInter);
            $sheet->setCellValueByColumnAndRow(5, $rowNum, $bestRateIntra);
            $sheet->setCellValueByColumnAndRow(6, $rowNum, $sourceIntra);
            $sheet->setCellValueByColumnAndRow(7, $rowNum, $isSame);

            $rowNum++;
        };

        while (count($hits) > 0) {
            foreach ($hits as $hit) {
                $doc = $hit['_source'];
                $key = strtolower(trim($doc['npa']) . '_' . trim($doc['nxx']));

                // If key already exists, process and clear to limit memory
                if (isset($grouped[$key])) {
                    $grouped[$key][$doc['source']] = $doc;
                    $processPair($key, $grouped[$key]);
                    unset($grouped[$key]); // release memory
                } else {
                    $grouped[$key] = [$doc['source'] => $doc];
                }
            }

            $response = $this->es->scroll([
                'scroll_id' => $scrollId,
                'scroll' => $scrollTimeout
            ]);

            $scrollId = $response['_scroll_id'];
            $hits = $response['hits']['hits'];
        }

        // Process any remaining grouped entries
        foreach ($grouped as $key => $pair) {
            $processPair($key, $pair);
        }

        $this->es->clearScroll(['scroll_id' => $scrollId]);

        // Auto-size columns
        foreach (range('A', $sheet->getHighestColumn()) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Prepare temp file and stream download
        $writer = new Xlsx($spreadsheet);
        $filename = 'rate_comparison_' . date('Y-m-d_His') . '.xlsx';
        $tempFile = tempnam(sys_get_temp_dir(), 'rate_comparison');
        $writer->save($tempFile);

        return response()->download($tempFile, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
