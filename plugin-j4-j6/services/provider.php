<?php

/**
 * @package     WebEau.Plugin
 * @subpackage  System.AiContext
 *
 * @copyright   (C) 2026 web-eau.net
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Joomla\Event\DispatcherInterface;
use WebEau\Plugin\System\AiContext\Extension\AiContext;

return new class () implements ServiceProviderInterface {
    public function register(Container $container)
    {
        $container->set(
            PluginInterface::class,
            function (Container $container) {
                // Constructor signature compatible with Joomla 4.4, 5 and 6
                $dispatcher = $container->get(DispatcherInterface::class);
                $plugin     = new AiContext($dispatcher, (array) PluginHelper::getPlugin('system', 'aicontext'));
                $plugin->setApplication(Factory::getApplication());
                $plugin->setDatabase($container->get(DatabaseInterface::class));

                return $plugin;
            }
        );
    }
};
