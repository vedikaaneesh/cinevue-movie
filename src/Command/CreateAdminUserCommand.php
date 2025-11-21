<?php
// src/Command/CreateAdminUserCommand.php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:create-admin',
    description: 'Creates a new user and assigns the ROLE_ADMIN.',
)]
class CreateAdminUserCommand extends Command
{
    private $entityManager;
    private $passwordHasher;

    public function __construct(EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher)
    {
        parent::__construct();
        $this->entityManager = $entityManager;
        $this->passwordHasher = $passwordHasher;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        // 1. Get user input
        $email = $io->ask('Admin Email');
        $password = $io->askHidden('Admin Password');
        $firstName = $io->ask('Admin First Name', 'System');
        $lastName = $io->ask('Admin Last Name', 'Admin');

        // 2. Create the User Entity
        $user = new User();
        $user->setEmail($email);
        $user->setFirstName($firstName);
        $user->setLastName($lastName);
        
        // 3. Set the Admin Role
        $user->setRoles(['ROLE_ADMIN']);

        // 4. Hash and set the password
        $hashedPassword = $this->passwordHasher->hashPassword(
            $user,
            $password
        );
        $user->setPassword($hashedPassword);

        // 5. Persist to database
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $io->success('Admin User created successfully! Email: ' . $email);

        return Command::SUCCESS;
    }
}