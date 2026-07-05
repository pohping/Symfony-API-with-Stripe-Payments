<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;

final class NotificationService
{
  public function __construct(
    private readonly HubInterface $mercureHub,
  ) {}

  /**
   * Send notification to a specific user
   */
  public function sendToUser(string $userId, string $topic, mixed $data): void
  {
    $update = new Update(
      topics: [
        "user/{$userId}",
        $topic,
      ],
      data: json_encode($data),
      private: true // optional
    );

    $this->mercureHub->publish($update);
  }

  /**
   * Send notification to all connected clients
   */
  public function broadcast(string $topic, mixed $data): void
  {
    $update = new Update(
      topics: [$topic],
      data: json_encode($data)
    );

    $this->mercureHub->publish($update);
  }

  /**
   * Send notification to multiple users
   */
  public function sendToUsers(array $userIds, string $topic, mixed $data): void
  {
    foreach ($userIds as $userId) {
      $this->sendToUser($userId, $topic, $data);
    }
  }
}
