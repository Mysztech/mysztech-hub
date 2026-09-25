<?php

use App\Http\Controllers\api\v1\DeletedModelController;
use App\Http\Controllers\api\v1\DeletedPivotController;
use Illuminate\Http\Request;

dataset('deleted sync controllers', [
    'deleted-models' => DeletedModelController::class,
    'deleted-pivots' => DeletedPivotController::class,
]);

function callDeletedList(string $controller, array $query = [], array $headers = []): array
{
    $request = Request::create('/list', 'GET', $query);

    foreach ($headers as $name => $value) {
        $request->headers->set($name, $value);
    }

    app()->instance('request', $request);

    $response = app($controller)->list();

    return [$response->getStatusCode(), $response->getData(true)];
}

it('returns an empty paginated result for an initial-sync last-sync-at header', function (string $controller) {
    [$status, $body] = callDeletedList($controller, ['take' => 25], ['last-sync-at' => '2000-01-01 00:00:00']);

    expect($status)->toBe(200)
        ->and($body['is_success'])->toBeTrue()
        ->and($body['data'])->toBe([])
        ->and($body['paginator'])->toBe([
            'total' => 0,
            'count' => 0,
            'lastPage' => 1,
            'perPage' => 25,
        ]);
})->with('deleted sync controllers');
