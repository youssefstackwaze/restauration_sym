<?php

namespace App\Tests\Controller;

use App\Entity\Categorie;
use App\Entity\Commande;
use App\Entity\LigneCommande;
use App\Entity\Plat;
use App\Entity\Reservation;
use App\Entity\User;
use App\Enum\StatutReservation;
use App\Service\PreparateurCommande;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Parcours complets sur la base de test, vidée avant chaque test.
 * À préparer une fois :
 *   php bin/console doctrine:database:create --env=test
 *   php bin/console doctrine:migrations:migrate --env=test --no-interaction.
 */
class ParcoursTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private int $platId;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);

        // Sécurité : ne jamais vider une autre base que celle de test.
        self::assertStringContainsString('_test', $this->em->getConnection()->getDatabase());
        $this->em->getConnection()->executeStatement('TRUNCATE reservation, ligne_commande, commande, plat, categorie, "user" RESTART IDENTITY CASCADE');

        $categorie = (new Categorie())->setNom('Desserts');
        $plat = (new Plat())->setNom('Tarte')->setPrix('7.50')->setDisponible(true)->setCategorie($categorie);
        $this->em->persist($categorie);
        $this->em->persist($plat);
        $this->creerUtilisateur('client@example.com');
        $this->creerUtilisateur('autre@example.com');
        $this->creerUtilisateur('admin@example.com', ['ROLE_ADMIN']);
        $this->em->flush();
        $this->platId = $plat->getId();
        $this->em->clear();
    }

    public function testUnVisiteurSInscritPuisCommande(): void
    {
        $this->client->followRedirects();
        $this->client->request('GET', '/');
        $this->client->submitForm('Ajouter');
        self::assertSelectorTextContains('.site-header', 'Panier (1)');

        $this->client->request('GET', '/panier');
        $this->client->submitForm('Mettre à jour', ['quantite' => 3]);
        self::assertSelectorTextContains('.total', '22,50');

        $this->client->clickLink('Se connecter pour commander');
        self::assertSelectorTextContains('h1', 'Connexion');
        $this->client->clickLink('Créer un compte');
        $this->client->submitForm('Créer mon compte', [
            'inscription[prenom]' => 'Alex',
            'inscription[nom]' => 'Martin',
            'inscription[email]' => 'alex@example.com',
            'inscription[plainPassword][first]' => 'motdepasse',
            'inscription[plainPassword][second]' => 'motdepasse',
        ]);

        // L'inscription connecte, puis ramène à la commande en cours.
        self::assertSelectorTextContains('h1', 'Confirmer la commande');
        $this->client->submitForm('Confirmer la commande');
        self::assertSelectorTextContains('h1', 'Commande CMD-');
        self::assertSelectorTextContains('.site-header', 'Panier (0)');

        $commande = $this->em->getRepository(Commande::class)->findOneBy([]);
        self::assertSame('22.50', $commande->getTotal());
        self::assertSame('en_attente', $commande->getStatus());
        self::assertSame('alex@example.com', $commande->getClient()->getEmail());

        $this->client->request('GET', '/compte/commandes');
        self::assertSelectorTextContains('main', $commande->getReference());
    }

    public function testUneInscriptionInvalideAfficheLesErreurs(): void
    {
        $this->client->request('GET', '/inscription');
        $this->client->submitForm('Créer mon compte', [
            'inscription[email]' => 'client@example.com',
            'inscription[plainPassword][first]' => 'court',
            'inscription[plainPassword][second]' => 'court',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('main', 'Cet email est déjà utilisé.');
        self::assertSelectorTextContains('main', 'au moins 8 caractères');
        self::assertSelectorTextContains('main', 'Cette valeur ne doit pas être vide.');
    }

    public function testConnexionEtDeconnexion(): void
    {
        $this->client->followRedirects();
        $this->client->request('GET', '/connexion');
        $this->client->submitForm('Se connecter', ['_username' => 'client@example.com', '_password' => 'faux']);
        self::assertSelectorTextContains('.flash--error', 'Identifiants invalides.');

        $this->client->submitForm('Se connecter', ['_username' => 'client@example.com', '_password' => 'motdepasse']);
        self::assertSelectorTextContains('.site-header', 'Mes commandes');

        $this->client->submitForm('Se déconnecter');
        self::assertSelectorTextContains('.site-header', 'Se connecter');
    }

    public function testLeClientModifieSonCompte(): void
    {
        $this->connecter('client@example.com');
        $this->client->followRedirects();
        $this->client->request('GET', '/compte');
        $this->client->submitForm('Enregistrer', ['coordonnees[prenom]' => 'Camille']);
        self::assertInputValueSame('coordonnees[prenom]', 'Camille');

        $this->client->clickLink('Changer de mot de passe');
        $this->client->submitForm('Changer le mot de passe', [
            'changement_mot_de_passe[actuel]' => 'faux',
            'changement_mot_de_passe[nouveau][first]' => 'nouveaumotdepasse',
            'changement_mot_de_passe[nouveau][second]' => 'nouveaumotdepasse',
        ]);
        self::assertResponseStatusCodeSame(422);

        $this->client->submitForm('Changer le mot de passe', [
            'changement_mot_de_passe[actuel]' => 'motdepasse',
            'changement_mot_de_passe[nouveau][first]' => 'nouveaumotdepasse',
            'changement_mot_de_passe[nouveau][second]' => 'nouveaumotdepasse',
        ]);
        self::assertSelectorTextContains('.flash--success', 'mot de passe est modifié');
        $this->client->request('GET', '/compte');
        self::assertSelectorTextContains('h1', 'Mon compte');
    }

    public function testUnClientNeVoitPasLaCommandeDUnAutre(): void
    {
        $id = $this->creerCommande('client@example.com');

        $this->connecter('client@example.com');
        $this->client->request('GET', '/compte/commandes/'.$id);
        self::assertResponseIsSuccessful();

        $this->connecter('autre@example.com');
        $this->client->request('GET', '/compte/commandes/'.$id);
        self::assertResponseStatusCodeSame(404);
    }

    public function testUnPlatDevenuIndisponibleBloqueLaCommande(): void
    {
        $this->connecter('client@example.com');
        $this->client->followRedirects();
        $this->client->request('GET', '/');
        $this->client->submitForm('Ajouter');
        $this->client->request('GET', '/commander');
        $this->em->getConnection()->executeStatement('UPDATE plat SET disponible = false');

        $this->client->submitForm('Confirmer la commande');

        self::assertSelectorTextContains('.flash--error', 'n\'est pas disponible');
        self::assertSelectorNotExists('a.bouton[href="/commander"]');
        self::assertSame(0, $this->em->getRepository(Commande::class)->count([]));
    }

    public function testLAdministrationEstReservee(): void
    {
        $this->client->request('GET', '/admin/plats');
        self::assertResponseRedirects('/connexion');

        $this->connecter('client@example.com');
        foreach (['/admin', '/admin/commandes', '/admin/plats', '/admin/categories', '/admin/clients', '/admin/reservations'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseStatusCodeSame(403);
        }
    }

    public function testLAdminGereLesPlatsEtCategories(): void
    {
        $this->connecter('admin@example.com');
        $this->client->followRedirects();

        $this->client->request('GET', '/admin/categories/nouvelle');
        $this->client->submitForm('Enregistrer', ['categorie[nom]' => 'Entrées']);
        self::assertSelectorTextContains('.flash--success', 'Catégorie enregistrée.');

        $this->client->request('GET', '/admin/plats/nouveau');
        $this->client->submitForm('Enregistrer', ['plat[nom]' => 'Soupe', 'plat[prix]' => '']);
        self::assertResponseStatusCodeSame(422);
        $this->client->submitForm('Enregistrer', ['plat[nom]' => 'Soupe', 'plat[prix]' => '8.5', 'plat[categorie]' => '2']);
        self::assertSelectorTextContains('.flash--success', 'Plat enregistré.');
        self::assertSelectorTextContains('main table', '8,50');

        $soupe = $this->em->getRepository(Plat::class)->findOneBy(['nom' => 'Soupe']);
        $this->client->request('GET', '/admin/plats/'.$soupe->getId());
        $this->client->submitForm('Enregistrer', ['plat[prix]' => '9', 'plat[disponible]' => false]);
        self::assertSelectorTextContains('main table', '9,00');

        $this->client->submitForm('Supprimer'); // Soupe, première par ordre alphabétique
        self::assertSelectorTextContains('.flash--success', 'Plat supprimé.');
        self::assertSelectorTextNotContains('main table', 'Soupe');
    }

    public function testLAdminEnvoieLaPhotoDUnPlat(): void
    {
        $public = static::getContainer()->getParameter('kernel.project_dir').'/public/';
        $jpeg = tempnam(sys_get_temp_dir(), 'photo');
        imagejpeg(imagecreatetruecolor(10, 10), $jpeg);
        $faux = tempnam(sys_get_temp_dir(), 'photo');
        file_put_contents($faux, '<?php echo 1;');
        $url = '/admin/plats/'.$this->platId;
        $image = fn (): ?string => $this->em->getConnection()->fetchOne('SELECT image FROM plat WHERE id = '.$this->platId);

        $this->connecter('admin@example.com');
        $this->client->followRedirects();

        // Un fichier qui n'est pas une image est refusé, quel que soit son nom.
        $this->client->request('GET', $url);
        $this->client->submitForm('Enregistrer', ['plat[photo]' => new UploadedFile($faux, 'photo.jpg', 'image/jpeg', test: true)]);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('main', 'Choisissez une image JPEG, PNG ou WebP.');
        self::assertNull($image());

        $envoyer = function () use ($jpeg, $url): void {
            $copie = $jpeg.'-copie';
            copy($jpeg, $copie);
            $this->client->request('GET', $url);
            $this->client->submitForm('Enregistrer', ['plat[photo]' => new UploadedFile($copie, 'photo.php', 'image/jpeg', test: true)]);
            self::assertSelectorTextContains('.flash--success', 'Plat enregistré.');
        };

        $envoyer();
        $premiere = $image();
        self::assertMatchesRegularExpression('#^uploads/plats/[0-9a-f]{32}\.jpg$#', $premiere);
        self::assertFileExists($public.$premiere);
        $this->client->request('GET', '/plats/'.$this->platId);
        self::assertSelectorExists('.fiche-image[src="/'.$premiere.'"]');

        // Elle apparaît aussi dans les listes du client et de l'admin.
        foreach (['/', '/admin/plats'] as $liste) {
            $this->client->request('GET', $liste);
            self::assertSelectorExists('main .plat-vignette[src="/'.$premiere.'"]');
        }

        // Enregistrer sans fichier garde la photo.
        $this->client->request('GET', $url);
        $this->client->submitForm('Enregistrer');
        self::assertSame($premiere, $image());

        // Remplacer la photo efface l'ancienne.
        $envoyer();
        $seconde = $image();
        self::assertNotSame($premiere, $seconde);
        self::assertFileDoesNotExist($public.$premiere);

        $this->client->request('GET', $url);
        $this->client->submitForm('Enregistrer', ['plat[supprimerPhoto]' => true]);
        self::assertNull($image());
        self::assertFileDoesNotExist($public.$seconde);

        // Supprimer le plat efface aussi sa photo.
        $envoyer();
        $troisieme = $image();
        $this->client->request('GET', '/admin/plats');
        $this->client->submitForm('Supprimer');
        self::assertFileDoesNotExist($public.$troisieme);

        unlink($jpeg);
        unlink($faux);
    }

    public function testUnPlatCommandeNePeutPasEtreSupprime(): void
    {
        $this->creerCommande('client@example.com');
        $this->connecter('admin@example.com');
        $this->client->followRedirects();

        $this->client->request('GET', '/admin/plats');
        $this->client->submitForm('Supprimer');

        self::assertSelectorTextContains('.flash--error', 'figure dans des commandes');
        self::assertSelectorTextContains('main table', 'Tarte');
    }

    public function testLAdminSuitLesCommandesEtLesChiffres(): void
    {
        $id = $this->creerCommande('client@example.com');
        $this->creerCommande('autre@example.com');
        $this->connecter('admin@example.com');
        $this->client->followRedirects();

        $this->client->request('GET', '/admin/commandes/'.$id);
        $this->client->submitForm('Changer le statut', ['commande[status]' => 'annulee']);
        self::assertSelectorTextContains('.flash--success', 'statut est à jour');

        $crawler = $this->client->request('GET', '/admin/commandes?statut=annulee');
        self::assertCount(1, $crawler->filter('tbody tr'));

        $this->client->request('GET', '/admin');
        $chiffres = $this->client->getCrawler()->filter('.chiffres dd')->each(static fn ($dd) => $dd->text());
        self::assertStringStartsWith('7,50', $chiffres[0]);
        self::assertStringStartsWith('7,50', $chiffres[1]);
        self::assertSame(['2', '3'], \array_slice($chiffres, 2));

        $this->client->request('GET', '/admin/clients');
        self::assertSelectorTextContains('main table', 'autre@example.com');
    }

    public function testLeVisiteurFiltreLeMenu(): void
    {
        $plats = (new Categorie())->setNom('Plats');
        $this->em->persist($plats);
        $this->em->persist((new Plat())->setNom('Tartiflette 100% fromage')->setPrix('14')->setDisponible(true)->setCategorie($plats));
        $this->em->persist((new Plat())->setNom('Soupe')->setPrix('6')->setDisponible(false)->setCategorie($plats));
        $this->em->flush();
        $idPlats = $plats->getId();
        $this->em->clear();

        $trouves = function (array $criteres): array {
            $crawler = $this->client->request('GET', '/', $criteres);
            self::assertResponseIsSuccessful();

            return $crawler->filter('.plat h3')->each(static fn ($h3) => $h3->text());
        };

        self::assertSame(['Tarte', 'Soupe', 'Tartiflette 100% fromage'], $trouves([]));
        self::assertSame(['Tarte', 'Tartiflette 100% fromage'], $trouves(['nom' => 'TART']));
        self::assertSame([], $trouves(['nom' => "' OR 1=1 --"]));
        self::assertSame(['Soupe', 'Tartiflette 100% fromage'], $trouves(['categorie' => $idPlats]));
        self::assertSame(['Tarte', 'Soupe'], $trouves(['prixMax' => '7.50']));
        self::assertSame(['Tarte', 'Tartiflette 100% fromage'], $trouves(['disponible' => '1']));
        self::assertSame(['Tarte'], $trouves(['nom' => 'tart', 'prixMax' => '10', 'disponible' => '1', 'utm_source' => 'x']));
        self::assertSame([], $trouves(['nom' => 'pizza']));
        self::assertSelectorTextContains('main', 'Aucun plat ne correspond');

        // Par le formulaire, qui garde les critères saisis.
        $this->client->request('GET', '/');
        $this->client->submitForm('Rechercher', ['nom' => 'soupe'], 'GET');
        self::assertSelectorCount(1, '.plat');
        self::assertInputValueSame('nom', 'soupe');
        $this->client->clickLink('Effacer la recherche');
        self::assertSelectorCount(3, '.plat');

        // Un prix qui n'est pas un nombre est ignoré.
        self::assertCount(3, $trouves(['prixMax' => 'abc']));
    }

    public function testLAdminGereLesClients(): void
    {
        $this->creerCommande('client@example.com');
        $id = fn (string $email): int => $this->em->getConnection()->fetchOne('SELECT id FROM "user" WHERE email = ?', [$email]);
        $this->connecter('admin@example.com');
        $this->client->followRedirects();

        $this->client->request('GET', '/admin/clients/'.$id('client@example.com'));
        self::assertSelectorTextContains('main table', 'CMD-');
        $this->client->submitForm('Enregistrer', ['client[nom]' => 'Durand', 'client[email]' => 'durand@example.com']);
        self::assertSelectorTextContains('.flash--success', 'Client enregistré.');
        self::assertSelectorTextContains('h1', 'Durand');

        // Un client qui a commandé est conservé, les autres peuvent être supprimés.
        $supprimer = function (int $id): void {
            $crawler = $this->client->request('GET', '/admin/clients');
            $this->client->submit($crawler->filter('form[action="/admin/clients/'.$id.'/supprimer"]')->form());
        };
        $supprimer($id('durand@example.com'));
        self::assertSelectorTextContains('.flash--error', 'a des commandes ou des réservations');
        $supprimer($id('autre@example.com'));
        self::assertSelectorTextContains('.flash--success', 'Client supprimé.');
        self::assertSelectorTextNotContains('main table', 'autre@example.com');

        // Un compte administrateur n'est pas supprimable, même sans passer par le bouton.
        $admin = $id('admin@example.com');
        self::assertSelectorNotExists('form[action="/admin/clients/'.$admin.'/supprimer"]');
        $this->client->request('POST', '/admin/clients/'.$admin.'/supprimer', ['_token' => 'csrf-token'], server: ['HTTP_ORIGIN' => 'http://localhost']);
        self::assertSelectorTextContains('.flash--error', 'administrateur');

        // Un email refusé sur son propre compte ne déconnecte pas l'admin.
        $this->client->request('GET', '/admin/clients/'.$admin);
        $this->client->submitForm('Enregistrer', ['client[email]' => 'durand@example.com']);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('main', 'Cet email est déjà utilisé.');
        $this->client->request('GET', '/admin/clients');
        self::assertSelectorTextContains('h1', 'Clients');
    }

    public function testLAdminSupprimeUneCommande(): void
    {
        $id = $this->creerCommande('client@example.com');
        $this->connecter('admin@example.com');
        $this->client->followRedirects();

        $this->client->request('GET', '/admin/commandes/'.$id);
        $this->client->submitForm('Supprimer la commande');

        self::assertSelectorTextContains('.flash--success', 'Commande supprimée.');
        self::assertSame(0, $this->em->getRepository(Commande::class)->count([]));
        self::assertSame(0, $this->em->getRepository(LigneCommande::class)->count([]));
        self::assertSame(1, $this->em->getRepository(Plat::class)->count([]));
    }

    public function testLeClientGereSesReservations(): void
    {
        $annee = (int) date('Y') + 1;
        $this->client->request('GET', '/compte/reservations/nouvelle');
        self::assertResponseRedirects('/connexion');

        $this->connecter('client@example.com');
        $this->client->followRedirects();
        $this->client->request('GET', '/');
        $this->client->clickLink('Réserver');

        $this->client->submitForm('Réserver', ['reservation[date]' => '2020-01-01T20:00', 'reservation[nombrePersonnes]' => 21]);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('main', 'Choisissez une date à venir.');
        self::assertSame(0, $this->em->getRepository(Reservation::class)->count([]));

        $this->client->submitForm('Réserver', ['reservation[date]' => $annee.'-07-14T20:00', 'reservation[nombrePersonnes]' => 4]);
        self::assertSelectorTextContains('.flash--success', 'réservation est enregistrée');
        // L'heure saisie est l'heure affichée, quel que soit le fuseau du serveur.
        self::assertSelectorTextContains('main table', '14/07/'.$annee.' à 20:00');
        self::assertSelectorTextContains('main table', 'En attente');

        $this->client->clickLink('Modifier');
        $this->client->submitForm('Enregistrer', ['reservation[nombrePersonnes]' => 6]);
        self::assertSelectorTextContains('main table td.nombre', '6');

        // Un autre client n'y a pas accès.
        $id = $this->em->getConnection()->fetchOne('SELECT id FROM reservation');
        $this->connecter('autre@example.com');
        $this->client->request('GET', '/compte/reservations/'.$id);
        self::assertResponseStatusCodeSame(404);

        // Confirmée : elle s'annule, mais ne se modifie plus.
        $this->em->getConnection()->executeStatement("UPDATE reservation SET statut = 'confirmee'");
        $this->connecter('client@example.com');
        $this->client->request('GET', '/compte/reservations/'.$id);
        self::assertSelectorTextContains('.flash--error', 'ne peut plus être modifiée');
        $this->client->submitForm('Annuler');
        self::assertSelectorTextContains('.flash--success', 'est annulée');
        self::assertSelectorTextContains('main table', 'Annulée');
        self::assertSelectorNotExists('main table form');
    }

    public function testLAdminGereLesReservations(): void
    {
        $this->connecter('admin@example.com');
        $this->client->followRedirects();
        $client = $this->em->getRepository(User::class)->findOneBy(['email' => 'client@example.com'])->getId();

        $this->client->request('GET', '/admin/reservations/nouvelle');
        $this->client->submitForm('Enregistrer');
        self::assertResponseStatusCodeSame(422);

        // Une date passée est acceptée ici, pour corriger l'historique.
        $this->client->submitForm('Enregistrer', [
            'admin_reservation[date]' => '2026-01-10T12:30',
            'admin_reservation[nombrePersonnes]' => 2,
            'admin_reservation[client]' => $client,
        ]);
        self::assertSelectorTextContains('.flash--success', 'Réservation enregistrée.');

        $this->client->clickLink('10/01/2026 à 12:30');
        $this->client->submitForm('Enregistrer', ['admin_reservation[statut]' => 'confirmee']);
        self::assertSame(StatutReservation::Confirmee->value, $this->em->getConnection()->fetchOne('SELECT statut FROM reservation'));

        $this->client->request('GET', '/admin/reservations?statut=en_attente');
        self::assertSelectorTextContains('main table', 'Aucune réservation.');
        $this->client->request('GET', '/admin/reservations?statut=confirmee');
        $this->client->submitForm('Supprimer');
        self::assertSelectorTextContains('.flash--success', 'Réservation supprimée.');
        self::assertSame(0, $this->em->getRepository(Reservation::class)->count([]));
    }

    public function testUneCommandeParLApi(): void
    {
        $user = $this->em->getRepository(User::class)->findOneBy(['email' => 'client@example.com']);
        $jeton = static::getContainer()->get(JWTTokenManagerInterface::class)->create($user);

        $this->client->request('POST', '/api/commandes', server: [
            'CONTENT_TYPE' => 'application/ld+json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$jeton,
        ], content: json_encode(['lignes' => [['plat' => '/api/plats/'.$this->platId, 'quantite' => 2]]]));

        self::assertResponseStatusCodeSame(201);
        self::assertSame('15.00', $this->em->getRepository(Commande::class)->findOneBy([])->getTotal());
    }

    public function testUnFormulaireSansJetonEstRefuse(): void
    {
        $this->client->request('POST', '/panier/ajouter/'.$this->platId, server: ['HTTP_ORIGIN' => 'https://pirate.example']);

        self::assertResponseRedirects('/connexion');
        $this->client->request('GET', '/panier');
        self::assertSelectorTextContains('main', 'Votre panier est vide.');
    }

    private function connecter(string $email): void
    {
        $this->client->loginUser(static::getContainer()->get('doctrine')->getRepository(User::class)->findOneBy(['email' => $email]));
    }

    /** @param list<string> $roles */
    private function creerUtilisateur(string $email, array $roles = []): void
    {
        $user = (new User())->setEmail($email)->setPrenom('Test')->setNom('Test')->setRoles($roles);
        $user->setPassword(static::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($user, 'motdepasse'));
        $this->em->persist($user);
    }

    private function creerCommande(string $email): int
    {
        $commande = new Commande();
        $commande->addLigne((new LigneCommande())->setPlat($this->em->find(Plat::class, $this->platId))->setQuantite(1));
        new PreparateurCommande()->preparer($commande, $this->em->getRepository(User::class)->findOneBy(['email' => $email]));
        $this->em->persist($commande);
        $this->em->flush();

        return $commande->getId();
    }
}
