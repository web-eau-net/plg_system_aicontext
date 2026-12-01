<?php

/**
 * @package     WebEau.Plugin
 * @subpackage  System.AiContext
 *
 * @copyright   (C) 2026 web-eau.net
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

/**
 * Button that downloads the context file, shown in the plugin settings (Joomla 3).
 */
class JFormFieldGeneratebutton extends JFormField
{
    protected $type = 'Generatebutton';

    protected function getInput()
    {
        // A disabled plugin cannot answer the download request: say so instead of showing a button that leads to a blank page.
        if (!JPluginHelper::isEnabled('system', 'aicontext')) {
            return '<div class="alert alert-warning">' . JText::_('PLG_SYSTEM_AICONTEXT_DISABLED') . '</div>';
        }

        $url = JUri::base() . 'index.php?option=com_ajax&plugin=aicontext&group=system&format=raw&' . JSession::getFormToken() . '=1';

        return '<a class="btn btn-primary" href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">'
            . '<span class="icon-download" aria-hidden="true"></span> '
            . JText::_('PLG_SYSTEM_AICONTEXT_GENERATE')
            . '</a>'
            . '<p class="help-block" style="margin-top:8px">' . JText::_('PLG_SYSTEM_AICONTEXT_GENERATE_DESC') . '</p>';
    }
}
