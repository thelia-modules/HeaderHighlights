<?php

declare(strict_types=1);

/*
 * This file is part of the Thelia package.
 * http://www.thelia.net
 *
 * (c) OpenStudio <info@thelia.net>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace HeaderHighlights\Tests\Integration\BackOffice;

use HeaderHighlights\Model\HeaderHighlights as HeaderHighlightsModel;
use HeaderHighlights\Model\HeaderHighlightsImage;
use HeaderHighlights\Model\HeaderHighlightsQuery;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Thelia\Model\Lang;
use Thelia\Model\LangQuery;
use Thelia\Test\FixtureFactory;
use Thelia\Test\WebIntegrationTestCase;

/**
 * The configuration screen follows the language of the back office, not the one the
 * administrator browsed the shop in.
 */
final class ConfigurationScreenTest extends WebIntegrationTestCase
{
    private string $backOfficeLocale = 'fr_FR';

    private string $shopLocale = 'en_US';

    private ?string $imagePath = null;

    private int $blockId;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = (new FixtureFactory($this->getPropelConnection()))->admin();
        $admin->eraseCredentials();

        $dispatcher = $this->getService('event_dispatcher');
        $dispatcher->addListener(
            KernelEvents::REQUEST,
            static function (RequestEvent $event) use ($admin): void {
                $session = $event->getRequest()->getSession();
                $session->start();
                $session->set('thelia.admin_user', $admin);
            },
            200,
        );
        // After the core has settled the languages of the request.
        $dispatcher->addListener(
            KernelEvents::REQUEST,
            function (RequestEvent $event): void {
                $session = $event->getRequest()->getSession();
                $session->setAdminLang($this->lang($this->backOfficeLocale));
                $session->setLang($this->lang($this->shopLocale));
            },
            100,
        );

        $this->createBlockFilledInFrenchOnly();
    }

    protected function tearDown(): void
    {
        if (null !== $this->imagePath && is_file($this->imagePath)) {
            unlink($this->imagePath);
        }

        parent::tearDown();
    }

    #[Test]
    public function theBlocksAreReadInTheLanguageOfTheBackOffice(): void
    {
        $page = $this->configurationPage();

        self::assertSame('Titre saisi', $this->titleOfBlockOne($page));
        self::assertCount(1, $this->imageOfBlockOne($page));
    }

    #[Test]
    public function aBlockWithoutTranslationKeepsItsImageAndShowsEmptyFields(): void
    {
        $this->backOfficeLocale = 'en_US';
        $this->shopLocale = 'fr_FR';

        $page = $this->configurationPage();

        self::assertSame('', $this->titleOfBlockOne($page));
        self::assertCount(1, $this->imageOfBlockOne($page));
    }

    #[Test]
    public function theSizeHintAndTheLabelsAreShownInFrench(): void
    {
        $desktop = $this->configurationPage()->filter('#desktop')->text();

        self::assertStringContainsString('La taille recommandée pour votre image est 780 x 480', $desktop);
        self::assertStringContainsString('Appel à l\'action', $desktop);
        self::assertSame('Ordinateur', trim($this->configurationPage()->filter('#desktop-tab')->text()));
    }

    private function configurationPage(): Crawler
    {
        $page = $this->client->request('GET', '/admin/module/HeaderHighlights');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());

        return $page;
    }

    private function titleOfBlockOne(Crawler $page): string
    {
        return (string) $page->filter('#desktop input[name$="[title1]"]')->attr('value');
    }

    private function imageOfBlockOne(Crawler $page): Crawler
    {
        return $page->filter('#desktop img[alt="header-highlights-image-'.$this->blockId.'"]');
    }

    private function lang(string $locale): Lang
    {
        return LangQuery::create()->findOneByLocale($locale) ?? throw new \LogicException($locale);
    }

    private function createBlockFilledInFrenchOnly(): void
    {
        HeaderHighlightsQuery::create()->deleteAll();

        $block = (new HeaderHighlightsModel())->setDisplayType('desktop')->setImageBlock('1');
        $block->setLocale('fr_FR')->setTitle('Titre saisi')->save();
        $this->blockId = $block->getId();

        $fileName = uniqid('header-highlights-test-').'.png';
        $image = (new HeaderHighlightsImage())->setHeaderHighlightsId($this->blockId)->setFile($fileName);
        $image->save();

        $directory = $image->getUploadDir();
        if (!is_dir($directory)) {
            mkdir($directory, 0o777, true);
        }
        $this->imagePath = $directory.\DIRECTORY_SEPARATOR.$fileName;
        imagepng(imagecreatetruecolor(78, 48), $this->imagePath);
    }
}
