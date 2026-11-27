<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class StaticUserController extends Controller
{
    /**
     * Return static user details without requiring an auth token.
     */
    public function getDetails(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'mobile_number' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => $validator->errors()->first('mobile_number'),
                'errors' => $validator->errors(),
            ], 422);
        }

        return response()->json([
            'name' => 'Parin Gajera',
            'number' => '8511355303',
        ], 200);
    }
}
