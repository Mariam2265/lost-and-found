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

class SecurityTest extends WebTestCase
{
    private const PAYLOAD = '<script>alert("xss")</script>';

    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private User $member;
    private User $owner;
    private Item $item;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        static::getContainer()->get('cache.rate_limiter')->clear();

        // Fresh tables in the separate test database (its name ends with _test).
        $tool = new SchemaTool($this->em);
        $classes = $this->em->getMetadataFactory()->getAllMetadata();
        $tool->dropSchema($classes);
        $tool->createSchema($classes);

        $this->member = $this->user('member@test.tn');
        $this->owner = $this->user('owner@test.tn');
        $category = (new Category())->setName('Phones');
        $location = (new Location())->setName('Library');
        $this->item = (new Item())->setOwner($this->owner)->setTitle(self::PAYLOAD)->setDescription(self::PAYLOAD)
            ->setStatus('found')->setEventDate(new \DateTime('yesterday'))->setContactName('Owner')
            ->setContactEmail('owner@test.tn')->setCategory($category)->setLocation($location);
        $this->item->setReviewStatus(Item::REVIEW_APPROVED);
        foreach ([$category, $location, $this->item] as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();
    }

    private function user(string $email): User
    {
        $user = new User();
        $user->setEmail($email)->setFullName('Test')->setPassword(password_hash('Password1', PASSWORD_BCRYPT, ['cost' => 4]));
        $this->em->persist($user);

        return $user;
    }

    public function testXssIsEscaped(): void
    {
        $this->client->request('GET', '/items/'.$this->item->getId());

        $this->assertResponseIsSuccessful();
        $html = $this->client->getResponse()->getContent();
        $this->assertStringNotContainsString(self::PAYLOAD, $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function testSqlInjectionInSearchReturnsNothing(): void
    {
        $this->client->request('GET', '/items', ['q' => "' OR '1'='1"]);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'No items match');
    }

    public function testSqlInjectionCannotLogIn(): void
    {
        $this->client->request('GET', '/login');
        $this->client->submitForm('Sign in', ['_username' => "' OR 1=1 --", '_password' => 'x']);
        $this->client->followRedirect();

        $this->client->request('GET', '/profile');
        $this->assertResponseRedirects();
    }

    public function testCsrfProtectsActions(): void
    {
        $this->client->loginUser($this->member);
        $claim = $this->claim();

        $this->client->request('POST', '/my-claims/'.$claim->getId().'/cancel', ['_token' => 'forged']);
        $this->assertResponseStatusCodeSame(403);
    }

    public function testCsrfProtectsForms(): void
    {
        $this->client->loginUser($this->member);
        $this->client->request('POST', '/c/'.$this->item->getId(), ['public_claim' => [
            'claimantName' => 'Test', 'message' => 'A message without any token',
        ]]);

        $this->assertSame(0, $this->em->getRepository(Claim::class)->count([]));
    }

    public function testLoginRateLimiter(): void
    {
        for ($i = 0; $i < 6; ++$i) {
            $this->client->request('GET', '/login');
            $this->client->submitForm('Sign in', ['_username' => 'member@test.tn', '_password' => 'wrong']);
        }
        $this->client->followRedirect();

        $this->assertSelectorTextContains('body', 'Too many failed login attempts');
    }

    public function testRegistrationRateLimiter(): void
    {
        for ($i = 0; $i < 6; ++$i) {
            $this->client->request('GET', '/register');
            $this->client->submitForm('Register', ['registration[fullName]' => '']);
        }

        $this->assertResponseStatusCodeSame(429);
    }

    public function testWeakPasswordIsRefused(): void
    {
        $this->client->request('GET', '/register');
        $this->client->submitForm('Register', [
            'registration[fullName]' => 'New', 'registration[email]' => 'new@test.tn',
            'registration[plainPassword][first]' => 'abcdefgh', 'registration[plainPassword][second]' => 'abcdefgh',
        ]);

        $this->assertNull($this->em->getRepository(User::class)->findOneBy(['email' => 'new@test.tn']));
    }

    public function testAdminAreaIsProtected(): void
    {
        $this->client->loginUser($this->member);
        foreach (['/admin', '/admin/users', '/admin/claim', '/admin/category'] as $url) {
            $this->client->request('GET', $url);
            $this->assertResponseStatusCodeSame(403, $url);
        }
    }

    public function testUserCannotEditSomeoneElsesClaim(): void
    {
        $claim = $this->claim();
        $this->client->loginUser($this->owner);
        $this->client->request('GET', '/my-claims/'.$claim->getId().'/edit');

        $this->assertResponseStatusCodeSame(403);
    }

    public function testUserCanSendAClaim(): void
    {
        $this->client->loginUser($this->member);
        $this->client->request('GET', '/c/'.$this->item->getId());
        $this->client->submitForm('This is mine: send my claim', ['public_claim[message]' => 'It has a blue sticker on it.']);

        $this->assertResponseRedirects();
        $this->assertSame(1, $this->em->getRepository(Claim::class)->count(['claimantEmail' => 'member@test.tn']));
    }

    public function testUploadRefusesPhpFile(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'x').'.php';
        file_put_contents($file, '<?php echo 1;');
        $this->client->loginUser($this->member);
        $crawler = $this->client->request('GET', '/report');
        $form = $crawler->filter('form')->form();
        $form['item[photoFile]']->upload($file);
        $this->client->submit($form);

        $this->assertSelectorTextContains('body', 'Upload a JPG, PNG or WEBP image.');
        unlink($file);
    }

    public function testSecurityHeaders(): void
    {
        $this->client->request('GET', '/login');

        $this->assertResponseHeaderSame('X-Frame-Options', 'DENY');
        $this->assertResponseHeaderSame('X-Content-Type-Options', 'nosniff');
    }

    private function claim(): Claim
    {
        $claim = (new Claim())->setItem($this->item)->setClaimant($this->member)->setClaimantName('Test')
            ->setClaimantEmail('member@test.tn')->setMessage('A long enough message');
        $this->em->persist($claim);
        $this->em->flush();

        return $claim;
    }
}
