<?php

namespace App\Form;

use App\Entity\Category;
use App\Entity\Item;
use App\Entity\Location;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Image;

class ItemType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('status', ChoiceType::class, [
                'label' => 'Type of report',
                'expanded' => true,
                'choices' => [
                    'I lost something' => 'lost',
                    'I found something' => 'found',
                ],
            ])
            ->add('title', TextType::class, [
                'empty_data' => '',
                'label' => 'Title',
                'attr' => ['placeholder' => 'Example: Black leather wallet'],
            ])
            ->add('description', TextareaType::class, [
                'empty_data' => '',
                'label' => 'Description',
                'attr' => ['rows' => 4, 'placeholder' => 'Color, brand, special marks...'],
            ])
            ->add('category', EntityType::class, [
                'class' => Category::class,
                'choice_label' => 'name',
                'placeholder' => 'Choose a category',
            ])
            ->add('location', EntityType::class, [
                'class' => Location::class,
                'choice_label' => 'name',
                'placeholder' => 'Choose a place',
            ])
            ->add('eventDate', DateType::class, [
                'label' => 'Date',
                'widget' => 'single_text',
            ])
            ->add('photoFile', FileType::class, [
                'label' => 'Photo (optional)',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new Image([
                        'maxSize' => '4M',
                        'mimeTypes' => ['image/jpeg', 'image/png', 'image/webp'],
                        'mimeTypesMessage' => 'Upload a JPG, PNG or WEBP image.',
                    ]),
                ],
            ])
            ->add('contactName', TextType::class, [
                'empty_data' => '','label' => 'Your name'])
            ->add('contactEmail', EmailType::class, [
                'empty_data' => '','label' => 'Your email'])
            ->add('contactPhone', TextType::class, [
                'label' => 'Your phone (optional)',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Item::class]);
    }
}