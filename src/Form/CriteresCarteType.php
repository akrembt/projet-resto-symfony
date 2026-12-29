<?php

namespace App\Form;

use App\Entity\Categorie;
use App\Form\Model\CriteresCarte;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\SearchType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class CriteresCarteType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->setMethod('GET')
            ->add('q', SearchType::class, ['label' => 'Rechercher', 'required' => false, 'attr' => ['placeholder' => 'Un plat, un ingrédient']])
            ->add('categorie', EntityType::class, [
                'label' => 'Catégorie', 'class' => Categorie::class, 'required' => false, 'placeholder' => 'Toute la carte',
                'query_builder' => static fn (EntityRepository $r) => $r->createQueryBuilder('c')->orderBy('c.position'),
            ])
            ->add('prixMax', MoneyType::class, ['label' => 'Prix maximum (DT)', 'required' => false, 'currency' => false, 'divisor' => 1000, 'scale' => 0, 'input' => 'integer'])
            ->add('tri', ChoiceType::class, ['label' => 'Trier par', 'required' => false, 'placeholder' => 'Ordre de la carte', 'choices' => ['Prix croissant' => 'prix_asc', 'Prix décroissant' => 'prix_desc', 'Nom' => 'nom']])
            ->add('vegetarien', CheckboxType::class, ['label' => 'Végétarien', 'required' => false])
            ->add('sansPiment', CheckboxType::class, ['label' => 'Sans piment', 'required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => CriteresCarte::class, 'csrf_protection' => false, 'allow_extra_fields' => true]);
    }

    /** Des adresses courtes : /carte?q=couscous plutôt que /carte?criteres_carte[q]=couscous. */
    public function getBlockPrefix(): string
    {
        return '';
    }
}
