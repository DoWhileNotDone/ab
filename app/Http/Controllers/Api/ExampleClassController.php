<?php

namespace App\Http\Controllers\Api;

use App\Events\ExampleClassCreated;
use App\Events\ExampleClassDeleted;
use App\Events\ExampleClassUpdated;
use App\Http\Controllers\Controller;
use App\Http\Requests\ExampleClassRequest;
use App\Models\ExampleClass;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class ExampleClassController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(ExampleClass::query()->orderBy('id')->get());
    }

    public function store(ExampleClassRequest $request): JsonResponse
    {
        $exampleClass = ExampleClass::query()->create($request->validated());
        ExampleClassCreated::dispatch($exampleClass->getAttributes());

        return response()->json(
            $exampleClass,
            Response::HTTP_CREATED,
        );
    }

    public function show(ExampleClass $exampleClass): JsonResponse
    {
        return response()->json($exampleClass);
    }

    public function update(ExampleClassRequest $request, ExampleClass $exampleClass): JsonResponse
    {
        $exampleClass->update($request->validated());
        $exampleClass->refresh();
        ExampleClassUpdated::dispatch($exampleClass->getAttributes());

        return response()->json($exampleClass);
    }

    public function destroy(ExampleClass $exampleClass): Response
    {
        $exampleClass->delete();
        ExampleClassDeleted::dispatch($exampleClass->getAttributes());

        return response()->noContent();
    }
}
