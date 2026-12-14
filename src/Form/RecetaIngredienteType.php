<?php

namespace App\Form;

use App\Entity\RecetaIngrediente;
use App\Enum\Unidad;
use App\Form\DataTransformer\IngredienteToNombreTransformer;
use App\Service\IngredienteResolver;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Una fila de ingredientes de la receta: cantidad, unidad, ingrediente y nota,
 * y si es opcional o un sustituto de la fila principal anterior («o bien»).
 */
class RecetaIngredienteType extends AbstractType
{
    /** id del <datalist> con los nombres del catálogo (está en receta/_form) */
    public const DATALIST = 'ingredientes-catalogo';

    public function __construct(private readonly IngredienteResolver $resolver)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('cantidad', NumberType::class, [
                'label' => 'Cantidad',
                'required' => false,
                'input' => 'string',
                'html5' => false,
                'invalid_message' => 'Escribe un número (p. ej. 200 o 0,5).',
                'attr' => ['placeholder' => 'Cant.', 'inputmode' => 'decimal'],
            ])
            ->add('unidad', EnumType::class, [
                'class' => Unidad::class,
                'choice_label' => fn (Unidad $u) => $u->label(),
                'placeholder' => '—',
                'required' => false,
                'label' => 'Unidad',
            ])
            ->add('ingrediente', TextType::class, [
                'label' => 'Ingrediente',
                'attr' => [
                    'list' => self::DATALIST,
                    'placeholder' => 'Ingrediente (elige o escribe uno nuevo)',
                    'autocomplete' => 'off',
                ],
            ])
            ->add('nota', TextType::class, [
                'label' => 'Nota',
                'required' => false,
                'attr' => ['placeholder' => 'picado, al gusto...'],
            ])
            ->add('opcional', CheckboxType::class, [
                'label' => 'Opcional',
                'required' => false,
                'attr' => ['data-opcional' => ''],
            ])
            ->add('alternativa', CheckboxType::class, [
                'label' => 'o bien (sustituye al de arriba)',
                'required' => false,
                'attr' => ['data-alternativa' => ''],
            ]);

        $builder->get('ingrediente')->addModelTransformer(new IngredienteToNombreTransformer($this->resolver));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => RecetaIngrediente::class,
        ]);
    }
}
