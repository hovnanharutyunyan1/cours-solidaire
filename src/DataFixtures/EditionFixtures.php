<?php

namespace App\DataFixtures;

use App\Entity\Edition;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class EditionFixtures extends Fixture
{
    public const EDITION_REFERENCE_PREFIX = 'edition_';

    public function load(ObjectManager $manager): void
    {
        $years = [2020,2021,2022,2023,2024,2025,2026];

        foreach ($years as $index => $year) {
            $edition = new Edition();
            $edition->setAnnee($year);

            $manager->persist($edition);

            $this->addReference(self::EDITION_REFERENCE_PREFIX . $index, $edition);
        }

        $manager->flush();
    }
}
