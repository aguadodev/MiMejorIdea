<?php

namespace App\Form;

use App\Entity\RecetaEnlace;
use App\Enum\RecetaEnlaceTipo;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class RecetaEnlaceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('tipo', EnumType::class, [
                'class' => RecetaEnlaceTipo::class,
                'choice_label' => fn (RecetaEnlaceTipo $tipo) => $tipo->label(),
                'label' => 'Tipo',
            ])
            ->add('url', UrlType::class, [
                'label' => 'Dirección',
                'default_protocol' => 'https',
                'attr' => ['placeholder' => 'https://...'],
            ])
            ->add('descripcion', TextType::class, [
                'label' => 'Descripción',
                'required' => false,
                'attr' => ['placeholder' => 'Web original, vídeo paso a paso...'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => RecetaEnlace::class,
        ]);
    }
}
