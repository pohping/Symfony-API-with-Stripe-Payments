<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\DashboardStats;
use App\Repository\OrderItemsRepository;
use App\Repository\OrdersRepository;
use App\Repository\VisitorRepository;

class DashboardService
{

  public function __construct(
    private OrdersRepository $orderRepo,
    private VisitorRepository $visitorRepo,
    private OrderItemsRepository $orderItemsRepo
  ) {}

  public function getDashboardStats(): DashboardStats
  {
    $totalOrders = $this->orderRepo->countTotalOrders();
    $totalVisitors = $this->visitorRepo->countTotalVisitors();
    $totalSales = $this->orderRepo->sumTotalSales();
    $salesPerMonth = $this->orderRepo->getSalesLast12Months();
    $topProducts = $this->orderItemsRepo->getTopSellingProducts();

    return new DashboardStats(
      $totalOrders,
      $totalVisitors,
      $totalSales,
      $salesPerMonth,
      $topProducts
    );
  }
}
