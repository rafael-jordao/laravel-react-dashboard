<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

class SetCompanyContext
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $companyId = JWTAuth::parseToken()->getPayload()->get('company_id');

        if ($companyId !== null) {
            app(PermissionRegistrar::class)->setPermissionsTeamId((int) $companyId);
        }

        return $next($request);
    }
}
