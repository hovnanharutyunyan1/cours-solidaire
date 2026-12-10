<?php

namespace App\Repository;

use App\Entity\CourseSolidaire;
use App\Entity\Participation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Participation>
 */
class ParticipationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Participation::class);
    }

    /**
     * Retourne le prochain numéro de dossard libre pour une course.
     *
     * Le numéro maximal est relu à chaque appel. La contrainte d'unicité
     * (id_course_solidaire, numero_dossard) reste le garde-fou en base.
     */
    public function prochainNumeroDossard(CourseSolidaire $course): int
    {
        $numeroMax = $this->createQueryBuilder('p')
            ->select('MAX(p.numeroDossard)')
            ->andWhere('p.courseSolidaire = :course')
            ->setParameter('course', $course)
            ->getQuery()
            ->getSingleScalarResult();

        return (int) $numeroMax + 1;
    }

    /**
     * @return list<Participation>
     */
    public function findValideesSansDossard(CourseSolidaire $course): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.courseSolidaire = :course')
            ->andWhere('p.statut = :statut')
            ->andWhere('p.numeroDossard IS NULL')
            ->setParameter('course', $course)
            ->setParameter('statut', Participation::STATUT_VALIDE)
            ->orderBy('p.id', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
