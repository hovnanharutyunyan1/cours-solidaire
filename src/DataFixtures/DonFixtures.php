<?php

namespace App\DataFixtures;

use App\Entity\Don;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class DonFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        for ($i = 0; $i < 10; $i++) {
            $don = new Don();

            // Montant aléatoire entre 5 € et 500 €
            $don->setMontant(mt_rand(5, 500));

            // Date aléatoire sur les 12 derniers mois
            $date = new \DateTime();
            $date->modify('-' . mt_rand(0, 365) . ' days');

            $don->setDate($date);

            $manager->persist($don);
        }

        $manager->flush();
    }
}
