<?php

namespace App\Tests\Functional;

use App\Entity\Category;
use App\Tests\AppTestCase;

class BrowsingTest extends AppTestCase
{
    public function testVisitorCanBrowseAndOpenAPost(): void
    {
        $item = $this->item($this->user());

        $this->client->request('GET', '/items');
        self::assertResponseIsSuccessful();
        $this->client->request('GET', '/items/'.$item->getId());
        self::assertResponseIsSuccessful();
    }

    public function testAdminListsArePaginated(): void
    {
        for ($i = 1; $i <= 12; ++$i) {
            $this->save((new Category())->setName('Category '.$i));
        }
        $this->client->loginUser($this->admin());

        $this->client->request('GET', '/admin/category');
        self::assertSelectorCount(10, 'tbody tr');
        $this->client->request('GET', '/admin/category?page=2');
        self::assertSelectorCount(2, 'tbody tr');
    }
}
