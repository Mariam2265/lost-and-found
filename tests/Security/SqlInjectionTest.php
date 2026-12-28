<?php

namespace App\Tests\Security;

use App\Tests\AppTestCase;

class SqlInjectionTest extends AppTestCase
{
    public function testSearchTreatsSqlAsPlainText(): void
    {
        $user = $this->user();
        $this->item($user);
        $this->client->loginUser($user);

        foreach (["' OR '1'='1", "'; DROP TABLE item; --", '" UNION SELECT password FROM user --'] as $payload) {
            $this->client->request('GET', '/items', ['q' => $payload]);
            self::assertResponseIsSuccessful();
            self::assertSelectorTextContains('body', '0 results');
        }

        $this->client->request('GET', '/items');
        self::assertSelectorTextContains('body', '1 result');
    }

    public function testLoginCannotBeBypassed(): void
    {
        $this->user();
        $this->submitLogin('user@test.tn', "' OR '1'='1");

        self::assertSelectorExists('.alert-danger');
    }
}
