<?php

/**
 * @package     WebEau.Plugin
 * @subpackage  System.AiContext
 *
 * @copyright   (C) 2026 web-eau.net
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace WebEau\Plugin\System\AiContext\Extension;

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\SubscriberInterface;
use WebEau\Plugin\System\AiContext\Helper\ContextBuilder;

/**
 * Generates a Markdown context file describing the site, for AI assistants.
 *
 * Called from the plugin settings through com_ajax:
 * administrator/index.php?option=com_ajax&plugin=aicontext&group=system&format=raw&{token}=1
 */
final class AiContext extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    protected $autoloadLanguage = true;

    public static function getSubscribedEvents(): array
    {
        return ['onAjaxAicontext' => 'onAjaxAicontext'];
    }

    public function onAjaxAicontext($event): void
    {
        $app = $this->getApplication();

        // Administrator only, Super Users only, valid session token.
        if (!$app->isClient('administrator')) {
            return;
        }

        $user = $app->getIdentity();

        if (!$user || !$user->authorise('core.admin')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        if (!Session::checkToken('get')) {
            throw new \RuntimeException(Text::_('JINVALID_TOKEN'), 403);
        }

        $builder  = new ContextBuilder($this->getDatabase(), $app, $this->params, Uri::root());
        $markdown = $builder->build();

        $host     = preg_replace('/[^a-z0-9.\-]/i', '', (string) Uri::getInstance()->getHost());
        $filename = 'ai-context-' . ($host ?: 'site') . '-' . date('Y-m-d') . '.md';

        // The file is sent to the browser only: nothing is written on the server.
        header('Content-Type: text/markdown; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . \strlen($markdown));
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('X-Content-Type-Options: nosniff');

        echo $markdown;

        $app->close();
    }
}
