<?php

namespace App\DataFixtures;

use App\Entity\Brands;
use App\Entity\Categories;
use App\Entity\Products;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;

class ProductFixtures extends Fixture implements FixtureGroupInterface
{
    public function load(ObjectManager $manager)
    {
        $brand = $manager->find(Brands::class, 1);
        $category = $manager->find(Categories::class, 3);

        for ($i = 0; $i < 20; $i++) {
            $brand = new Brands();
            $brand
                ->setTitle('title ' . $i)
                ->setMetaTitle('meta title ' . $i)
                ->setSlug('slug ' . $i);

            $category = new Categories();
            $category
                ->setTitle('title ' . $i)
                ->setMetaTitle('meta title ' . $i)
                ->setSlug('slug ' . $i);

            $product = new Products();
            $product
                ->setTitle('title ' . $i)
                ->setMetaTitle('meta title ' . $i)
                ->setContent('content ' . $i)
                ->setPrice(mt_rand(500, 3000))
                ->setSku('sku ' . $i)
                ->setSlug('slug ' . $i)
                ->setQuantity(mt_rand(10, 50))
                ->setBrand($brand)
                ->setCategory($category);

            $manager->persist($brand);
            $manager->persist($category);
            $manager->persist($product);
        
        }

        $manager->flush();
    }

    public static function getGroups(): array
    {
        return ['group1'];
    }
}