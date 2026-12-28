<?php

namespace App\Tests\Security;

use App\Entity\Claim;
use App\Tests\AppTestCase;

class RateLimiterTest extends AppTestCase
{
    public function testLoginIsBlockedAfterFiveFailures(): void
    {
        $this->user();
        for ($i = 0; $i < 5; ++$i) {
            $this->submitLogin('user@test.tn', 'wrong-password');
        }

        // Even the right password is now refused.
        $this->submitLogin('user@test.tn', self::PASSWORD);
        self::assertSelectorTextContains('.alert-danger', 'Too many failed login attempts');
    }

    public function testSixthClaimInAnHourIsRefused(): void
    {
        $owner = $this->user();
        $items = [];
        for ($i = 0; $i < 6; ++$i) {
            $items[] = $this->item($owner, 'Item ' . $i)->getId();
        }
        $this->client->loginUser($this->user('b@test.tn'));

        foreach ($items as $index => $id) {
            $crawler = $this->client->request('GET', '/c/' . $id);
            $this->client->submit($crawler->filter('form[name="public_claim"]')->form([
                'public_claim[message]' => 'This item is mine, I swear',
            ]));
            self::assertResponseStatusCodeSame($index < 5 ? 302 : 429);
        }

        self::assertSame(5, $this->count_(Claim::class));
    }
}
