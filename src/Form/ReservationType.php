<?php

namespace App\Form;

use App\Entity\Reservation;
use App\Entity\TableResto;
use App\Entity\User;
use App\Enum\StatutReservation;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class ReservationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('client', EntityType::class, [
                'label' => 'Client', 'class' => User::class, 'placeholder' => 'Choisir un client',
                'query_builder' => static fn (UserRepository $r) => $r->qbClients(),
                'choice_label' => static fn (User $u) => $u->getNomComplet().' ('.$u->getEmail().')',
            ])
            ->add('debut', DateTimeType::class, ['label' => 'Date et heure', 'widget' => 'single_text', 'input' => 'datetime_immutable'])
            ->add('personnes', IntegerType::class, ['label' => 'Nombre de personnes'])
            ->add('table', EntityType::class, [
                'label' => 'Table', 'class' => TableResto::class, 'placeholder' => 'Choisir une table',
                'query_builder' => static fn (EntityRepository $r) => $r->createQueryBuilder('t')->orderBy('t.numero'),
            ])
            ->add('statut', EnumType::class, ['label' => 'Statut', 'class' => StatutReservation::class, 'choice_label' => static fn (StatutReservation $s) => $s->libelle()])
            ->add('note', TextareaType::class, ['label' => 'Remarque', 'required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Reservation::class]);
    }
}
