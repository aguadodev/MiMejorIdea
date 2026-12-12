<?php

namespace App\Form;

use App\Repository\IngredienteRepository;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SearchType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Filtros y ordenación del catálogo de ingredientes (por GET).
 */
class IngredienteFiltroType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('q', SearchType::class, [
                'label' => 'Buscar',
                'required' => false,
                'attr' => ['placeholder' => 'Nombre...'],
            ])
            ->add('uso', ChoiceType::class, [
                'label' => 'Recetas',
                'choices' => [
                    'Todos' => IngredienteRepository::USO_TODOS,
                    'Usados en alguna receta' => IngredienteRepository::USO_CON_RECETAS,
                    'Sin recetas' => IngredienteRepository::USO_SIN_RECETAS,
                ],
                'required' => false,
                'placeholder' => false,
            ])
            ->add('orden', ChoiceType::class, [
                'label' => 'Ordenar por',
                'choices' => ['Nombre' => 'nombre', 'Número de recetas' => 'recetas'],
                'empty_data' => 'nombre',
            ])
            ->add('direccion', ChoiceType::class, [
                'label' => 'Sentido',
                'choices' => ['Ascendente' => 'asc', 'Descendente' => 'desc'],
                'empty_data' => 'asc',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'method' => 'GET',
            'csrf_protection' => false,
        ]);
    }

    public function getBlockPrefix(): string
    {
        return '';
    }
}
