<?php

namespace App\Form;

use App\Entity\Outcome;
use App\Entity\SportEvent;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;

class SettleEventFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var SportEvent $event */
        $event = $options['event'];

        $builder
            ->add('winningOutcome', EntityType::class, [
                'class' => Outcome::class,
                'choices' => $event->getOutcomes()->toArray(),
                'choice_label' => 'label',
                'label' => 'Issue gagnante',
                'placeholder' => 'Sélectionnez le résultat',
                'mapped' => false,
                'constraints' => [new NotBlank(message: 'Veuillez sélectionner l\'issue gagnante.')],
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Clôturer et calculer les gains',
                'attr' => ['class' => 'btn btn-success'],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([]);
        $resolver->setRequired(['event']);
        $resolver->setAllowedTypes('event', SportEvent::class);
    }
}
