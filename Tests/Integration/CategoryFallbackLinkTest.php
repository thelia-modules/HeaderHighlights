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

namespace HeaderHighlights\Tests\Integration;

use HeaderHighlights\Model\HeaderHighlights as HeaderHighlightsModel;
use HeaderHighlights\Twig\HeaderHighlights;
use PHPUnit\Framework\Attributes\Test;
use Thelia\Api\Service\DataAccess\DataAccessService;
use Thelia\Domain\Localization\Service\LangService;
use Thelia\Model\Category;
use Thelia\Test\IntegrationTestCase;

/**
 * The category chosen for a block is where its button leads when no address is typed.
 */
final class CategoryFallbackLinkTest extends IntegrationTestCase
{
    #[Test]
    public function aBlockWithoutAnAddressLeadsToItsCategory(): void
    {
        $category = $this->category(visible: true);

        $blocks = $this->componentShowing($this->highlight($category), url: '')->getDesktops();

        self::assertSame(
            $category->getUrl($this->locale()),
            $blocks[1]['headerHighlights']['i18ns']['url'],
        );
    }

    #[Test]
    public function aTypedAddressWinsOverTheCategory(): void
    {
        $highlight = $this->highlight($this->category(visible: true));

        $blocks = $this->componentShowing($highlight, url: '/sale')->getDesktops();

        self::assertSame('/sale', $blocks[1]['headerHighlights']['i18ns']['url']);
    }

    #[Test]
    public function aHiddenCategoryIsNotLinked(): void
    {
        $highlight = $this->highlight($this->category(visible: false));

        $blocks = $this->componentShowing($highlight, url: '')->getDesktops();

        self::assertSame('', $blocks[1]['headerHighlights']['i18ns']['url']);
    }

    private function category(bool $visible): Category
    {
        $category = (new Category())->setParent(0)->setVisible($visible ? 1 : 0);
        $category->setLocale($this->locale())->setTitle('Autumn lamps');
        $category->save($this->getPropelConnection());

        return $category;
    }

    private function highlight(Category $category): HeaderHighlightsModel
    {
        $highlight = (new HeaderHighlightsModel())
            ->setDisplayType('desktop')
            ->setImageBlock('1')
            ->setCategoryId($category->getId());
        $highlight->save($this->getPropelConnection());

        return $highlight;
    }

    private function componentShowing(HeaderHighlightsModel $highlight, string $url): HeaderHighlights
    {
        $dataAccess = $this->createStub(DataAccessService::class);
        $dataAccess->method('resources')->willReturn([[
            'headerHighlights' => [
                'id' => $highlight->getId(),
                'displayType' => 'desktop',
                'imageBlock' => '1',
                'i18ns' => ['url' => $url, 'callToAction' => 'Shop now'],
            ],
        ]]);

        return new HeaderHighlights($dataAccess, static::getContainer()->get(LangService::class));
    }

    private function locale(): string
    {
        return static::getContainer()->get(LangService::class)->getLocale();
    }
}
