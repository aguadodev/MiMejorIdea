<?php

namespace App\Form;

use App\Entity\Ingrediente;
use App\Entity\Producto;
use App\Enum\Pasillo;
use App\Enum\Unidad;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** Uno de «Mis productos». */
class ProductoType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nombre', TextType::class, [
                'label' => 'Producto',
                'empty_data' => '',
                'attr' => ['placeholder' => 'Leche entera Larsa 1 l, Papel higiénico...', 'maxlength' => 100],
            ])
            ->add('pasillo', EnumType::class, [
                'class' => Pasillo::class,
                'choice_label' => fn (Pasillo $p) => $p->label(),
                'label' => 'Pasillo',
                'placeholder' => 'Otros',
                'required' => false,
            ])
            ->add('ingrediente', EntityType::class, [
                'class' => Ingrediente::class,
                'query_builder' => fn (EntityRepository $repo) => $repo->createQueryBuilder('i')->orderBy('i.nombre', 'ASC'),
                'choice_label' => 'nombre',
                'label' => 'Es el ingrediente',
                'placeholder' => 'Ninguno (no es un ingrediente de recetas)',
                'required' => false,
                'autocomplete' => true,
                'help' => 'Al hacer la lista desde el menú, ese ingrediente saldrá como este producto.',
            ])
            ->add('envaseCantidad', NumberType::class, [
                'label' => 'Envase',
                'required' => false,
                'input' => 'string',
                'html5' => false,
                'invalid_message' => 'Escribe un número (p. ej. 1 o 0,5).',
                'attr' => ['placeholder' => '1', 'inputmode' => 'decimal'],
            ])
            ->add('envaseUnidad', EnumType::class, [
                'class' => Unidad::class,
                'choices' => [Unidad::GRAMO, Unidad::KILO, Unidad::MILILITRO, Unidad::LITRO, Unidad::UNIDAD],
                'choice_label' => fn (Unidad $u) => $u->label(),
                'label' => 'Unidad del envase',
                'placeholder' => '—',
                'required' => false,
                'help' => 'Para pasar las cantidades de las recetas a envases (875 ml → 1 × 1 l).',
            ])
            ->add('habitual', CheckboxType::class, [
                'label' => 'Lo compro casi siempre (sale en «Añadir habituales»)',
                'required' => false,
            ])
            ->add('cantidadHabitual', TextType::class, [
                'label' => 'Cantidad de siempre',
                'required' => false,
                'attr' => ['placeholder' => '2 paquetes', 'maxlength' => 100],
            ])
            ->add('enlaces', CollectionType::class, [
                'entry_type' => ProductoEnlaceType::class,
                'entry_options' => ['label' => false],
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
                'label' => 'En las tiendas online',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Producto::class]);
    }
}
