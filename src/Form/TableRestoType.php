<?php

namespace App\Form;

use App\Entity\TableResto;
use App\Enum\Emplacement;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class TableRestoType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('numero', IntegerType::class, ['label' => 'Numéro'])
            ->add('places', IntegerType::class, ['label' => 'Nombre de places'])
            ->add('emplacement', EnumType::class, ['label' => 'Emplacement', 'class' => Emplacement::class, 'choice_label' => static fn (Emplacement $e) => $e->libelle()])
            ->add('enService', CheckboxType::class, ['label' => 'En service', 'required' => false, 'help' => 'Décochez pour ne plus proposer cette table.']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => TableResto::class]);
    }
}
