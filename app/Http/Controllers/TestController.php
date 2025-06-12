<?php

namespace App\Http\Controllers;

use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\ClientBuilder;
use Illuminate\Http\Request;

class TestController extends Controller
{
    public function store(Request $request){
        try{
            $client = ClientBuilder::create()
                ->setHosts(['localhost:9200'])
                ->setBasicAuthentication('elastic', 'cm=5KyGX1E6hUn0*nvYH')
                ->build();

            // Generate a unique ID or use one from request
            $documentId = uniqid();

            $result = $client->index([
                'index' => 'test_index',
                'id' => $documentId,
                'body' => [
                    'title' => 'Test Document',
                    'content' => 'This is a test document for Elasticsearch.'
                ]
            ]);

            return response()->json([
                'message' => 'Document indexed successfully',
                'id' => $documentId
            ]);
        }catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function show($id)
    {
        $client = ClientBuilder::create()
            ->setHosts(['localhost:9200'])
            ->setBasicAuthentication('elastic', 'cm=5KyGX1E6hUn0*nvYH')
            ->build();

        try {
            $response = $client->get([
                'index' => 'test_index',
                'id' => $id
            ]);

            // Extract the actual document data
            $document = $response['_source'] ?? [];

            return response()->json($document);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 404);
        }
    }
}
