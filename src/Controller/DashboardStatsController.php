<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\DashboardService;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
class DashboardStatsController extends BaseController
{

  #[Route('/dashboard-stats', name: 'app_dashboard_stats')]
  public function show(DashboardService $dashboardService): Response
  {
    $statsDto = $dashboardService->getDashboardStats();

    return $this->jsonapi($statsDto, 200, ['groups' => ['admin:read']]);
  }
}
