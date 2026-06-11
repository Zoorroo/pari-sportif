<?php

namespace App\Form;

use App\Entity\GamingLimits;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\PositiveOrZero;

class GamingLimitsType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('dailyDepositLimit', MoneyType::class, [
                'label' => 'Plafond de dépôt quotidien (€)',
                'required' => false,
                'currency' => 'EUR',
                'help' => 'Laissez vide pour aucune limite.',
                'constraints' => [new PositiveOrZero()],
            ])
            ->add('weeklyDepositLimit', MoneyType::class, [
                'label' => 'Plafond de dépôt hebdomadaire (€)',
                'required' => false,
                'currency' => 'EUR',
                'help' => 'Laissez vide pour aucune limite.',
                'constraints' => [new PositiveOrZero()],
            ])
            ->add('dailyBetLimit', MoneyType::class, [
                'label' => 'Plafond de mise quotidien (€)',
                'required' => false,
                'currency' => 'EUR',
                'help' => 'Laissez vide pour aucune limite.',
                'constraints' => [new PositiveOrZero()],
            ])
            ->add('weeklyBetLimit', MoneyType::class, [
                'label' => 'Plafond de mise hebdomadaire (€)',
                'required' => false,
                'currency' => 'EUR',
                'help' => 'Laissez vide pour aucune limite.',
                'constraints' => [new PositiveOrZero()],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => GamingLimits::class,
        ]);
    }
}
