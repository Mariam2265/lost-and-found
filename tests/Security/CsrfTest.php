<?php

namespace App\Tests\Security;

use App\Entity\Claim;
use App\Entity\Item;
use App\Tests\AppTestCase;

class CsrfTest extends AppTestCase
{
    public function testLoginWithoutTokenFails(): void
    {
        $this->user();
        $this->client->request('POST', '/login', ['_username' => 'user@test.tn', '_password' => self::PASSWORD]);
        $this->client->request('GET', '/my-reports');

        self::assertResponseRedirects();
    }

    public function testClaimFormWithoutTokenSavesNothing(): void
    {
        $item = $this->item($this->user());
        $this->client->loginUser($this->user('b@test.tn'));

        $this->client->request('POST', '/c/' . $item->getId(), ['public_claim' => [
            'claimantName' => 'Attacker', 'claimantEmail' => 'a@evil.tn', 'message' => 'Forged cross-site request',
        ]]);

        self::assertSame(0, $this->count_(Claim::class));
    }

    public function testAdminDecisionAndDeleteNeedAToken(): void
    {
        $item = $this->item($this->user());
        $claim = $this->claim($item, $this->user('b@test.tn'));
        $this->client->loginUser($this->admin());

        $this->client->request('POST', '/admin/claim/' . $claim->getId() . '/approve', ['_token' => 'forged']);
        self::assertResponseStatusCodeSame(403);

        $this->client->request('POST', '/admin/item/' . $item->getId(), ['_token' => 'forged']);
        self::assertSame(1, $this->count_(Item::class));
    }
}
