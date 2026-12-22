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

use HeaderHighlights\HeaderHighlights;
use HeaderHighlights\Model\HeaderHighlights as HeaderHighlightsModel;
use HeaderHighlights\Model\HeaderHighlightsQuery;
use HeaderHighlights\Model\Map\HeaderHighlightsTableMap;
use PHPUnit\Framework\Attributes\Test;
use Propel\Runtime\Connection\ConnectionInterface;
use Propel\Runtime\Propel;
use Thelia\Core\Install\Database;
use Thelia\Model\Category;
use Thelia\Test\IntegrationTestCase;

/**
 * Deleting a category leaves the blocks that linked to it, on a new shop and on an updated one.
 *
 * The update changes the schema, which commits implicitly: no test transaction, the tables are
 * rebuilt from the install script after each test.
 */
final class CategoryDeletionTest extends IntegrationTestCase
{
    private const INSTALL_SCRIPT = __DIR__.'/../../Config/TheliaMain.sql';

    protected bool $useTransaction = false;

    private ConnectionInterface $con;

    protected function setUp(): void
    {
        parent::setUp();

        $this->con = Propel::getWriteConnection('TheliaMain');
    }

    protected function tearDown(): void
    {
        (new Database($this->con))->insertSql(null, [self::INSTALL_SCRIPT]);
        HeaderHighlightsTableMap::clearInstancePool();

        parent::tearDown();
    }

    #[Test]
    public function aBlockSurvivesTheDeletionOfItsCategory(): void
    {
        $this->assertTheBlockSurvivesItsCategory();
    }

    #[Test]
    public function anUpdatedShopKeepsTheBlockToo(): void
    {
        $this->dropCategoryConstraint();
        $this->con->exec('ALTER TABLE `header_highlights` ADD CONSTRAINT `fk_header_highlights_category` FOREIGN KEY (`category_id`) REFERENCES `category` (`id`) ON UPDATE RESTRICT ON DELETE CASCADE');

        // Replayed on purpose: an update that stopped halfway is run again.
        (new HeaderHighlights())->update('2.3.2', '2.3.3', $this->con);
        (new HeaderHighlights())->update('2.3.2', '2.3.3', $this->con);

        $this->assertTheBlockSurvivesItsCategory();
    }

    #[Test]
    public function aShopWithoutTheConstraintGetsItAndLosesItsDanglingCategories(): void
    {
        // What 1.1.0.sql creates when it upgrades a 1.0 shop.
        $this->dropCategoryConstraint();
        $highlight = $this->highlight(999999);

        (new HeaderHighlights())->update('2.3.2', '2.3.3', $this->con);

        self::assertNull($this->reloaded($highlight)?->getCategoryId());
        $this->assertTheBlockSurvivesItsCategory();
    }

    private function assertTheBlockSurvivesItsCategory(): void
    {
        $category = (new Category())->setParent(0)->setVisible(1);
        $category->setLocale('en_US')->setTitle('Passing lamps');
        $category->save($this->con);
        $highlight = $this->highlight((int) $category->getId());

        $category->delete($this->con);

        $kept = $this->reloaded($highlight);
        self::assertNotNull($kept);
        self::assertNull($kept->getCategoryId());
    }

    private function highlight(int $categoryId): HeaderHighlightsModel
    {
        $highlight = (new HeaderHighlightsModel())
            ->setDisplayType('desktop')
            ->setImageBlock('1')
            ->setCategoryId($categoryId);
        $highlight->save($this->con);

        return $highlight;
    }

    private function reloaded(HeaderHighlightsModel $highlight): ?HeaderHighlightsModel
    {
        HeaderHighlightsTableMap::clearInstancePool();

        return HeaderHighlightsQuery::create()->findPk($highlight->getId());
    }

    private function dropCategoryConstraint(): void
    {
        $this->con->exec('ALTER TABLE `header_highlights` DROP FOREIGN KEY `fk_header_highlights_category`');
    }
}
