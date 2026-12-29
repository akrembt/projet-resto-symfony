<?php

namespace App\Form;

use App\Entity\Commande;
use App\Enum\ModeCommande;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class CommandeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('mode', EnumType::class, ['label' => 'Comment récupérer la commande ?', 'class' => ModeCommande::class, 'expanded' => true, 'choice_label' => static fn (ModeCommande $m) => $m->libelle()])
            ->add('adresseLivraison', TextType::class, ['label' => 'Adresse de livraison', 'required' => false, 'attr' => ['autocomplete' => 'street-address']])
            ->add('telephone', TelType::class, ['label' => 'Téléphone', 'attr' => ['autocomplete' => 'tel']])
            ->add('note', TextareaType::class, ['label' => 'Une précision pour la cuisine ?', 'required' => false, 'attr' => ['rows' => 3, 'maxlength' => 500]]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Commande::class]);
    }
}
