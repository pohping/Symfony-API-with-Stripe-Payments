<?php

namespace App\DataFixtures;

use App\Entity\OrderStatus;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;

class OrderFixtures extends Fixture implements FixtureGroupInterface
{
    const STATUS = ['paid', 'failed', 'shipped', 'delivered', 'returned', 'complete'];

    public function load(ObjectManager $manager)
    {
        foreach (self::STATUS as $status) {
            $orderStatus = new OrderStatus();
            $orderStatus->setStatus($status);

            $manager->persist($orderStatus);
        }

        $manager->flush();
    }
    
    public static function getGroups(): array
    {
        return ['StatusFixtures'];
    }
}