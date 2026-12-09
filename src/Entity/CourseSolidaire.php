<?php

namespace App\Entity;

use App\Repository\CourseSolidaireRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CourseSolidaireRepository::class)]
#[ORM\Table(name: 't_course_solidaire')]
class CourseSolidaire
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_course_solidaire')]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTime $date = null;

    #[ORM\Column]
    private ?int $distance = null;

    #[ORM\Column(length: 255)]
    private ?string $lieu = null;

    #[ORM\Column]
    private ?int $objectifTotal = null;

    #[ORM\ManyToOne(inversedBy: 't_course_solidaire')]
    #[ORM\JoinColumn(name: 'id_edition', referencedColumnName: 'id_edition', nullable: false)]
    private ?Edition $edition = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDate(): ?\DateTime
    {
        return $this->date;
    }

    public function setDate(\DateTime $date): static
    {
        $this->date = $date;

        return $this;
    }

    public function getDistance(): ?int
    {
        return $this->distance;
    }

    public function setDistance(int $distance): static
    {
        $this->distance = $distance;

        return $this;
    }

    public function getLieu(): ?string
    {
        return $this->lieu;
    }

    public function setLieu(string $lieu): static
    {
        $this->lieu = $lieu;

        return $this;
    }

    public function getObjectifTotal(): ?int
    {
        return $this->objectifTotal;
    }

    public function setObjectifTotal(int $objectifTotal): static
    {
        $this->objectifTotal = $objectifTotal;

        return $this;
    }

    public function getEdition(): ?Edition
    {
        return $this->edition;
    }

    public function setEdition(?Edition $edition): static
    {
        $this->edition = $edition;

        return $this;
    }
}
