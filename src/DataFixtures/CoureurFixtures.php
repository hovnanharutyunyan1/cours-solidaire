<?php

namespace App\DataFixtures;

use App\Entity\Classe;
use App\Entity\Coureur;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class CoureurFixtures extends Fixture implements DependentFixtureInterface
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        for ($i = 0; $i < 5; $i++) {
            $coureur = new Coureur();
            $coureur->setEmail('coureur'.$i.'@example.fr');
            $coureur->setNom('Coureur'.$i);
            $coureur->setPrenom('Prenom'.$i);
            $coureur->setRoles(['ROLE_ELEVE']);
            $coureur->setPassword(
                $this->passwordHasher->hashPassword($coureur, 'password')
            );
            $coureur->setDateNaissance(new \DateTimeImmutable('2008-01-01'));
            $coureur->setGenre('Autre');
            $coureur->setClasse(
                $this->getReference('classe'.($i % 5), Classe::class)
            );

            $manager->persist($coureur);
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [
            ClasseFixtures::class,
        ];
    }
}
