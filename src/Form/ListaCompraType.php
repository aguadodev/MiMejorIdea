<?php

namespace App\Form;

use App\Entity\ListaCompra;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ListaCompraType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('nombre', TextType::class, [
            'label' => 'Nombre',
            'empty_data' => '',
            'attr' => ['maxlength' => 100, 'placeholder' => 'Compra del sábado'],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => ListaCompra::class]);
    }
}
