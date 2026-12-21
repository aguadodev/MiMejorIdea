<?php

namespace App\Form;

use App\Entity\Tema;
use App\Enum\TemaEstado;
use App\Repository\TemaRepository;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\SearchType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Filtros y ordenación del listado de temas. Se envía por GET para que los
 * resultados se puedan enlazar o guardar en marcadores.
 */
class TemaFiltroType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('q', SearchType::class, [
                'label' => 'Buscar',
                'required' => false,
                'attr' => ['placeholder' => 'Título, autor o letra...'],
            ])
            ->add('ambito', ChoiceType::class, [
                'label' => 'Mostrar',
                'choices' => [
                    'Todos los que puedo ver' => TemaRepository::AMBITO_TODOS,
                    'Sólo mis temas' => TemaRepository::AMBITO_MIOS,
                    'Compartidos por otros' => TemaRepository::AMBITO_COMPARTIDOS,
                ],
                'empty_data' => TemaRepository::AMBITO_TODOS,
            ])
            ->add('etiqueta', ChoiceType::class, [
                // Valor en minúsculas: la búsqueda no distingue mayúsculas (y
                // «Rock» y «rock» son una sola opción)
                'choices' => self::opcionesEtiqueta($options['etiquetas']),
                'placeholder' => 'Todas',
                'required' => false,
            ])
            ->add('tonalidad', ChoiceType::class, [
                'choices' => array_combine(Tema::TONALIDADES, Tema::TONALIDADES),
                'placeholder' => 'Todas',
                'required' => false,
            ])
            ->add('dificultad', ChoiceType::class, [
                'choices' => TemaType::DIFICULTADES,
                'placeholder' => 'Todas',
                'required' => false,
            ])
            ->add('estado', EnumType::class, [
                'class' => TemaEstado::class,
                'choice_label' => fn (TemaEstado $estado) => $estado->label(),
                'placeholder' => 'Todos',
                'required' => false,
            ])
            ->add('orden', ChoiceType::class, [
                'label' => 'Ordenar por',
                'choices' => [
                    'Título' => 'titulo',
                    'Autor' => 'autor',
                    'Año' => 'anio',
                    'Tonalidad' => 'tonalidad',
                    'Dificultad' => 'dificultad',
                    'Estado' => 'estado',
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
            'etiquetas' => [],
        ]);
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

    // Sin prefijo: los parámetros quedan como ?q=...&etiqueta=... en la URL
    public function getBlockPrefix(): string
    {
        return '';
    }
}
