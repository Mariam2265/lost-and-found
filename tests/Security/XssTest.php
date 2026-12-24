<?php

namespace App\Tests\Security;

use App\Tests\AppTestCase;

class XssTest extends AppTestCase
{
    private const PAYLOAD = '<script>alert("xss")</script>';

    public function testStoredScriptInAReportIsEscaped(): void
    {
        $owner = $this->user();
        $item = $this->item($owner, self::PAYLOAD);
        $item->setDescription('<img src=x onerror=alert(1)>');
        $this->save($item);
        $this->client->loginUser($owner);

        foreach (['/items', '/items/' . $item->getId(), '/my-reports', '/my-reports/' . $item->getId() . '/poster'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful();
            $html = $this->client->getResponse()->getContent();
            self::assertStringNotContainsString(self::PAYLOAD, $html, $url);
            self::assertStringNotContainsString('<img src=x', $html, $url);
        }
    }

    public function testScriptInAClaimIsEscapedForTheAdmin(): void
    {
        $item = $this->item($this->user());
        $claim = $this->claim($item, $this->user('b@test.tn'), self::PAYLOAD);
        $this->client->loginUser($this->admin());

        foreach (['/admin', '/admin/claim', '/admin/claim/' . $claim->getId()] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful();
            self::assertStringNotContainsString(self::PAYLOAD, $this->client->getResponse()->getContent(), $url);
        }
    }

    public function testScriptInTheSearchFieldIsEscaped(): void
    {
        $this->client->loginUser($this->user());
        $this->client->request('GET', '/items', ['q' => '"><script>alert("xss")</script>']);

        self::assertStringNotContainsString('<script>alert', $this->client->getResponse()->getContent());
    }

    public function testSecurityHeaders(): void
    {
        $this->client->request('GET', '/login');

        self::assertResponseHeaderSame('X-Content-Type-Options', 'nosniff');
        self::assertResponseHeaderSame('X-Frame-Options', 'DENY');
        self::assertResponseHasHeader('Content-Security-Policy');
    }
}
