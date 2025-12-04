<?php
namespace App\Form;

use App\Entity\Livre;
use App\Entity\Categorie;
use App\Entity\Editeur;
use App\Entity\Auteur;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class LivreType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', TextType::class, ['label' => 'Titre du livre'])
            ->add('quantite', IntegerType::class, ['label' => 'Quantité'])
            ->add('prixUnitaire', NumberType::class, ['label' => 'Prix unitaire'])
            ->add('isbn', TextType::class, ['label' => 'ISBN'])
            ->add('datePublication', DateType::class, [
                'widget' => 'single_text',
                'label' => 'Date de publication'
            ])
            ->add('categorie', EntityType::class, [
                'class' => Categorie::class,
                'choice_label' => 'designation',
                'label' => 'Catégorie'
            ])
            ->add('editeur', EntityType::class, [
                'class' => Editeur::class,
                'choice_label' => 'nom',
                'label' => 'Éditeur'
            ])
 ->add('auteurs', EntityType::class, [
    'class' => Auteur::class,
    'choice_label' => 'nom',
    'placeholder' => 'Sélectionner un ou plusieurs auteurs',
    'multiple' => true,    // garder true
    'expanded' => false,   // liste déroulante multi-select
]);

    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Livre::class,
            'csrf_protection' => true, // ✅ à vérifier !
            'csrf_field_name' => '_token',
            'csrf_token_id'   => 'ajout_categorie',
        ]);
    }
}
