<?php

namespace App\Form;

use App\Entity\Tema;
use App\Entity\User;
use App\Enum\TemaEstado;
use App\Enum\Visibilidad;
use App\Form\DataTransformer\EtiquetasToStringTransformer;
use App\Repository\TemaEtiquetaRepository;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class TemaType extends AbstractType
{
    public const DIFICULTADES = [
        '★ Muy fácil' => 1,
        '★★ Fácil' => 2,
        '★★★ Media' => 3,
        '★★★★ Difícil' => 4,
        '★★★★★ Muy difícil' => 5,
    ];

    public function __construct(private readonly TemaEtiquetaRepository $etiquetaRepository)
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
            ->add('autor', TextType::class, [
                'label' => 'Autor original / intérprete',
                'required' => false,
            ])
            ->add('anio', IntegerType::class, [
                'label' => 'Año',
                'required' => false,
                'attr' => ['min' => 1000, 'max' => 2100, 'placeholder' => 'aaaa'],
            ])
            ->add('tonalidad', ChoiceType::class, [
                'choices' => array_combine(Tema::TONALIDADES, Tema::TONALIDADES),
                'placeholder' => '—',
                'required' => false,
            ])
            ->add('cejilla', IntegerType::class, [
                'label' => 'Cejilla (traste)',
                'required' => false,
                'attr' => ['min' => 0, 'max' => 12],
            ])
            ->add('tempo', IntegerType::class, [
                'label' => 'Tempo (bpm)',
                'required' => false,
                'attr' => ['min' => 20, 'max' => 300],
            ])
            ->add('dificultad', ChoiceType::class, [
                'choices' => self::DIFICULTADES,
                'placeholder' => '—',
                'required' => false,
            ])
            ->add('estado', EnumType::class, [
                'class' => TemaEstado::class,
                'choice_label' => fn (TemaEstado $estado) => $estado->label(),
                'label' => 'Estado de aprendizaje',
            ])
            ->add('visibilidad', EnumType::class, [
                'class' => Visibilidad::class,
                'choice_label' => fn (Visibilidad $v) => $v->label(),
                'expanded' => true,
                'help' => 'Quién puede consultar el tema (nunca modificarlo). Con «Todos», cualquiera con el enlace de la ficha, aunque no esté registrado.',
            ])
            ->add('etiquetas', TextType::class, [
                'required' => false,
                'help' => 'Género, grupo con el que lo tocas, repertorio... Escribe y pulsa Intro para crear una nueva.',
                'autocomplete' => true,
                'tom_select_options' => [
                    'create' => true,
                    'createOnBlur' => true,
                    'delimiter' => EtiquetasToStringTransformer::SEPARADOR,
                    'persist' => false,
                    'options' => $sugerencias,
                ],
            ])
            ->add('enlaces', CollectionType::class, [
                'entry_type' => TemaEnlaceType::class,
                'entry_options' => ['label' => false],
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
                'label' => 'Vídeos y enlaces',
            ])
            // El HTML del editor WYSIWYG se sanea con una lista blanca
            // (config/packages/html_sanitizer.yaml)
            ->add('adaptacion', TextareaType::class, [
                'label' => 'Adaptación propia (letra, estructura y acordes)',
                'required' => false,
                'sanitize_html' => true,
                'sanitizer' => 'app.tema_sanitizer',
                'attr' => ['rows' => 20],
            ])
            ->add('notas', TextareaType::class, [
                'label' => 'Otros datos (historia del tema, anotaciones...)',
                'help' => 'Privado: sólo lo ves tú, aunque compartas el tema.',
                'required' => false,
                'sanitize_html' => true,
                'sanitizer' => 'app.tema_sanitizer',
                'attr' => ['rows' => 8],
            ]);

        // Las etiquetas y el estado de aprendizaje son privados del
        // propietario: si edita otro (el administrador), los campos no
        // aparecen y no se tocan
        if (!$options['datos_personales']) {
            $builder->remove('etiquetas')->remove('estado');

            return;
        }
        $builder->get('etiquetas')
            ->addModelTransformer(new EtiquetasToStringTransformer($this->etiquetaRepository, $propietario));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Tema::class,
        ]);
        $resolver->setRequired('propietario');
        $resolver->setAllowedTypes('propietario', User::class);
        $resolver->setDefault('datos_personales', true);
        $resolver->setAllowedTypes('datos_personales', 'bool');
    }
}
