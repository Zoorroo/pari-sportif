<?php

namespace App\Form;

use App\Entity\SportEvent;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Count;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\NotBlank;

class SportEventType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom de l\'événement',
                'attr' => ['class' => 'form-control'],
                'constraints' => [new NotBlank()],
            ])
            ->add('sport', TextType::class, [
                'label' => 'Sport',
                'attr' => ['class' => 'form-control', 'placeholder' => 'Football, Tennis…'],
                'constraints' => [new NotBlank()],
            ])
            ->add('participants', TextareaType::class, [
                'label' => 'Participants / équipes',
                'attr' => ['class' => 'form-control', 'rows' => 2],
                'constraints' => [new NotBlank()],
            ])
            ->add('startDate', DateTimeType::class, [
                'label' => 'Date et heure de début',
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control'],
                'constraints' => [new NotBlank()],
            ])
            ->add('imageFile', FileType::class, [
                'label' => 'Image d\'illustration',
                'mapped' => false,
                'required' => false,
                'attr' => ['class' => 'form-control', 'accept' => 'image/jpeg,image/png,image/gif,image/webp'],
                'constraints' => [
                    new File(
                        maxSize: '2M',
                        mimeTypes: ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
                        mimeTypesMessage: 'Veuillez téléverser une image (JPEG, PNG, GIF ou WebP). Les fichiers PDF ne sont pas acceptés.',
                        maxSizeMessage: 'L\'image ne doit pas dépasser 2 Mo.',
                    ),
                ],
            ])
            ->add('outcomes', CollectionType::class, [
                'entry_type' => OutcomeType::class,
                'entry_options' => ['label' => false],
                'allow_add' => $options['allow_outcome_changes'],
                'allow_delete' => $options['allow_outcome_changes'],
                'by_reference' => false,
                'label' => 'Issues possibles',
                'constraints' => [new Count(min: 1, minMessage: 'Au moins une issue est requise.')],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => SportEvent::class,
            'allow_outcome_changes' => true,
        ]);
    }
}
