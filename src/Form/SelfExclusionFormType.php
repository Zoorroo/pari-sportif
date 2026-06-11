<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\GreaterThan;
use Symfony\Component\Validator\Constraints\NotBlank;

class SelfExclusionFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $minDate = (new \DateTimeImmutable('tomorrow'))->format('Y-m-d');

        $builder
            ->add('endDate', DateType::class, [
                'label' => 'Date de fin d\'exclusion',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'mapped' => false,
                'attr' => ['class' => 'form-control', 'min' => $minDate],
                'constraints' => [
                    new NotBlank(message: 'Veuillez choisir une date de fin.'),
                    new GreaterThan(
                        value: 'today',
                        message: 'La date de fin doit être strictement postérieure à aujourd\'hui.',
                    ),
                ],
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Confirmer mon auto-exclusion',
                'attr' => ['class' => 'btn btn-danger'],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([]);
    }
}
