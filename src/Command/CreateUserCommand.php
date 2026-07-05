<?php

namespace App\Command;

use App\Entity\Users;
use App\Repository\UsersRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
  'app:create-user',
  'Create new user',
  ['app:add-user']
)]
class CreateUserCommand extends Command
{
  public function __construct(
    private EntityManagerInterface $entityManager,
    private UsersRepository $usersRepository,
    private UserPasswordHasherInterface $passwordHasher,

  ) {
    parent::__construct();
  }

  protected function configure(): void
  {
    $this
      ->addArgument(
        'fullname',
        InputArgument::REQUIRED,
        'Your last name followed by last name.'
      )
      ->addArgument(
        'email',
        InputArgument::REQUIRED,
        'Your email address.'
      )
      ->addArgument(
        'password',
        InputArgument::OPTIONAL,
        'Password consists eight characters.'
      )
      ->addArgument(
        'role',
        InputArgument::OPTIONAL,
        'What role should be assign.',
      )
    ;
  }

  protected function execute(InputInterface $input, OutputInterface $output): int
  {

    $fullname = $input->getArgument('fullname');
    $password = $input->getArgument('password');
    $role = $input->getArgument('role');
    $email = $input->getArgument('email');

    try {
      $user = new Users();
      $user
        ->setFirstName($fullname)
        ->setLastName($fullname)
        ->setPassword(
          $this->passwordHasher->hashPassword($user, $password)
        )
        ->setEmail($email)
        ->setRoles([$role]);

      $this->entityManager->persist($user);
      $this->entityManager->flush();

      $text = [];

      if ($fullname) $text[] = "Your full name is $fullname";
      if ($password) $text[] = "Your password is $password";
      if ($email) $text[] = "Your email is $email";
      if ($role) $text[] = "Your role is $role";

      $output->writeln($text);

      return Command::SUCCESS;
    } catch (\Exception $e) {
      $output->writeln($e->getMessage());
      return Command::FAILURE;
    }
  }
}
