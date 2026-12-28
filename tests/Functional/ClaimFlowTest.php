<?php

namespace App\Tests\Functional;

use App\Entity\Claim;
use App\Entity\Notification;
use App\Tests\AppTestCase;

class ClaimFlowTest extends AppTestCase
{
    public function testPostShowsTheQrCodeAndTheMemberCanClaim(): void
    {
        $item = $this->item($this->user());
        $this->client->loginUser($this->user('b@test.tn'));

        $this->client->request('GET', '/items/' . $item->getId());
        self::assertSelectorExists('img[src^="data:image/svg+xml"]');

        $this->sendClaim($item);
        self::assertResponseRedirects('/my-claims');
        $this->client->followRedirect();
        self::assertSelectorTextContains('table', 'Black wallet');

        // A second pending claim for the same item is not offered.
        $this->client->request('GET', '/c/' . $item->getId());
        self::assertSelectorNotExists('form[name="public_claim"]');
    }

    public function testAdminReviewsClaimsButCannotCreateOrEditThem(): void
    {
        $item = $this->item($this->user());
        $first = $this->claim($item, $this->user('b@test.tn'));
        $second = $this->claim($item, $this->user('c@test.tn'));
        $firstId = $first->getId();
        $secondId = $second->getId();
        $this->client->loginUser($this->admin());

        foreach (['/admin/claim/new', '/admin/claim/' . $firstId . '/edit'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseStatusCodeSame(404, $url);
        }

        $crawler = $this->client->request('GET', '/admin/claim/' . $firstId);
        $this->client->submit($crawler->selectButton('Approve')->form());

        $claims = $this->em()->getRepository(Claim::class);
        self::assertSame('approved', $claims->find($firstId)->getStatus());
        self::assertSame('rejected', $claims->find($secondId)->getStatus());
        self::assertTrue($claims->find($firstId)->getItem()->isResolved());
        self::assertSame(3, $this->count_(Notification::class));
    }
}
