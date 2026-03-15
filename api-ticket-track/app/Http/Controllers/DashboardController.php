<?php

namespace App\Http\Controllers;

use App\Http\Resources\DashboardResource;
use App\Services\DashboardStatisticsService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private DashboardStatisticsService $dashboardStatisticsService) {}

    public function getStatistics(Request $request)
    {
        return response()->json([
            'message' => 'Statistik dashboard berhasil dimuat',
            'data' => new DashboardResource(
                $this->dashboardStatisticsService->getStatisticsForUser($request->user()),
            ),
        ]);
    }

    public function getRecentTickets(Request $request)
    {
        return response()->json([
            'message' => 'Aktivitas tiket terbaru berhasil dimuat',
            'data' => $this->dashboardStatisticsService->getRecentTicketsForUser($request->user()),
        ]);
    }
}
