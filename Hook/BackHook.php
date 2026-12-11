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

namespace HeaderHighlights\Hook;

use HeaderHighlights\HeaderHighlights;
use Thelia\Core\Event\Hook\HookRenderBlockEvent;
use Thelia\Core\Hook\BaseHook;
use Thelia\Core\TheliaKernel;
use Thelia\Tools\URL;

/**
 * Class BackHook.
 *
 * @author Emmanuel Nurit <enurit@openstudio.fr>
 */
class BackHook extends BaseHook
{
    public static function getSubscribedHooks(): array
    {
        // Core 3.5 groups the screens by trade: the link goes to the Content menu.
        // Older cores keep it in the Tools menu (their Content menu can be hidden).
        if (self::hasContentMenu()) {
            return [
                'main.top-menu-content' => [
                    ['type' => 'back', 'method' => 'onMainTopMenuContent'],
                ],
            ];
        }

        return [
            'main.top-menu-tools' => [
                ['type' => 'back', 'method' => 'onMainTopMenuTools'],
            ],
        ];
    }

    private static function hasContentMenu(): bool
    {
        return version_compare(TheliaKernel::THELIA_VERSION, '3.5.0', '>=');
    }

    public function onMainTopMenuContent(HookRenderBlockEvent $event): void
    {
        $event->add(
            [
                'id' => 'content_menu_header_highlights',
                'class' => '',
                'url' => URL::getInstance()?->absoluteUrl('/admin/module/HeaderHighlights'),
                'title' => $this->trans('Site header highlights', [], HeaderHighlights::TRANSLATION_DOMAIN),
            ]
        );
    }

    /**
     * Add a new entry in the admin tools menu.
     *
     * should add to event a fragment with fields : id,class,url,title
     */
    public function onMainTopMenuTools(HookRenderBlockEvent $event): void
    {
        $event->add(
            [
                'id' => 'tools_menu_header_highlights',
                'class' => '',
                'url' => URL::getInstance()?->absoluteUrl('/admin/module/HeaderHighlights'),
                'title' => $this->trans('Edit your Header', [], HeaderHighlights::TRANSLATION_DOMAIN),
            ]
        );
    }
}
