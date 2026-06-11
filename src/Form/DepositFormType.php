<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\GreaterThan;
use Symfony\Component\Validator\Constraints\NotBlank;

class DepositFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('amount', MoneyType::class, [
                'label' => 'Montant du dépôt (€)',
                'currency' => 'EUR',
                'mapped' => false,
                'constraints' => [
                    new NotBlank(message: 'Veuillez saisir un montant.'),
                    new GreaterThan(value: 0, message: 'Le montant doit être strictement supérieur à 0 €.'),
                ],
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Effectuer le dépôt',
                'attr' => ['class' => 'btn btn-primary'],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([]);
    }
}
