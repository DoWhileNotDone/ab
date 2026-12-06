<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class UserController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(User::query()->orderBy('id')->get());
    }

    public function store(UserRequest $request): JsonResponse
    {
        $user = User::query()->create($request->validated());

        return response()->json($user, Response::HTTP_CREATED);
    }

    public function show(User $user): JsonResponse
    {
        return response()->json($user);
    }

    public function update(UserRequest $request, User $user): JsonResponse
    {
        $user->update($request->validated());
        $user->refresh();

        return response()->json($user);
    }

    public function destroy(User $user): Response|JsonResponse
    {
        if ($user->bookings()->exists()) {
            return response()->json(
                ['message' => 'A user with booking history cannot be deleted.'],
                Response::HTTP_CONFLICT,
            );
        }

        $user->delete();

        return response()->noContent();
    }
}
