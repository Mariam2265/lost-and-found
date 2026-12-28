<?php

namespace App\Tests\Security;

use App\Entity\Claim;
use App\Entity\User;
use App\Tests\AppTestCase;

class AccessControlTest extends AppTestCase
{
    private const ADMIN_PAGES = ['/admin', '/admin/stats', '/admin/item/', '/admin/claim', '/admin/category', '/admin/location', '/admin/user', '/admin/match', '/admin/export/items.csv'];

    public function testVisitorIsSentToTheLoginPage(): void
    {
        foreach ([...self::ADMIN_PAGES, '/profile', '/my-claims', '/my-reports', '/notifications', '/report'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseRedirects('http://localhost/login', null, $url);
        }
    }

    public function testMemberCannotOpenTheAdminArea(): void
    {
        $this->client->loginUser($this->user());

        foreach (self::ADMIN_PAGES as $url) {
            $this->client->request('GET', $url);
            self::assertResponseStatusCodeSame(403, $url);
        }
    }

    public function testMemberCannotTouchSomeoneElsesData(): void
    {
        $owner = $this->user();
        $item = $this->item($owner);
        $claim = $this->claim($item, $this->user('b@test.tn'));
        $this->client->loginUser($this->user('intruder@test.tn'));

        $this->client->request('GET', '/my-reports/' . $item->getId() . '/edit');
        self::assertResponseStatusCodeSame(403);

        $this->client->request('POST', '/my-claims/' . $claim->getId() . '/cancel');
        self::assertResponseStatusCodeSame(403);
        self::assertSame(1, $this->count_(Claim::class));
    }

    public function testRegistrationCannotCreateAnAdminAndRefusesWeakPasswords(): void
    {
        $crawler = $this->client->request('GET', '/register');
        $form = $crawler->filter('form[name="registration"]')->form([
            'registration[fullName]' => 'New Member',
            'registration[email]' => 'new@test.tn',
            'registration[plainPassword][first]' => 'abc123',
            'registration[plainPassword][second]' => 'abc123',
        ]);
        $this->client->submit($form);
        self::assertSame(0, $this->count_(User::class));

        $values = $form->getPhpValues();
        $values['registration']['plainPassword'] = ['first' => self::PASSWORD, 'second' => self::PASSWORD];
        $values['registration']['roles'] = ['ROLE_ADMIN'];
        $this->client->request('POST', '/register', $values);

        // The extra "roles" field makes the form invalid: no account at all.
        self::assertSame(0, $this->count_(User::class));
    }
}
