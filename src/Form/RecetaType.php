<?php

namespace App\Form;

use App\Entity\Receta;
use App\Entity\User;
use App\Enum\RecetaTipo;
use App\Enum\Visibilidad;
use App\Form\DataTransformer\EtiquetasToStringTransformer;
use App\Repository\RecetaEtiquetaRepository;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class RecetaType extends AbstractType
{
    public function __construct(private readonly RecetaEtiquetaRepository $etiquetaRepository)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var User $propietario */
        $propietario = $options['propietario'];

        $sugerencias = array_map(
            fn (string $nombre) => ['value' => $nombre, 'text' => $nombre],
            $this->etiquetaRepository->findNombresByUser($propietario)
        );

        $builder
            ->add('titulo', TextType::class, [
                'label' => 'Título',
            ])
            ->add('tipo', EnumType::class, [
                'class' => RecetaTipo::class,
                'choice_label' => fn (RecetaTipo $tipo) => $tipo->label(),
                'label' => 'Tipo de plato',
                'placeholder' => '—',
                'required' => false,
            ])
            ->add('raciones', IntegerType::class, [
                'label' => 'Raciones',
                'required' => false,
                'help' => 'Para cuántas personas son las cantidades.',
                'attr' => ['min' => 1, 'max' => 100],
            ])
            ->add('tiempoPreparacion', IntegerType::class, [
                'label' => 'Preparación (min)',
                'required' => false,
                'attr' => ['min' => 0],
            ])
            ->add('tiempoCoccion', IntegerType::class, [
                'label' => 'Cocción (min)',
                'required' => false,
                'attr' => ['min' => 0],
            ])
            ->add('dificultad', ChoiceType::class, [
                'choices' => TemaType::DIFICULTADES,
                'placeholder' => '—',
                'required' => false,
            ])
            ->add('visibilidad', EnumType::class, [
                'class' => Visibilidad::class,
                'choice_label' => fn (Visibilidad $v) => $v->label(),
                'expanded' => true,
                'help' => 'Quién puede consultar la receta (nunca modificarla). Con «Todos», también visitantes sin registrar.',
            ])
            ->add('etiquetas', TextType::class, [
                'required' => false,
                'help' => 'Vegetariana, para tupper, de temporada... Escribe y pulsa Intro para crear una nueva.',
                'autocomplete' => true,
                'tom_select_options' => [
                    'create' => true,
                    'createOnBlur' => true,
                    'delimiter' => EtiquetasToStringTransformer::SEPARADOR,
                    'persist' => false,
                    'options' => $sugerencias,
                ],
            ])
            ->add('lineas', CollectionType::class, [
                'entry_type' => RecetaIngredienteType::class,
                'entry_options' => ['label' => false],
                'allow_add' => true,
                'allow_delete' => true,
                // Las filas añadidas y vaciadas en el navegador se ignoran
                'delete_empty' => fn ($linea) => $linea === null || $linea->getIngrediente() === null,
                'by_reference' => false,
                'label' => 'Ingredientes',
            ])
            ->add('enlaces', CollectionType::class, [
                'entry_type' => RecetaEnlaceType::class,
                'entry_options' => ['label' => false],
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
                'label' => 'Enlaces',
            ])
            // El HTML del editor WYSIWYG se sanea con una lista blanca
            // (config/packages/html_sanitizer.yaml)
            ->add('elaboracion', TextareaType::class, [
                'label' => 'Elaboración',
                'required' => false,
                'sanitize_html' => true,
                'sanitizer' => 'app.receta_sanitizer',
                'attr' => ['rows' => 15],
            ])
            ->add('notas', TextareaType::class, [
                'label' => 'Notas',
                'help' => 'Privadas: sólo las ves tú, aunque compartas la receta.',
                'required' => false,
                'sanitize_html' => true,
                'sanitizer' => 'app.receta_sanitizer',
                'attr' => ['rows' => 6],
            ]);

        // Las etiquetas son privadas del propietario: si edita otro (el
        // administrador), el campo no aparece y no se tocan
        if (!$options['con_etiquetas']) {
            $builder->remove('etiquetas');

            return;
        }
        $builder->get('etiquetas')
            ->addModelTransformer(new EtiquetasToStringTransformer($this->etiquetaRepository, $propietario));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Receta::class,
        ]);
        $resolver->setRequired('propietario');
        $resolver->setAllowedTypes('propietario', User::class);
        $resolver->setDefault('con_etiquetas', true);
        $resolver->setAllowedTypes('con_etiquetas', 'bool');
    }
}
