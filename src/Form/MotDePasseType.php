<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Security\Core\Validator\Constraints as SecurityAssert;
use Symfony\Component\Validator\Constraints as Assert;

final class MotDePasseType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        if ($options['demander_actuel']) {
            $builder->add('actuel', PasswordType::class, [
                'label' => 'Mot de passe actuel',
                'attr' => ['autocomplete' => 'current-password'],
                'constraints' => [new SecurityAssert\UserPassword(message: 'Ce n\'est pas votre mot de passe actuel.')],
            ]);
        }
        $builder->add('nouveau', RepeatedType::class, [
            'type' => PasswordType::class,
            'invalid_message' => 'Les deux mots de passe sont différents.',
            'first_options' => ['label' => $options['demander_actuel'] ? 'Nouveau mot de passe' : 'Mot de passe', 'help' => 'Au moins 10 caractères, avec des lettres et des chiffres.', 'attr' => ['autocomplete' => 'new-password']],
            'second_options' => ['label' => 'Confirmez le mot de passe', 'attr' => ['autocomplete' => 'new-password']],
            'constraints' => [
                new Assert\NotBlank(message: 'Choisissez un mot de passe.'),
                new Assert\Length(min: 10, max: 128, minMessage: 'Le mot de passe doit contenir au moins {{ limit }} caractères.'),
                new Assert\Regex(pattern: '/^(?=.*\p{L})(?=.*\d).+$/u', message: 'Le mot de passe doit mélanger lettres et chiffres.'),
            ],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => null, 'demander_actuel' => false]);
    }
}
