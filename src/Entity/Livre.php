<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use App\Repository\LivreRepository;

#[ORM\Entity(repositoryClass: LivreRepository::class)]
class Livre
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private string $titre;

    #[ORM\Column]
    private int $quantite;

    #[ORM\Column(type: 'float')]
    private float $prixUnitaire;

    #[ORM\Column(length: 20)]
    private string $isbn;

    #[ORM\Column(type: 'date')]
    private \DateTimeInterface $datePublication;

    // Relation ManyToOne avec Categorie
    #[ORM\ManyToOne(targetEntity: Categorie::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?Categorie $categorie = null;

    // Relation ManyToOne avec Editeur (AJOUTEZ inversedBy)
    #[ORM\ManyToOne(targetEntity: Editeur::class, inversedBy: 'livres')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Editeur $editeur = null;

    // Relation ManyToMany avec Auteur
    #[ORM\ManyToMany(targetEntity: Auteur::class, inversedBy: "livres")]
    #[ORM\JoinTable(name: "livre_auteur")]
    private Collection $auteurs;

    public function __construct()
    {
        $this->favoris = new ArrayCollection();

        $this->auteurs = new ArrayCollection();
    }

    // --- Getters / Setters ---
    public function getId(): ?int { return $this->id; }

    public function getTitre(): string { return $this->titre; }
    public function setTitre(string $titre): self { $this->titre = $titre; return $this; }

    public function getQuantite(): int { return $this->quantite; }
    public function setQuantite(int $quantite): self { $this->quantite = $quantite; return $this; }

    public function getPrixUnitaire(): float { return $this->prixUnitaire; }
    public function setPrixUnitaire(float $prixUnitaire): self { $this->prixUnitaire = $prixUnitaire; return $this; }

    public function getIsbn(): string { return $this->isbn; }
    public function setIsbn(string $isbn): self { $this->isbn = $isbn; return $this; }

    public function getDatePublication(): \DateTimeInterface { return $this->datePublication; }
    public function setDatePublication(\DateTimeInterface $datePublication): self { $this->datePublication = $datePublication; return $this; }

    public function getCategorie(): ?Categorie { return $this->categorie; }
    public function setCategorie(?Categorie $categorie): self { $this->categorie = $categorie; return $this; }

    public function getEditeur(): ?Editeur { return $this->editeur; }
    public function setEditeur(?Editeur $editeur): self { 
        $this->editeur = $editeur; 
        return $this;
    }

    public function getAuteurs(): Collection { return $this->auteurs; }
    public function addAuteur(Auteur $auteur): self {
        if (!$this->auteurs->contains($auteur)) { $this->auteurs->add($auteur); }
        return $this;
    }
    public function removeAuteur(Auteur $auteur): self { $this->auteurs->removeElement($auteur); return $this; }

    public function __toString(): string { return $this->titre; }
   
}