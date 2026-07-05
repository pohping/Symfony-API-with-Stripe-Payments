<?php

namespace App\DataFixtures;

use App\Entity\Orders;
use App\Entity\OrderStatus;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;

class OrderStatusFixtures extends Fixture implements FixtureGroupInterface
{
    // PAID      = 'c15b7355-3126-4183-b394-3fde775fb72f';
    // const FAILED    = '4dd0a970-7e4d-4a19-aaa1-1969e72ad5a8';
    // const SHIPPED   = 'ce33a170-dd05-40c5-a95b-1f236813ed9d';
    // const DELIVERED = '02dcbe06-940c-49a2-b1f3-203d421124fd';
    // const RETURNED  = '2c4b2876-f519-4f32-9035-365b56ac6614';
    // const COMPLETED = 'eb9ed998-ad57-4d67-b297-a8d64f8b14c8';
    // const STATUS = ['checkout', 'paid', 'failed', 'shipped', 'delivered', 'returned', 'complete'];
    const STATUSES = [
        'checkout' => OrderStatus::CHECKOUT,
        'paid' => OrderStatus::PAID,
        'shipped' => OrderStatus::SHIPPED,
        'delivery' => OrderStatus::DELIVERED,
        'returned' => OrderStatus::RETURNED,
        'completed' => OrderStatus::COMPLETED
    ];

    public function load(ObjectManager $manager)
    {

        // $status = new OrderStatus();
        foreach (self::STATUSES as $description => $id) {
            $orderStatus = new OrderStatus();
            $orderStatus
                ->setId($id)
                ->setDescription($description);

            $manager->persist($orderStatus);
        }

        $manager->flush();
    }
    
    public static function getGroups(): array
    {
        return ['OrderStatusFixtures'];
    }
}