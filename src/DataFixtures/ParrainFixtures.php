<?php

namespace App\DataFixtures;

use App\Entity\Parrain;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class ParrainFixtures extends Fixture
{
    public const PARRAIN_REFERENCE = 'parrain_';

    public function load(ObjectManager $manager): void
    {
        $noms = [
            'Martin',
            'Bernard',
            'Dubois',
            'Thomas',
            'Robert',
            'Richard',
            'Petit',
            'Durand',
            'Leroy',
            'Moreau',
        ];

        foreach ($noms as $i => $nom) {
            $parrain = new Parrain();
            $parrain->setNom($nom);
            $manager->persist($parrain);

            // Permet de réutiliser ce parrain dans d'autres fixtures
            $this->addReference(self::PARRAIN_REFERENCE . $i, $parrain);
        }

        $manager->flush();
    }
}
