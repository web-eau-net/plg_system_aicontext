<?php

/**
 * @package     WebEau.Plugin
 * @subpackage  System.AiContext
 *
 * @copyright   (C) 2026 web-eau.net
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace WebEau\Plugin\System\AiContext\Field;

\defined('_JEXEC') or die;

use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;

/**
 * Button that downloads the context file, shown in the plugin settings.
 */
class GeneratebuttonField extends FormField
{
    protected $type = 'Generatebutton';

    protected function getInput()
    {
        // A disabled plugin cannot answer the download request: say so instead of showing a button that leads to a blank page.
        if (!PluginHelper::isEnabled('system', 'aicontext')) {
            return '<div class="alert alert-warning">' . Text::_('PLG_SYSTEM_AICONTEXT_DISABLED') . '</div>';
        }

        $url = Uri::base() . 'index.php?option=com_ajax&plugin=aicontext&group=system&format=raw&' . Session::getFormToken() . '=1';

        return '<a class="btn btn-primary" href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">'
            . '<span class="icon-download" aria-hidden="true"></span> '
            . Text::_('PLG_SYSTEM_AICONTEXT_GENERATE')
            . '</a>'
            . '<div class="form-text mt-2">' . Text::_('PLG_SYSTEM_AICONTEXT_GENERATE_DESC') . '</div>';
    }
}
