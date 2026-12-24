<?php

namespace App\Tests\Security;

use App\Entity\Category;
use App\Entity\Item;
use App\Entity\Location;
use App\Tests\AppTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class UploadTest extends AppTestCase
{
    public function testPhpFileDisguisedAsAPhotoIsRefused(): void
    {
        $category = (new Category())->setName('Keys');
        $location = (new Location())->setName('Hall');
        $this->save($category, $location);
        $this->client->loginUser($this->user());

        $path = tempnam(sys_get_temp_dir(), 'shell');
        file_put_contents($path, '<?php system($_GET["c"]); ?>');

        $crawler = $this->client->request('GET', '/report');
        $form = $crawler->filter('form[name="item"]')->form([
            'item[status]' => 'lost',
            'item[title]' => 'My keys',
            'item[description]' => 'Three keys',
            'item[category]' => (string) $category->getId(),
            'item[location]' => (string) $location->getId(),
            'item[eventDate]' => date('Y-m-d'),
        ]);
        $values = $form->getPhpValues();
        $this->client->request('POST', '/report', $values, ['item' => [
            'photoFile' => new UploadedFile($path, 'photo.jpg', 'image/jpeg', null, true),
        ]]);

        self::assertSelectorTextContains('body', 'Upload a JPG, PNG or WEBP image.');
        self::assertSame(0, $this->count_(Item::class));
        unlink($path);
    }

    public function testCsvExportNeutralisesFormulas(): void
    {
        $this->item($this->user(), '=HYPERLINK("http://evil")');
        $this->client->loginUser($this->admin());
        $this->client->request('GET', '/admin/export/items.csv');

        self::assertStringContainsString("'=HYPERLINK", $this->client->getInternalResponse()->getContent());
    }
}
