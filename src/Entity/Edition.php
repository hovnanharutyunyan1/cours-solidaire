<?php

namespace App\Entity;

use App\Repository\EditionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EditionRepository::class)]
#[ORM\Table(name: 't_edition')]
class Edition
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_edition')]
    private ?int $id = null;

    #[ORM\Column(type: Types::SMALLINT)]
    private ?int $annee = null;

    /**
     * @var Collection<int, CourseSolidaire>
     */
    #[ORM\OneToMany(targetEntity: CourseSolidaire::class, mappedBy: 't_edition')]
    private Collection $coursesSolidaires;

    public function __construct()
    {
        $this->coursesSolidaires = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAnnee(): ?int
    {
        return $this->annee;
    }

    public function setAnnee(int $annee): static
    {
        $this->annee = $annee;

        return $this;
    }

    /**
     * @return Collection<int, CourseSolidaire>
     */
    public function getCoursesSolidaires(): Collection
    {
        return $this->coursesSolidaires;
    }

    public function addCoursesSolidaire(CourseSolidaire $coursesSolidaire): static
    {
        if (!$this->coursesSolidaires->contains($coursesSolidaire)) {
            $this->coursesSolidaires->add($coursesSolidaire);
            $coursesSolidaire->setEdition($this);
        }

        return $this;
    }

    public function removeCoursesSolidaire(CourseSolidaire $coursesSolidaire): static
    {
        if ($this->coursesSolidaires->removeElement($coursesSolidaire)) {
            // set the owning side to null (unless already changed)
            if ($coursesSolidaire->getEdition() === $this) {
                $coursesSolidaire->setEdition(null);
            }
        }

        return $this;
    }
}
