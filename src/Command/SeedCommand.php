<?php

namespace App\Command;

use App\Entity\Category;
use App\Entity\Item;
use App\Entity\Location;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:seed', description: 'Add demo categories, places, members and reports')]
class SeedCommand extends Command
{
    public function __construct(private EntityManagerInterface $em, private UserPasswordHasherInterface $hasher)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('password', InputArgument::REQUIRED, 'Password for the demo members');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $password = (string) $input->getArgument('password');
        if (strlen($password) < 8) {
            $output->writeln('<error>Use at least 8 characters.</error>');

            return Command::FAILURE;
        }

        $categories = [];
        foreach (['Phones', 'Keys', 'Wallets', 'Documents', 'Bags', 'Other'] as $name) {
            $categories[$name] = $this->findOrCreate(Category::class, $name);
        }
        $locations = [];
        foreach (['Library', 'Cafeteria', 'Classroom', 'Parking', 'Other'] as $name) {
            $locations[$name] = $this->findOrCreate(Location::class, $name);
        }

        $members = [];
        foreach (['demo1@example.com' => 'Demo One', 'demo2@example.com' => 'Demo Two'] as $email => $name) {
            $user = $this->em->getRepository(User::class)->findOneBy(['email' => $email]);
            if (!$user) {
                $user = (new User())->setEmail($email)->setFullName($name)->setRoles(['ROLE_USER']);
                $user->setPassword($this->hasher->hashPassword($user, $password));
                $this->em->persist($user);
            }
            $members[] = $user;
        }

        $reports = [
            ['Black wallet', 'found', 'Wallets', 'Library'],
            ['Set of keys', 'lost', 'Keys', 'Parking'],
            ['Blue backpack', 'found', 'Bags', 'Cafeteria'],
            ['Student card', 'lost', 'Documents', 'Classroom'],
        ];
        foreach ($reports as $i => [$title, $status, $category, $location]) {
            if ($this->em->getRepository(Item::class)->findOneBy(['title' => $title])) {
                continue;
            }
            $owner = $members[$i % 2];
            $item = (new Item())->setOwner($owner)->setTitle($title)->setDescription('Demo report: '.$title.'.')
                ->setStatus($status)->setEventDate(new \DateTime('-'.($i + 1).' days'))
                ->setContactName($owner->getFullName())->setContactEmail($owner->getEmail())
                ->setCategory($categories[$category])->setLocation($locations[$location]);
            $item->setReviewStatus(Item::REVIEW_APPROVED);
            $this->em->persist($item);
        }

        $this->em->flush();
        $output->writeln('Demo data is ready: demo1@example.com and demo2@example.com.');

        return Command::SUCCESS;
    }

    private function findOrCreate(string $class, string $name): object
    {
        $entity = $this->em->getRepository($class)->findOneBy(['name' => $name]);
        if (!$entity) {
            $entity = (new $class())->setName($name);
            $this->em->persist($entity);
        }

        return $entity;
    }
}
