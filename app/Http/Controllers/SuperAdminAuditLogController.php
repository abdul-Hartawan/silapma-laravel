<?php

namespace App\Http\Controllers;

use App\Models\SuperAdmin;
use App\Services\SuperAdminSystemService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SuperAdminAuditLogController extends Controller
{
    public function __construct(
        private readonly SuperAdminSystemService $systemService
    ) {}

    public function index(Request $request): View
    {
        /** @var SuperAdmin $superAdmin */
        $superAdmin = Auth::guard('super_admin')->user();

        $payload = $this->systemService->buildAuditPayload([
            'preset' => $request->query('preset', 'all'),
            'start_date' => $request->query('start_date'),
            'end_date' => $request->query('end_date'),
            'actor_type' => $request->query('actor_type'),
            'module' => $request->query('module'),
        ]);

        return view('super-admin.audit.index', [
            'superAdmin' => $superAdmin,
            'initialPayload' => $payload,
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $payload = $this->systemService->buildAuditPayload([
            'preset' => $request->query('preset', 'all'),
            'start_date' => $request->query('start_date'),
            'end_date' => $request->query('end_date'),
            'actor_type' => $request->query('actor_type'),
            'module' => $request->query('module'),
        ]);

        return response()->json($payload);
    }
}
