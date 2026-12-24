<?php

namespace App\Form;

use App\Entity\Claim;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PublicClaimType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('claimantName', TextType::class, [
                'empty_data' => '','label' => 'Your name'])
            ->add('claimantEmail', EmailType::class, [
                'empty_data' => '','label' => 'Your email'])
            ->add('claimantPhone', TextType::class, [
                'label' => 'Your phone (optional)',
                'required' => false,
            ])
            ->add('message', TextareaType::class, [
                'empty_data' => '',
                'label' => 'Proof or details',
                'attr' => [
                    'rows' => 4,
                    'placeholder' => 'Describe something only the owner would know...',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Claim::class]);
    }
}