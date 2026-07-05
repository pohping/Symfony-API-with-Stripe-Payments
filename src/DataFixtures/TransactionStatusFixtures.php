<?php

namespace App\DataFixtures;

use App\Entity\TransactionStatus;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;

class TransactionStatusFixtures extends Fixture implements FixtureGroupInterface
{
    const STATUS = ['cancelled', 'failed', 'pending', 'declined', 'rejected', 'success'];

    public function load(ObjectManager $manager)
    {
        foreach (self::STATUS as $status) {
            $transactionStatus = new TransactionStatus();
            $transactionStatus->setStatus($status);

            $manager->persist($transactionStatus);
        }    

        $manager->flush();
    }

    public static function getGroups(): array
    {
        return ['StatusFixtures'];
    }
}