<?php

namespace App\DataFixtures;

use App\Entity\CourseSolidaire;
use App\Entity\Coureur;
use App\Entity\Participation;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class ParticipationFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        $coureurs = $manager->getRepository(Coureur::class)->findAll();
        $courses = $manager->getRepository(CourseSolidaire::class)->findAll();

        if ([] === $coureurs || [] === $courses) {
            return;
        }

        $statuts = [
            Participation::STATUT_AUTORISATION_MANQUANTE,
            Participation::STATUT_VALIDE,
            Participation::STATUT_REFUSE,
        ];

        $nombreCourses = \count($courses);
        $nombreStatuts = \count($statuts);

        foreach ($coureurs as $index => $coureur) {
            $participation = new Participation();
            $participation->setCoureur($coureur);
            $participation->setCourseSolidaire($courses[$index % $nombreCourses]);
            $participation->setStatut($statuts[$index % $nombreStatuts]);
            $participation->setEmailParent('parent'.$index.'@example.fr');

            $manager->persist($participation);
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [
            CoureurFixtures::class,
            CourseSolidaireFixtures::class,
        ];
    }
}
