<?php

namespace App\Services;

use Elastic\Elasticsearch\ClientBuilder;

class ElasticsearchService
{
    protected $client;

    public function __construct()
    {
       $client = ClientBuilder::create()
        ->setHosts(['localhost:9200'])
        ->setBasicAuthentication('elastic', 'cm=5KyGX1E6hUn0*nvYH')
        ->build();

    }

    public function getClient()
    {
        return $this->client;
    }
}
