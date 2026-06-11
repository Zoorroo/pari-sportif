<?php

namespace App\Form;

use App\Entity\Outcome;
use App\Entity\SportEvent;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\GreaterThan;
use Symfony\Component\Validator\Constraints\NotBlank;

class BetFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var SportEvent $event */
        $event = $options['event'];

        $builder
            ->add('outcome', EntityType::class, [
                'class' => Outcome::class,
                'choices' => $event->getOutcomes()->toArray(),
                'choice_label' => fn (Outcome $o) => sprintf('%s (cote %s)', $o->getLabel(), $o->getCurrentOdds()),
                'label' => 'Issue',
                'placeholder' => 'Choisissez une issue',
                'constraints' => [new NotBlank(message: 'Veuillez sélectionner une issue.')],
            ])
            ->add('amount', MoneyType::class, [
                'label' => 'Montant de la mise (€)',
                'currency' => 'EUR',
                'mapped' => false,
                'constraints' => [
                    new NotBlank(message: 'Veuillez saisir un montant.'),
                    new GreaterThan(value: 0, message: 'Le montant doit être strictement supérieur à 0 €.'),
                ],
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Valider mon pari',
                'attr' => ['class' => 'btn btn-success'],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
            'event' => null,
        ]);
        $resolver->setRequired(['event']);
        $resolver->setAllowedTypes('event', SportEvent::class);
    }
}
