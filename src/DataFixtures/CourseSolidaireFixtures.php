<?php

namespace App\DataFixtures;

use App\Entity\CourseSolidaire;
use App\Entity\Edition;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;

class CourseSolidaireFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');

        for ($i = 0; $i < 500; $i++) {
            $editionIndex = $faker->numberBetween(0, 4);
            /** @var Edition $edition */
            $edition = $this->getReference(
                EditionFixtures::EDITION_REFERENCE_PREFIX . $editionIndex,
                Edition::class
            );

            $year = $edition->getAnnee();
            $date = $faker->dateTimeBetween("$year-01-01", "$year-12-31");

            $course = new CourseSolidaire();
            $course->setDate($date);
            $course->setDistance($faker->randomElement([5, 10, 15, 21, 42]));
            $course->setLieu($faker->city());
            $course->setObjectifTotal($faker->numberBetween(1000, 50000));
            $course->setEdition($edition);

            $manager->persist($course);
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [
            EditionFixtures::class,
        ];
    }
}
