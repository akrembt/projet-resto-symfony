<?php

namespace App\Form;

use App\Entity\Categorie;
use App\Entity\Plat;
use App\Service\ImagePlat;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class PlatType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, ['label' => 'Nom'])
            ->add('categorie', EntityType::class, [
                'label' => 'Catégorie', 'class' => Categorie::class, 'placeholder' => 'Choisir une catégorie',
                'query_builder' => static fn (EntityRepository $r) => $r->createQueryBuilder('c')->orderBy('c.position'),
            ])
            ->add('description', TextareaType::class, ['label' => 'Description', 'attr' => ['rows' => 4]])
            ->add('prix', MoneyType::class, ['label' => 'Prix en dinars', 'currency' => false, 'divisor' => 1000, 'scale' => 3, 'input' => 'integer', 'help' => 'Exemple : 12,500'])
            ->add('photo', FileType::class, [
                'label' => 'Photo', 'mapped' => false, 'required' => $options['photo_obligatoire'],
                'help' => 'JPEG, PNG ou WebP, 3 Mo maximum. Une image carrée remplit mieux l\'assiette.',
                'attr' => ['accept' => implode(',', array_keys(ImagePlat::TYPES))],
                'constraints' => array_filter([
                    $options['photo_obligatoire'] ? new Assert\NotNull(message: 'Ajoutez une photo du plat.') : null,
                    new Assert\Image(maxSize: '3M', mimeTypes: array_keys(ImagePlat::TYPES), minWidth: 200, minHeight: 200, maxWidth: 6000, maxHeight: 6000, mimeTypesMessage: 'Le fichier doit être une image JPEG, PNG ou WebP.'),
                ]),
            ])
            ->add('vegetarien', CheckboxType::class, ['label' => 'Végétarien', 'required' => false])
            ->add('epice', CheckboxType::class, ['label' => 'Épicé', 'required' => false])
            ->add('disponible', CheckboxType::class, ['label' => 'Disponible à la commande', 'required' => false])
            ->add('misEnAvant', CheckboxType::class, ['label' => 'Afficher sur la page d\'accueil', 'required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Plat::class, 'photo_obligatoire' => false]);
    }
}
