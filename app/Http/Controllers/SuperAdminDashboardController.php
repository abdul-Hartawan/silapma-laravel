<?php

namespace App\Http\Controllers;

use App\Models\SuperAdmin;
use App\Services\SuperAdminOverviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SuperAdminDashboardController extends Controller
{
    public function __construct(
        private readonly SuperAdminOverviewService $overviewService
    ) {}

    public function index(Request $request): View
    {
        /** @var SuperAdmin $superAdmin */
        $superAdmin = Auth::guard('super_admin')->user();
        $preset = (string) $request->query('preset', 'all');
        $overview = $this->overviewService->buildOverview($preset);

        return view('super-admin.dashboard', [
            'superAdmin' => $superAdmin,
            'overview' => $overview,
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $preset = (string) $request->query('preset', 'all');

        return response()->json(
            $this->overviewService->buildOverview($preset)
        );
    }
}
