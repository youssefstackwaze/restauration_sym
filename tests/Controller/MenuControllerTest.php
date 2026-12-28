<?php

namespace App\Tests\Controller;

use App\Entity\Categorie;
use App\Entity\Plat;
use App\Repository\CategorieRepository;
use App\Repository\PlatRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Les repositories sont simulés : ces tests n'ont pas besoin de base de données.
 */
class MenuControllerTest extends WebTestCase
{
    public function testLeMenuAfficheLesPlatsParCategorie(): void
    {
        $client = static::createClient();
        $this->simulerCategories([$this->creerPlat()->getCategorie()]);

        $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.categorie h2', 'Desserts');
        self::assertSelectorTextContains('.plat h3', 'Tarte <maison>');
        self::assertSelectorTextContains('.plat .prix', '7,50');
        self::assertSelectorTextContains('.plat .badge', 'Indisponible');
        self::assertSelectorExists('.plat a[href="/plats/12"]');
    }

    public function testLeMenuVideAfficheUnMessage(): void
    {
        $client = static::createClient();
        $this->simulerCategories([]);

        $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main', 'Aucun plat au menu');
    }

    public function testLaFicheAfficheLePlat(): void
    {
        $client = static::createClient();
        $this->simulerPlat($this->creerPlat());

        $client->request('GET', '/plats/12');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Tarte <maison>');
        self::assertSelectorTextContains('.fiche-description', 'Aux pommes');
        self::assertSelectorExists('.fiche-image[src="/images/tarte.jpg"]');
        self::assertSelectorExists('a.retour[href="/#categorie-3"]');
    }

    public function testUnPlatInconnuRenvoieUne404(): void
    {
        $client = static::createClient();
        $this->simulerPlat(null);

        $client->request('GET', '/plats/999');

        self::assertResponseStatusCodeSame(404);
    }

    /** @param Categorie[] $categories */
    private function simulerCategories(array $categories): void
    {
        $repository = $this->createStub(CategorieRepository::class);
        $repository->method('findAvecPlats')->willReturn($categories);
        static::getContainer()->set(CategorieRepository::class, $repository);
    }

    private function simulerPlat(?Plat $plat): void
    {
        $repository = $this->createStub(PlatRepository::class);
        $repository->method('find')->willReturn($plat);
        static::getContainer()->set(PlatRepository::class, $repository);
    }

    private function creerPlat(): Plat
    {
        $categorie = (new Categorie())->setNom('Desserts');
        $plat = (new Plat())
            ->setNom('Tarte <maison>')
            ->setDescription('Aux pommes')
            ->setPrix('7.50')
            ->setImage('images/tarte.jpg')
            ->setDisponible(false);
        $categorie->addPlat($plat);

        new \ReflectionProperty(Categorie::class, 'id')->setValue($categorie, 3);
        new \ReflectionProperty(Plat::class, 'id')->setValue($plat, 12);

        return $plat;
    }
}
