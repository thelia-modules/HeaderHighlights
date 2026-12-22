<?php

/*
 * This file is part of the Thelia package.
 * http://www.thelia.net
 *
 * (c) OpenStudio <info@thelia.net>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace HeaderHighlights\Twig;

use HeaderHighlights\Model\HeaderHighlightsQuery;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Symfony\UX\TwigComponent\Attribute\ExposeInTemplate;
use Thelia\Api\Service\DataAccess\DataAccessService;
use Thelia\Domain\Localization\Service\LangService;
use Thelia\Model\CategoryQuery;

#[AsTwigComponent(name: 'HeaderHighlights', template: '@HeaderHighlightsModule/components/HeaderHighlights.html.twig')]
class HeaderHighlights
{
    #[ExposeInTemplate()]
    public array $desktops = [];

    #[ExposeInTemplate()]
    public array $mobiles = [];

    public function __construct(
        private DataAccessService $dataAccessService,
        private LangService $langService,
    ) {
    }

    public function getImages(): array
    {
        return $this->dataAccessService->resources('/api/header-highlights') ?? [];
    }

    /**
     * Keyed by the block the back office filled, 1 being the tall block of the layout, and
     * ordered by it.
     */
    public function getDesktops(): array
    {
        return $this->blocksOf('desktop');
    }

    /**
     * Keyed like getDesktops(), and a block the mobile tab leaves empty falls back to its
     * desktop counterpart.
     *
     * The two tabs are filled independently, so the collections line up on the block number and
     * never on their rank: a mobile block alone in the collection is block 2's, not block 1's.
     */
    public function getMobiles(): array
    {
        return $this->blocksOf('mobile') + $this->getDesktops();
    }

    private function blocksOf(string $displayType): array
    {
        $blocks = [];

        foreach ($this->getImages() as $image) {
            if ($displayType !== ($image['headerHighlights']['displayType'] ?? null)) {
                continue;
            }

            if ('' === (string) ($image['headerHighlights']['i18ns']['url'] ?? '')) {
                $image['headerHighlights']['i18ns']['url'] = $this->categoryUrlOf((int) ($image['headerHighlights']['id'] ?? 0));
            }

            $blocks[(int) ($image['headerHighlights']['imageBlock'] ?? 0)] = $image;
        }

        ksort($blocks);

        return $blocks;
    }

    /**
     * Where the button of a block leads when no address is typed: the category chosen for it,
     * as long as visitors can see it.
     */
    private function categoryUrlOf(int $highlightId): string
    {
        $categoryId = HeaderHighlightsQuery::create()->findPk($highlightId)?->getCategoryId();

        if (null === $categoryId) {
            return '';
        }

        $category = CategoryQuery::create()->filterByVisible(1)->findPk($categoryId);

        return null === $category ? '' : $category->getUrl($this->langService->getLocale());
    }
}
