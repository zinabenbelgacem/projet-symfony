<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use App\Repository\CategorieRepository;

#[ORM\Entity(repositoryClass: CategorieRepository::class)]
class Categorie
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private string $designation;

    // Getters et setters
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDesignation(): string
    {
        return $this->designation;
    }

    public function setDesignation(string $designation): self
    {
        $this->designation = $designation;
        return $this;
    }

    public function __toString(): string
    {
        return $this->designation;
    }

    public function getLivres(): Collection { return $this->livres; }
    public function addLivre(Livre $livre): self {
        if (!$this->livres->contains($livre)) {
            $this->livres->add($livre);
            $livre->setCategorie($this);
        }
        return $this;
    }
    public function removeLivre(Livre $livre): self {
        if ($this->livres->removeElement($livre)) {
            if ($livre->getCategorie() === $this) {
                $livre->setCategorie(null);
            }
        }
        return $this;
    }
 


}
