<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\CompanyResource;
use App\Http\Resources\UserResource;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Spatie\Permission\PermissionRegistrar;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->only('email', 'password');

        if (! $token = Auth::guard('api')->attempt($credentials)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        /** @var User $user */
        $user = Auth::guard('api')->user();

        $companies = $user->companies()->get();

        if ($companies->isEmpty()) {
            Auth::guard('api')->logout();

            return response()->json(['message' => 'User does not belong to any company'], 403);
        }

        $companyId = $request->integer('company_id') ?: $companies->first()->id;

        if (! $user->belongsToCompany($companyId)) {
            Auth::guard('api')->logout();

            return response()->json(['message' => 'User does not belong to selected company'], 403);
        }

        return $this->issueTokenResponse($user, (int) $companyId);
    }

    public function me(): JsonResponse
    {
        /** @var User $user */
        $user = Auth::guard('api')->user();

        $companyId = (int) JWTAuth::parseToken()->getPayload()->get('company_id');
        $company = Company::findOrFail($companyId);

        app(PermissionRegistrar::class)->setPermissionsTeamId($companyId);

        return response()->json([
            'user' => new UserResource($user),
            'current_company' => new CompanyResource($company),
            'companies' => CompanyResource::collection($user->companies),
            'roles' => $user->getRoleNames(),
            'permissions' => $user->getAllPermissions()->pluck('name'),
        ]);
    }

    public function refresh(): JsonResponse
    {
        $token = Auth::guard('api')->refresh();

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => Auth::guard('api')->factory()->getTTL() * 60,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        if ($token = $request->bearerToken()) {
            try {
                JWTAuth::setToken($token)->invalidate();
            } catch (\Exception) {
                // token was already invalid or malformed — treat as successful logout
            }
        }

        return response()->json(['message' => 'Successfully logged out']);
    }

    public function switchCompany(int $companyId): JsonResponse
    {
        /** @var User $user */
        $user = Auth::guard('api')->user();

        if (! $user->belongsToCompany($companyId)) {
            return response()->json(['message' => 'User does not belong to this company'], 403);
        }

        return $this->issueTokenResponse($user, $companyId);
    }

    private function issueTokenResponse(User $user, int $companyId): JsonResponse
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId($companyId);

        $roles = $user->getRoleNames()->toArray();
        $permissions = $user->getAllPermissions()->pluck('name')->toArray();

        $token = JWTAuth::claims([
            'company_id' => $companyId,
            'roles' => $roles,
            'permissions' => $permissions,
        ])->fromUser($user);

        $company = Company::findOrFail($companyId);

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => Auth::guard('api')->factory()->getTTL() * 60,
            'user' => new UserResource($user),
            'current_company' => new CompanyResource($company),
            'companies' => CompanyResource::collection($user->companies),
            'roles' => $roles,
            'permissions' => $permissions,
        ]);
    }
}
