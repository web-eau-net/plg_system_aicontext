<?php

/**
 * @package     WebEau.Plugin
 * @subpackage  System.AiContext
 *
 * @copyright   (C) 2026 web-eau.net
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 *
 * Joomla 3.10 version. Same generator as the Joomla 4/5/6 version.
 */

defined('_JEXEC') or die;

require_once __DIR__ . '/helper/ContextBuilder.php';

use WebEau\Plugin\System\AiContext\Helper\ContextBuilder;

class PlgSystemAicontext extends JPlugin
{
    /** @var JApplicationCms */
    protected $app;

    /** @var JDatabaseDriver */
    protected $db;

    protected $autoloadLanguage = true;

    /**
     * Called through com_ajax:
     * administrator/index.php?option=com_ajax&plugin=aicontext&group=system&format=raw&{token}=1
     */
    public function onAjaxAicontext()
    {
        // Administrator only, Super Users only, valid session token.
        if (!$this->app->isClient('administrator')) {
            return;
        }

        if (!JFactory::getUser()->authorise('core.admin')) {
            throw new RuntimeException(JText::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        if (!JSession::checkToken('get')) {
            throw new RuntimeException(JText::_('JINVALID_TOKEN'), 403);
        }

        $builder  = new ContextBuilder($this->db, $this->app, $this->params, JUri::root());
        $markdown = $builder->build();

        $host     = preg_replace('/[^a-z0-9.\-]/i', '', (string) JUri::getInstance()->getHost());
        $filename = 'ai-context-' . ($host ?: 'site') . '-' . date('Y-m-d') . '.md';

        // The file is sent to the browser only: nothing is written on the server.
        header('Content-Type: text/markdown; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($markdown));
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('X-Content-Type-Options: nosniff');

        echo $markdown;

        $this->app->close();
    }
}
