<?php

namespace App\Form;

use App\Entity\Movie;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Validator\Constraints\File;

// Import the necessary form field types
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;


class MovieType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Movie Title',
            ])
            ->add('director', TextType::class, [
                'required' => false,
                'label' => 'Director Name',
            ])
            // Using DateType for the releaseDate field
            ->add('releaseDate', DateType::class, [
                'label' => 'Release Date',
                'widget' => 'single_text',
                // Ensures compatibility with your \DateTimeImmutable property type
                'input' => 'datetime_immutable', 
            ])
            ->add('genre', TextType::class, [
                'required' => false,
                'label' => 'Genre (e.g., Action, Sci-Fi)',
            ])
            ->add('status', ChoiceType::class, [
                'label' => 'Movie Status',
                'choices' => [
                    'Active (Now Showing)' => 'Active',
                    'Upcoming (Draft)' => 'Upcoming',
                    'Archived' => 'Archived',
                ],
            ])
            ->add('duration', IntegerType::class, [
                'label' => 'Duration (in minutes)',
            ])
            ->add('description', TextareaType::class, [
                'required' => false,
                'label' => 'Plot Summary / Description',
            ])
            
            // Poster File Upload Field
            // IMPORTANT: This field is NOT mapped to the Movie entity's posterPath property
            // because we are handling the actual file object here.
            ->add('posterFile', FileType::class, [
                'mapped' => false, 
                'required' => false,
                'label' => 'Movie Poster (JPG/PNG)',
                'help' => 'Upload a poster image file.',
                // Constraint options (max file size, allowed mime types) would go here
            ]);
            
            // Note: We use 'posterFile' here and will update the controller to handle the upload.
            // We removed the 'posterPath' field from the form as it will be managed internally.
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Movie::class, // Explicitly binds the form to the Movie entity
        ]);
    }
}