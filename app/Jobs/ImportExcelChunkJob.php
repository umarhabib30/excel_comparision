<?php

namespace App\Jobs;

use Elastic\Elasticsearch\ClientBuilder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Row;

class ImportExcelChunkJob implements ShouldQueue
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
        $es = ClientBuilder::create()
            ->setHosts(['localhost:9200'])
            ->setBasicAuthentication('elastic', 'cm=5KyGX1E6hUn0*nvYH')
            ->build();

        if (!$es->indices()->exists(['index' => 'rate_compare'])) {
            $es->indices()->create([
                'index' => 'rate_compare',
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
                ],
            ]);
        }

        Excel::import(new class($es, $this->source) implements OnEachRow, WithChunkReading
        {
            protected $es;
            protected $source;
            protected $batchSize = 5000;
            protected $bulkParams = ['body' => []];
            protected $headers;
            protected $npaIndex;
            protected $nxxIndex;
            protected $rateInterIndex;
            protected $rateIntraIndex;

            public function __construct($es, $source)
            {
                $this->es = $es;
                $this->source = $source;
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
                        '_index' => 'rate_compare',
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
                        throw new \Exception('Bulk indexing failed');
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
        }, $this->filePath);

        $es->indices()->refresh(['index' => 'rate_compare']);
    }
}
