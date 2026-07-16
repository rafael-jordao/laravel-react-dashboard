<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CompanyResource;
use App\Http\Resources\UserResource;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;

class DashboardController extends Controller
{
    public function index(): JsonResponse
    {
        /** @var User $user */
        $user = Auth::guard('api')->user();
        $companyId = (int) JWTAuth::parseToken()->getPayload()->get('company_id');
        $company = Company::findOrFail($companyId);

        return response()->json([
            'user' => new UserResource($user),
            'company' => new CompanyResource($company),
            'stats' => [
                'members_count' => $company->users()->count(),
            ],
        ]);
    }
}
