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

use HeaderHighlights\HeaderHighlights;
use HeaderHighlights\Model\HeaderHighlightsI18nQuery;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Thelia\Core\Security\AccessManager;
use Thelia\Model\ProfileModule;
use Thelia\Test\WebIntegrationTestCase;
use Thelia\Tests\Support\BackOffice\AdminSessionInjector;

/**
 * The highlights are saved only by an administrator holding the update access on the module.
 */
final class ConfigurationAccessTest extends WebIntegrationTestCase
{
    private AdminSessionInjector $injector;

    protected function setUp(): void
    {
        parent::setUp();

        $this->injector = new AdminSessionInjector();
        $this->getService(EventDispatcherInterface::class)->addSubscriber($this->injector);
    }

    protected function tearDown(): void
    {
        $this->injector->clear();

        parent::tearDown();
    }

    #[Test]
    public function savingTheHighlightsNeedsTheUpdateAccess(): void
    {
        $this->logIn([AccessManager::VIEW]);
        $form = $this->client->request('GET', '/admin/module/HeaderHighlights')->filter('form[action*="HeaderHighlights/update/desktop"]')->form();
        $values = $form->getPhpValues();
        $values[array_key_first(array_filter($values, 'is_array'))]['title1'] = 'Changed title';

        $this->client->request('POST', $form->getUri(), $values);
        self::assertSame(403, $this->client->getResponse()->getStatusCode());
        self::assertSame(0, HeaderHighlightsI18nQuery::create()->filterByTitle('Changed title')->count());

        $this->logIn([AccessManager::VIEW, AccessManager::UPDATE]);
        $this->client->request('POST', $form->getUri(), $values);
        self::assertSame(302, $this->client->getResponse()->getStatusCode());
        self::assertSame(1, HeaderHighlightsI18nQuery::create()->filterByTitle('Changed title')->count());
    }

    /**
     * @param list<string> $accesses held on the module
     */
    private function logIn(array $accesses): void
    {
        $admin = $this->createFixtureFactory()->restrictedAdmin([]);
        $access = new AccessManager(0);
        $access->build($accesses);

        (new ProfileModule())
            ->setProfileId($admin->getProfileId())
            ->setModuleId(HeaderHighlights::getModuleId())
            ->setAccess($access->getAccessValue())
            ->save();

        $admin->eraseCredentials();
        $this->injector->setAdmin($admin);

        // Building the profile leaves a request without a session on the stack, which the pages would read.
        $requestStack = $this->getService(RequestStack::class);
        while (null !== ($request = $requestStack->getCurrentRequest()) && !$request->hasSession()) {
            $requestStack->pop();
        }
    }
}
