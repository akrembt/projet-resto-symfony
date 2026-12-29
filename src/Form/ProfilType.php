<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class ProfilType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('prenom', TextType::class, ['label' => 'Prénom', 'empty_data' => '', 'attr' => ['autocomplete' => 'given-name']])
            ->add('nom', TextType::class, ['label' => 'Nom', 'empty_data' => '', 'attr' => ['autocomplete' => 'family-name']])
            ->add('email', EmailType::class, ['label' => 'Adresse e-mail', 'empty_data' => '', 'attr' => ['autocomplete' => 'email']])
            ->add('telephone', TelType::class, ['label' => 'Téléphone', 'empty_data' => '', 'attr' => ['autocomplete' => 'tel']])
            ->add('adresse', TextType::class, ['label' => 'Adresse de livraison', 'required' => false, 'attr' => ['autocomplete' => 'street-address']]);
        if ($options['avec_mot_de_passe']) {
            $builder->add('motDePasse', MotDePasseType::class, ['label' => false, 'mapped' => false]);
        }
        if ($options['admin']) {
            $builder->add('actif', CheckboxType::class, ['label' => 'Compte actif', 'required' => false, 'help' => 'Un compte désactivé ne peut plus se connecter.']);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => User::class, 'avec_mot_de_passe' => false, 'admin' => false]);
    }
}
