<?php

namespace App\Form;

use App\Enum\RecetaTipo;
use App\Repository\RecetaRepository;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\SearchType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Filtros y ordenación del listado de recetas (por GET, para poder enlazarlos).
 */
class RecetaFiltroType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('q', SearchType::class, [
            'label' => 'Buscar',
            'required' => false,
            'attr' => ['placeholder' => 'Título o elaboración...'],
        ]);

        // "Mías / de otros" sólo tiene sentido con sesión iniciada
        if ($options['con_usuario']) {
            $builder->add('ambito', ChoiceType::class, [
                'label' => 'Mostrar',
                'choices' => [
                    'Todas las que puedo ver' => RecetaRepository::AMBITO_TODAS,
                    'Sólo mis recetas' => RecetaRepository::AMBITO_MIAS,
                    'De otros usuarios' => RecetaRepository::AMBITO_OTRAS,
                ],
                'empty_data' => RecetaRepository::AMBITO_TODAS,
            ]);
        }

        $builder
            // «Que lleve…» todos estos y ninguno de los de «Sin…»
            ->add('con', ChoiceType::class, [
                'label' => 'Que lleve',
                'choices' => array_flip($options['ingredientes']),
                'multiple' => true,
                'required' => false,
                'autocomplete' => true,
                'attr' => ['placeholder' => 'Ingredientes (todos)'],
            ])
            ->add('sin', ChoiceType::class, [
                'label' => 'Sin',
                'choices' => array_flip($options['ingredientes']),
                'multiple' => true,
                'required' => false,
                'autocomplete' => true,
                'attr' => ['placeholder' => 'Ingredientes que no quiero'],
            ])
            ->add('etiqueta', ChoiceType::class, [
                // Valor en minúsculas: la búsqueda no distingue mayúsculas (y
                // «Rock» y «rock» son una sola opción)
                'choices' => self::opcionesEtiqueta($options['etiquetas']),
                'placeholder' => 'Todas',
                'required' => false,
            ])
            ->add('tipo', EnumType::class, [
                'class' => RecetaTipo::class,
                'choice_label' => fn (RecetaTipo $tipo) => $tipo->label(),
                'label' => 'Tipo de plato',
                'placeholder' => 'Todos',
                'required' => false,
            ])
            ->add('tiempoMax', ChoiceType::class, [
                'label' => 'Tiempo máximo',
                'choices' => [
                    '15 min' => 15,
                    '30 min' => 30,
                    '45 min' => 45,
                    '1 hora' => 60,
                    '1 h 30 min' => 90,
                    '2 horas' => 120,
                ],
                'placeholder' => 'Sin límite',
                'required' => false,
            ])
            ->add('dificultad', ChoiceType::class, [
                'choices' => TemaType::DIFICULTADES,
                'placeholder' => 'Todas',
                'required' => false,
            ])
            ->add('orden', ChoiceType::class, [
                'label' => 'Ordenar por',
                'choices' => [
                    'Título' => 'titulo',
                    'Tipo de plato' => 'tipo',
                    'Tiempo total' => 'tiempo',
                    'Dificultad' => 'dificultad',
                    'Fecha de alta' => 'creado',
                    'Última modificación' => 'actualizado',
                ],
                'empty_data' => 'titulo',
            ])
            ->add('direccion', ChoiceType::class, [
                'label' => 'Sentido',
                'choices' => [
                    'Ascendente' => 'asc',
                    'Descendente' => 'desc',
                ],
                'empty_data' => 'asc',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'method' => 'GET',
            'csrf_protection' => false,
            'allow_extra_fields' => true,
            'con_usuario' => false,
            'ingredientes' => [],
            'etiquetas' => [],
        ]);
        $resolver->setAllowedTypes('con_usuario', 'bool');
        $resolver->setAllowedTypes('ingredientes', 'array');
        $resolver->setAllowedTypes('etiquetas', 'string[]');
    }

    /**
     * Nombre => valor en minúsculas, una opción por nombre sin distinguir
     * mayúsculas (se queda la primera grafía).
     *
     * @param string[] $nombres
     *
     * @return array<string, string>
     */
    private static function opcionesEtiqueta(array $nombres): array
    {
        $opciones = [];
        foreach ($nombres as $nombre) {
            $valor = mb_strtolower($nombre);
            if (!\in_array($valor, $opciones, true)) {
                $opciones[$nombre] = $valor;
            }
        }

        return $opciones;
    }

    // Sin prefijo: los parámetros quedan como ?q=...&ingrediente=... en la URL
    public function getBlockPrefix(): string
    {
        return '';
    }
}
