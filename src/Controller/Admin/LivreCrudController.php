<?php
namespace App\Controller\Admin;

use App\Entity\Livre;
use App\Entity\Auteur;
use App\Entity\Editeur;
use App\Entity\Categorie;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;

// Import EasyAdmin fields
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;

class LivreCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Livre::class;
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            TextField::new('titre', 'Titre'),
            IntegerField::new('quantite', 'Quantité'),
            MoneyField::new('prixUnitaire', 'Prix Unitaire')->setCurrency('USD'),
            TextField::new('isbn', 'ISBN'),
            DateField::new('datePublication', 'Date Publication')->setFormat('dd/MM/yyyy'),
            AssociationField::new('auteurs', 'Auteurs')->autocomplete(),
            AssociationField::new('editeur', 'Editeur')->autocomplete(),
            AssociationField::new('categorie', 'Categorie')->autocomplete(),

        ];
    }
}
