<?php

namespace App\Form;

use App\Entity\Screening;
use App\Entity\Movie;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ScreeningType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            // Select the Movie (linked entity)
            ->add('movie', EntityType::class, [
                'class' => Movie::class,
                'choice_label' => 'title',
                'label' => 'Movie',
                'placeholder' => 'Select a Movie',
            ])

            // Date & Time of the screening
            ->add('date', DateTimeType::class, [
                'widget' => 'single_text',
                'label' => 'Screening Date & Time',
            ])

            // Ticket limit (capacity)
            ->add('ticketLimit', IntegerType::class, [
                'label' => 'Ticket Limit',
            ])

            // Tickets sold (optional)
            ->add('ticketsSold', IntegerType::class, [
                'label' => 'Tickets Sold',
                'required' => false,
            ])

            // Ticket price
            ->add('price', MoneyType::class, [
                'currency' => 'INR',
                'label' => 'Ticket Price',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Screening::class,
        ]);
    }
}
