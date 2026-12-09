<?php

namespace App\DataFixtures;

use App\Entity\Classe;
use App\Entity\Eleve;
use DateTimeImmutable;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;

class EleveFixtures extends Fixture implements DependentFixtureInterface
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher
    ) {
    }

    public function load(ObjectManager $manager): void
    {

        $genre = ["Garçon", "Fille", "Autre", "Non renseigné"];

        $start = new DateTimeImmutable('2005-01-01');
        $end = new DateTimeImmutable('2008-12-31');

        $days = $start->diff($end)->days;

        for ($i = 0; $i < 15; $i++) {

            $randomDate = $start->modify('+' . random_int(0, $days) . ' days');

            $eleve = new Eleve();
            $eleve->setDateNaissance($randomDate);
            $eleve->setGenre($genre[array_rand($genre)]);
            $eleve->setNom("nom".$i);
            $eleve->setPrenom("prenom".$i);
            $eleve->setEmail("email@email.fr".$i);
            $eleve->setRoles(["ROLE_ELEVE"]);
            $eleve->setPassword(
                $this->passwordHasher->hashPassword($eleve, 'password')
            );
            $classe = $this->getReference("classe".$i % 5, Classe::class);          // $i % 5 permet d'executer l'action tous les 5 tours
            $eleve->setClasse($classe);

            $manager->persist($eleve);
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
