<?php

namespace App\Command;

use App\Entity\Category;
use App\Entity\Location;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:seed', description: 'Add the default categories and places')]
class SeedCommand extends Command
{
    public function __construct(private EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $data = [
            Category::class => ['Phones', 'Keys', 'Wallets', 'Documents', 'Bags', 'Other'],
            Location::class => ['Library', 'Cafeteria', 'Classroom', 'Parking', 'Other'],
        ];
        foreach ($data as $class => $names) {
            foreach ($names as $name) {
                if (!$this->em->getRepository($class)->findOneBy(['name' => $name])) {
                    $this->em->persist((new $class())->setName($name));
                }
            }
        }
        $this->em->flush();
        $output->writeln('Categories and places are ready.');

        return Command::SUCCESS;
    }
}
