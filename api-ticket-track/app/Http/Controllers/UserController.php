<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function agents(Request $request): JsonResponse
    {
        if ($request->user()?->role !== 'admin') {
            abort(403);
        }

        $agents = User::query()
            ->where('role', 'admin')
            ->orderBy('name')
            ->get();

        return response()->json([
            'message' => 'Agents fetched successfully',
            'data' => UserResource::collection($agents),
        ]);
    }
}
