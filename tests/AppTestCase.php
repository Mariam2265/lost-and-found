<?php

namespace App\Tests;

use App\Entity\Category;
use App\Entity\Claim;
use App\Entity\Item;
use App\Entity\Location;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** Every test starts with an empty "_test" database: your real data is not touched. */
abstract class AppTestCase extends WebTestCase
{
    protected const PASSWORD = 'Secret123';

    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();

        $tool = new SchemaTool($this->em());
        $tool->dropDatabase();
        $tool->createSchema($this->em()->getMetadataFactory()->getAllMetadata());

        // Reset the rate limiter counters between tests.
        static::getContainer()->get('cache.rate_limiter')->clear();
    }

    protected function em(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }

    protected function save(object ...$entities): void
    {
        foreach ($entities as $entity) {
            $this->em()->persist($entity);
        }
        $this->em()->flush();
    }

    protected function user(string $email = 'user@test.tn', array $roles = ['ROLE_USER']): User
    {
        $user = (new User())->setEmail($email)->setFullName('Test User')->setRoles($roles);
        $user->setPassword(static::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($user, self::PASSWORD));
        $this->save($user);

        return $user;
    }

    protected function admin(): User
    {
        return $this->user('admin@test.tn', ['ROLE_ADMIN']);
    }

    protected function item(User $owner, string $title = 'Black wallet'): Item
    {
        $category = (new Category())->setName('Wallet');
        $location = (new Location())->setName('Library');
        $item = (new Item())
            ->setTitle($title)->setDescription('Leather, two cards inside')->setStatus('found')
            ->setEventDate(new \DateTime('yesterday'))
            ->setContactName('Owner')->setContactEmail($owner->getEmail())
            ->setCategory($category)->setLocation($location)
            ->setOwner($owner)->setReviewStatus(Item::REVIEW_APPROVED);
        $this->save($category, $location, $item);

        return $item;
    }

    protected function claim(Item $item, User $claimant, string $message = 'It has a blue sticker inside'): Claim
    {
        $claim = (new Claim())->setItem($item)->setClaimant($claimant)
            ->setClaimantName('Claimant')->setClaimantEmail($claimant->getEmail())->setMessage($message);
        $this->save($claim);

        return $claim;
    }

    protected function submitLogin(string $email, string $password): Crawler
    {
        $crawler = $this->client->request('GET', '/login');
        $this->client->submit($crawler->selectButton('Sign in')->form(['_username' => $email, '_password' => $password]));

        return $this->client->followRedirect();
    }

    /** Submits the claim form of an item page, like a browser does. */
    protected function sendClaim(Item $item, string $message = 'It has a blue sticker inside'): void
    {
        $crawler = $this->client->request('GET', '/c/' . $item->getId());
        $this->client->submit($crawler->filter('form[name="public_claim"]')->form(['public_claim[message]' => $message]));
    }

    protected function count_(string $class): int
    {
        return $this->em()->getRepository($class)->count([]);
    }
}
