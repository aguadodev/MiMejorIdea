<?php

namespace App\Form;

use App\Entity\ProductoEnlace;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** Enlace a la ficha del producto en una tienda online. */
class ProductoEnlaceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('url', UrlType::class, [
                'label' => 'Dirección de la ficha en la tienda',
                'default_protocol' => 'https',
                'empty_data' => '',
                'attr' => ['placeholder' => 'https://... (cópiala de la web del súper)', 'maxlength' => 500],
            ])
            ->add('enMiLista', CheckboxType::class, [
                'label' => 'Ya está en mi lista guardada de esa tienda',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => ProductoEnlace::class]);
    }
}
