<?php

namespace App\Form;

use App\Entity\TemaEnlace;
use App\Enum\TemaEnlaceTipo;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class TemaEnlaceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('tipo', EnumType::class, [
                'class' => TemaEnlaceTipo::class,
                'choice_label' => fn (TemaEnlaceTipo $tipo) => $tipo->label(),
                'label' => 'Tipo',
            ])
            ->add('url', UrlType::class, [
                'label' => 'Dirección',
                'default_protocol' => 'https',
                'attr' => ['placeholder' => 'https://www.youtube.com/watch?v=...'],
            ])
            ->add('descripcion', TextType::class, [
                'label' => 'Descripción',
                'required' => false,
                'attr' => ['placeholder' => 'Versión acústica, directo, acordes en Ultimate Guitar...'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => TemaEnlace::class,
        ]);
    }
}
