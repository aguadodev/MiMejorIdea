<?php

namespace App\Form;

use App\Entity\ListaCompraItem;
use App\Enum\Pasillo;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** Producto añadido a mano a una lista de la compra. */
class ListaCompraItemType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nombre', TextType::class, [
                'label' => 'Producto',
                'empty_data' => '',
                'attr' => ['placeholder' => 'Papel de cocina, yogures...', 'maxlength' => 255],
            ])
            ->add('cantidad', TextType::class, [
                'label' => 'Cantidad',
                'required' => false,
                'attr' => ['placeholder' => '2 paquetes', 'maxlength' => 100],
            ])
            ->add('pasillo', EnumType::class, [
                'class' => Pasillo::class,
                'choice_label' => fn (Pasillo $p) => $p->label(),
                'label' => 'Pasillo',
                'placeholder' => 'Otros',
                'required' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => ListaCompraItem::class]);
    }
}
