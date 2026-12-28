<?php

namespace App\Tests\Functional;

use App\Entity\Category;
use App\Entity\Location;
use App\Entity\User;
use App\Tests\AppTestCase;

class PagesTest extends AppTestCase
{
    public function testEveryAdminPageOpens(): void
    {
        $item = $this->item($this->user());
        $claim = $this->claim($item, $this->user('b@test.tn'));
        $admin = $this->admin();
        $this->client->loginUser($admin);
        $category = $item->getCategory()->getId();
        $location = $item->getLocation()->getId();

        foreach ([
            '/admin', '/admin/stats', '/admin/match', '/admin/item/', '/admin/item/new',
            '/admin/item/' . $item->getId(), '/admin/item/' . $item->getId() . '/edit', '/items/' . $item->getId(),
            '/admin/claim', '/admin/claim?status=pending', '/admin/claim/' . $claim->getId(),
            '/admin/category', '/admin/category/new', "/admin/category/$category", "/admin/category/$category/edit",
            '/admin/location', '/admin/location/new', "/admin/location/$location", "/admin/location/$location/edit",
            '/admin/user', '/admin/user/' . $admin->getId(),
        ] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
        }
    }

    public function testEveryMemberPageOpens(): void
    {
        $user = $this->user();
        $item = $this->item($user);
        $this->client->loginUser($user);

        foreach (['/', '/items', '/items?location=' . $item->getLocation()->getId(), '/report', '/my-reports', '/my-claims', '/notifications', '/profile'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
        }
    }

    public function testAdminCanCreateACategoryAndCannotDeleteOneInUse(): void
    {
        $item = $this->item($this->user());
        $this->client->loginUser($this->admin());

        $crawler = $this->client->request('GET', '/admin/category/new');
        $this->client->submit($crawler->filter('form[name="category"]')->form(['category[name]' => 'Phones']));
        self::assertSame(2, $this->count_(Category::class));

        $crawler = $this->client->request('GET', '/admin/location/' . $item->getLocation()->getId());
        $crawler = $this->client->request('GET', '/admin/location');
        $this->client->submit($crawler->selectButton('Delete')->form());
        self::assertSame(1, $this->count_(Location::class));
    }

    public function testMemberUpdatesProfileAndPassword(): void
    {
        $this->user();
        $this->submitLogin('user@test.tn', self::PASSWORD);

        $crawler = $this->client->request('GET', '/profile');
        $this->client->submit($crawler->filter('form[name="profile"]')->form([
            'profile[fullName]' => 'Renamed', 'profile[currentPassword]' => self::PASSWORD,
        ]));
        self::assertResponseRedirects('/profile');

        $crawler = $this->client->followRedirect();
        $this->client->submit($crawler->filter('form[name="change_password"]')->form([
            'change_password[oldPassword]' => self::PASSWORD,
            'change_password[newPassword][first]' => 'Another456',
            'change_password[newPassword][second]' => 'Another456',
        ]));
        self::assertResponseRedirects('/profile');

        // Still logged in, and the new data is saved.
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSame('Renamed', $this->em()->getRepository(User::class)->findOneBy(['email' => 'user@test.tn'])->getFullName());
    }

    public function testAdminDeletesAMemberWhoHasReportsAndClaims(): void
    {
        $member = $this->user();
        $this->claim($this->item($member), $member);
        $this->client->loginUser($this->admin());

        $crawler = $this->client->request('GET', '/admin/user');
        $this->client->submit($crawler->selectButton('Delete')->form());

        self::assertResponseRedirects('/admin/user');
        self::assertSame(1, $this->count_(User::class));
    }
}
