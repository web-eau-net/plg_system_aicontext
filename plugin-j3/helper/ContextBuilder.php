<?php

/**
 * @package     WebEau.Plugin
 * @subpackage  System.AiContext
 *
 * @copyright   (C) 2026 web-eau.net
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 *
 * Builds a Markdown "context file" describing a Joomla site for AI assistants.
 * Shared by the Joomla 3 and Joomla 4/5/6 packages: no Joomla class is used here,
 * only the database driver, the application object and PHP itself (PHP 7.2+).
 *
 * Security rule: values are read through a whitelist. Passwords, secret keys,
 * database credentials, mail/FTP credentials and user data are never exported.
 */

namespace WebEau\Plugin\System\AiContext\Helper;

\defined('_JEXEC') or die;

class ContextBuilder
{
    /** Configuration keys that are safe to export (everything else is ignored). */
    const SAFE_CONFIG = [
        'offline'         => 'Site offline',
        'sef'             => 'Search engine friendly URLs',
        'sef_rewrite'     => 'URL rewriting',
        'sef_suffix'      => 'URL suffix (.html)',
        'force_ssl'       => 'Force HTTPS (0 none, 1 admin, 2 entire site)',
        'gzip'            => 'Gzip page compression',
        'caching'         => 'System cache (0 off, 1 conservative, 2 progressive)',
        'cache_handler'   => 'Cache handler',
        'debug'           => 'Debug system',
        'debug_lang'      => 'Debug language',
        'error_reporting' => 'Error reporting',
        'session_handler' => 'Session handler',
        'lifetime'        => 'Session lifetime (minutes)',
        'mailer'          => 'Mailer (sendmail, smtp…)',
        'offset'          => 'Website time zone',
    ];

    /** Configuration keys that are simple yes/no switches. */
    const BOOLEAN_CONFIG = ['offline', 'sef', 'sef_rewrite', 'sef_suffix', 'gzip', 'debug', 'debug_lang'];

    /** PHP extensions worth knowing about for Joomla. */
    const PHP_EXTENSIONS = ['curl', 'gd', 'imagick', 'intl', 'json', 'mbstring', 'openssl', 'sodium', 'xml', 'zip', 'zlib'];

    const MAX_OVERRIDES = 300;
    const MAX_FILE_SIZE = 51200;
    const MAX_READ_SIZE = 1048576;
    const LINES_KEPT = 5;
    const MIN_RUN = 10;

    private $db;
    private $app;
    private $params;
    private $siteUrl;
    private $prefix;

    public function __construct($db, $app, $params, $siteUrl)
    {
        $this->db      = $db;
        $this->app     = $app;
        $this->params  = $params;
        $this->siteUrl = rtrim((string) $siteUrl, '/') . '/';
        $this->prefix  = (string) $db->getPrefix();
    }

    /**
     * Returns the whole context file as a Markdown string.
     */
    public function build()
    {
        $lines   = [];
        $lines[] = '# Context file for AI assistants: ' . $this->app->get('sitename');
        $lines[] = '';
        $lines[] = '> Generated on ' . gmdate('Y-m-d H:i') . ' UTC by the AI Context plugin (web-eau.net).';
        $lines[] = '> It describes the technical setup of this Joomla website so that an AI assistant';
        $lines[] = '> gives answers that match it. It contains no password, secret key or personal data.';
        $lines[] = '> Review it before sharing it, and generate it again after each update.';
        $lines[] = '';

        $sections = [
            'site'        => 'sectionSite',
            'server'      => 'sectionServer',
            'templates'   => 'sectionTemplates',
            'extensions'  => 'sectionExtensions',
            'fields'      => 'sectionFields',
            'menus'       => 'sectionMenus',
            'tables'      => 'sectionTables',
            'migration'   => 'sectionMigration',
            'files'       => 'sectionFiles',
        ];

        foreach ($sections as $key => $method) {
            // The migration audit is on by default on Joomla 3 only.
            $default = $key === 'migration' ? (int) version_compare(JVERSION, '4.0', '<') : 1;

            if ($key !== 'site' && !$this->param('include_' . $key, $default)) {
                continue;
            }

            try {
                $lines = array_merge($lines, $this->$method(), ['']);
            } catch (\Exception $e) {
                $lines[] = '_This section could not be generated: ' . $e->getMessage() . '_';
                $lines[] = '';
            }
        }

        $conventions = trim((string) $this->params->get('conventions', ''));

        if ($conventions !== '') {
            $lines[] = '## Working conventions';
            $lines[] = '';
            $lines[] = $conventions;
            $lines[] = '';
        }

        return implode("\n", $lines);
    }

    // ------------------------------------------------------------------
    // Sections
    // ------------------------------------------------------------------

    private function sectionSite()
    {
        $lines   = ['## Website', ''];
        $lines[] = '- Name: ' . $this->app->get('sitename');
        $lines[] = '- URL: ' . $this->siteUrl;
        $lines[] = '- Joomla version: ' . (\defined('JVERSION') ? JVERSION : 'unknown');

        foreach (self::SAFE_CONFIG as $key => $label) {
            $value = $this->app->get($key);

            if ($value === null || $value === '') {
                continue;
            }

            $lines[] = '- ' . $label . ': ' . (\in_array($key, self::BOOLEAN_CONFIG, true) ? $this->flag($value) : $this->clean((string) $value));
        }

        // Languages
        $default   = $this->defaultSiteLanguage();
        $multilang = $this->isPluginEnabled('system', 'languagefilter');
        $languages = [];

        if ($this->tableExists('#__languages')) {
            $query = $this->query()
                ->select($this->db->quoteName(['lang_code', 'title', 'published']))
                ->from($this->db->quoteName('#__languages'))
                ->order($this->db->quoteName('ordering'));

            foreach ((array) $this->db->setQuery($query)->loadObjectList() as $lang) {
                $languages[] = $lang->lang_code . ' (' . $lang->title . ($lang->published ? '' : ', unpublished') . ')';
            }
        }

        $lines[] = '- Default site language: ' . ($default ?: 'unknown');
        $lines[] = '- Multilingual site (language filter plugin): ' . ($multilang ? 'yes' : 'no');

        if ($languages) {
            $lines[] = '- Content languages: ' . implode(', ', $languages);
        }

        return $lines;
    }

    private function sectionServer()
    {
        $lines   = ['## Server', ''];
        $lines[] = '- PHP version: ' . PHP_VERSION . ' (' . PHP_SAPI . ')';
        $lines[] = '- Operating system: ' . PHP_OS;

        if (!empty($_SERVER['SERVER_SOFTWARE'])) {
            $lines[] = '- Web server: ' . $this->clean($_SERVER['SERVER_SOFTWARE']);
        }

        $lines[] = '- Database: ' . $this->db->getName() . ' ' . $this->db->getVersion();

        if ($this->param('include_dbprefix', 1)) {
            $lines[] = '- Database table prefix: ' . $this->prefix . ' (written #__ in Joomla queries)';
        }

        foreach (['memory_limit', 'max_execution_time', 'upload_max_filesize', 'post_max_size'] as $ini) {
            $lines[] = '- PHP ' . $ini . ': ' . ini_get($ini);
        }

        $loaded  = array_filter(self::PHP_EXTENSIONS, 'extension_loaded');
        $missing = array_diff(self::PHP_EXTENSIONS, $loaded);
        $lines[] = '- PHP extensions available: ' . implode(', ', $loaded);

        if ($missing) {
            $lines[] = '- PHP extensions missing: ' . implode(', ', $missing);
        }

        return $lines;
    }

    private function sectionTemplates()
    {
        $lines   = ['## Templates', ''];
        $columns = $this->db->getTableColumns('#__template_styles');
        $fields  = ['template', 'title', 'client_id', 'home'];

        if (isset($columns['parent'])) {
            $fields[] = 'parent';
        }

        $query = $this->query()
            ->select($this->db->quoteName($fields))
            ->from($this->db->quoteName('#__template_styles'))
            ->where($this->db->quoteName('home') . ' <> ' . $this->db->quote('0'))
            ->order($this->db->quoteName('client_id'));

        $styles = (array) $this->db->setQuery($query)->loadObjectList();

        foreach ($styles as $style) {
            $where = (int) $style->client_id === 1 ? 'Administrator' : 'Site';
            $home  = (string) $style->home === '1' ? 'default' : 'default for ' . $style->home;
            $line  = '- ' . $where . ' template (' . $home . '): ' . $style->template . ' — style "' . $style->title . '"';

            if (!empty($style->parent)) {
                $line .= ' — child template of ' . $style->parent;
            }

            $lines[] = $line;
        }

        if ($this->param('include_overrides', 1)) {
            $lines[] = '';
            $lines[] = '### Template overrides';
            $lines[] = '';
            $found   = false;
            $done    = [];

            foreach ($styles as $style) {
                $base = ((int) $style->client_id === 1 ? JPATH_ADMINISTRATOR : JPATH_SITE) . '/templates/' . $style->template;

                if (isset($done[$base])) {
                    continue;
                }

                $done[$base] = true;
                $files       = $this->listFiles($base . '/html');
                $backups     = preg_grep('/-\d{8}-\d{6}\.[a-z]+$/', $files);
                $files       = array_diff($files, $backups);

                if ($files) {
                    $found   = true;
                    $lines[] = '- templates/' . $style->template . '/html/ (' . ((int) $style->client_id === 1 ? 'administrator' : 'site') . '):';

                    foreach ($files as $file) {
                        $lines[] = '  - ' . $file;
                    }

                    if ($backups) {
                        $lines[] = '  - (' . \count($backups) . ' dated backup copies such as default-20250101-120000.php are not listed: Joomla keeps them when an override is replaced, they are not used.)';
                    }
                }
            }

            if (!$found) {
                $lines[] = '- No override found.';
            }
        }

        return $lines;
    }

    private function sectionExtensions()
    {
        $hideCore = (bool) $this->param('hide_core', 1);
        $lines    = ['## ' . ($hideCore ? 'Third-party extensions' : 'Installed extensions'), ''];

        $query = $this->query()
            ->select($this->db->quoteName(['extension_id', 'name', 'type', 'element', 'folder', 'client_id', 'enabled', 'manifest_cache']))
            ->from($this->db->quoteName('#__extensions'))
            ->where($this->db->quoteName('type') . ' <> ' . $this->db->quote('language'))
            ->order($this->db->quoteName(['type', 'name']));

        $rows = [];

        foreach ((array) $this->db->setQuery($query)->loadObjectList() as $ext) {
            if ($hideCore && $this->isCore($ext)) {
                continue;
            }

            $manifest = json_decode((string) $ext->manifest_cache);
            $version  = isset($manifest->version) ? $manifest->version : '';
            $element  = $ext->type === 'plugin' ? $ext->folder . '/' . $ext->element : $ext->element;

            $rows[] = [$ext->name, $ext->type, $element, $version, $ext->enabled ? 'yes' : 'no'];
        }

        if (!$rows) {
            $lines[] = '- None.';

            return $lines;
        }

        return array_merge($lines, $this->table(['Name', 'Type', 'Element', 'Version', 'Enabled'], $rows));
    }

    private function sectionFields()
    {
        $lines = ['## Custom fields', ''];

        if (!$this->tableExists('#__fields')) {
            $lines[] = '- Custom fields are not available on this Joomla version.';

            return $lines;
        }

        $query = $this->query()
            ->select($this->db->quoteName(['id', 'name', 'label', 'type', 'context', 'state']))
            ->from($this->db->quoteName('#__fields'))
            ->where($this->db->quoteName('state') . ' >= 0')
            ->order($this->db->quoteName(['context', 'ordering']));

        $rows = [];

        foreach ((array) $this->db->setQuery($query)->loadObjectList() as $field) {
            $rows[] = [$field->id, $field->name, $field->label, $field->type, $field->context, $field->state ? 'yes' : 'no'];
        }

        if (!$rows) {
            $lines[] = '- None.';

            return $lines;
        }

        return array_merge($lines, $this->table(['ID', 'Name', 'Label', 'Type', 'Context', 'Published'], $rows));
    }

    private function sectionMenus()
    {
        $lines = ['## Menus', ''];
        $query = $this->query()
            ->select($this->db->quoteName(['menutype', 'title']))
            ->from($this->db->quoteName('#__menu_types'))
            ->order($this->db->quoteName('title'));

        $menus = (array) $this->db->setQuery($query)->loadObjectList();

        if (!$menus) {
            $lines[] = '- None.';
        }

        foreach ($menus as $menu) {
            $lines[] = '- ' . $menu->title . ' (menutype: ' . $menu->menutype . ')';
        }

        return $lines;
    }

    private function sectionTables()
    {
        $lines  = ['## Database tables', ''];
        $tables = [];

        foreach ((array) $this->db->getTableList() as $table) {
            if ($this->prefix !== '' && strpos($table, $this->prefix) === 0) {
                $tables[] = '#__' . substr($table, \strlen($this->prefix));
            }
        }

        sort($tables);
        $lines[] = \count($tables) . ' tables with the site prefix:';
        $lines[] = '';
        $lines[] = implode(', ', $tables);

        return $lines;
    }

    private function sectionMigration()
    {
        $lines   = ['## Migration audit', ''];
        $lines[] = 'This section helps plan a migration to a newer Joomla version. It does not say whether an extension';
        $lines[] = 'exists for the target version: check each third-party extension on its developer website.';
        $lines[] = '';

        // 1. Volume of the site
        $lines[] = '### Size of the site';
        $lines[] = '';
        $counts = [
            'Articles'               => ['#__content', null],
            'Published articles'     => ['#__content', $this->db->quoteName('state') . ' = 1'],
            'Content categories'     => ['#__categories', $this->db->quoteName('extension') . ' = ' . $this->db->quote('com_content')],
            'Users'                  => ['#__users', null],
            'Site modules'           => ['#__modules', $this->db->quoteName('client_id') . ' = 0'],
            'Site menu items'        => ['#__menu', $this->db->quoteName('client_id') . ' = 0 AND ' . $this->db->quoteName('id') . ' > 1'],
            'Tags'                   => ['#__tags', $this->db->quoteName('id') . ' > 1'],
        ];

        foreach ($counts as $label => $count) {
            if (!$this->tableExists($count[0])) {
                continue;
            }

            $query = $this->query()->select('COUNT(*)')->from($this->db->quoteName($count[0]));

            if ($count[1]) {
                $query->where($count[1]);
            }

            $lines[] = '- ' . $label . ': ' . (int) $this->db->setQuery($query)->loadResult();
        }

        // 2. Template framework
        $lines[] = '';
        $lines[] = '### Template framework';
        $lines[] = '';
        $frameworks = $this->detectFrameworks();
        $lines[]    = $frameworks
            ? '- Detected: ' . implode(', ', $frameworks)
            : '- No known template framework detected (the template may be standalone or based on Cassiopeia/Protostar).';

        // 3. Extensions actually used on the site
        $lines[] = '';
        $lines[] = '### Components used by site menu items';
        $lines[] = '';
        $query = $this->query()
            ->select([$this->db->quoteName('e.element'), 'COUNT(*) AS ' . $this->db->quoteName('total')])
            ->from($this->db->quoteName('#__menu', 'm'))
            ->join('INNER', $this->db->quoteName('#__extensions', 'e') . ' ON ' . $this->db->quoteName('e.extension_id') . ' = ' . $this->db->quoteName('m.component_id'))
            ->where($this->db->quoteName('m.client_id') . ' = 0')
            ->where($this->db->quoteName('m.published') . ' = 1')
            ->where($this->db->quoteName('m.type') . ' = ' . $this->db->quote('component'))
            ->group($this->db->quoteName('e.element'))
            ->order($this->db->quoteName('total') . ' DESC');

        $usedComponents = [];

        foreach ((array) $this->db->setQuery($query)->loadObjectList() as $row) {
            $usedComponents[] = $row->element;
            $lines[]          = '- ' . $row->element . ': ' . (int) $row->total . ' menu item(s)';
        }

        $lines[] = '';
        $lines[] = '### Published site modules by type';
        $lines[] = '';
        $query = $this->query()
            ->select([$this->db->quoteName('module'), 'COUNT(*) AS ' . $this->db->quoteName('total')])
            ->from($this->db->quoteName('#__modules'))
            ->where($this->db->quoteName('client_id') . ' = 0')
            ->where($this->db->quoteName('published') . ' = 1')
            ->group($this->db->quoteName('module'))
            ->order($this->db->quoteName('total') . ' DESC');

        $usedModules = [];

        foreach ((array) $this->db->setQuery($query)->loadObjectList() as $row) {
            $usedModules[] = $row->module;
            $lines[]       = '- ' . $row->module . ': ' . (int) $row->total;
        }

        // 4. Third-party extensions: author, update server, usage
        $lines[] = '';
        $lines[] = '### Third-party extensions to check';
        $lines[] = '';

        $servers = [];

        if ($this->tableExists('#__update_sites') && $this->tableExists('#__update_sites_extensions')) {
            $query = $this->query()
                ->select([$this->db->quoteName('use.extension_id'), $this->db->quoteName('us.location')])
                ->from($this->db->quoteName('#__update_sites_extensions', 'use'))
                ->join('INNER', $this->db->quoteName('#__update_sites', 'us') . ' ON ' . $this->db->quoteName('us.update_site_id') . ' = ' . $this->db->quoteName('use.update_site_id'));

            foreach ((array) $this->db->setQuery($query)->loadObjectList() as $row) {
                $servers[(int) $row->extension_id] = $row->location;
            }
        }

        $query = $this->query()
            ->select($this->db->quoteName(['extension_id', 'name', 'type', 'element', 'folder', 'client_id', 'enabled', 'manifest_cache']))
            ->from($this->db->quoteName('#__extensions'))
            ->where($this->db->quoteName('type') . ' IN (' . implode(',', array_map([$this->db, 'quote'], ['component', 'module', 'plugin', 'template', 'library', 'package'])) . ')')
            ->order($this->db->quoteName(['type', 'name']));

        $rows = [];

        foreach ((array) $this->db->setQuery($query)->loadObjectList() as $ext) {
            if ($this->isCore($ext)) {
                continue;
            }

            $manifest = json_decode((string) $ext->manifest_cache);
            $author   = isset($manifest->author) ? $manifest->author : '';
            $url      = isset($manifest->authorUrl) ? $manifest->authorUrl : '';
            $used     = '';

            if ($ext->type === 'component') {
                $used = \in_array($ext->element, $usedComponents, true) ? 'menu items' : 'no menu item';
            } elseif ($ext->type === 'module' && (int) $ext->client_id === 0) {
                $used = \in_array($ext->element, $usedModules, true) ? 'published' : 'not published';
            }

            $rows[] = [
                $ext->name,
                $ext->type,
                isset($manifest->version) ? $manifest->version : '',
                trim($author . ($url ? ' (' . $url . ')' : '')),
                isset($servers[(int) $ext->extension_id]) ? $servers[(int) $ext->extension_id] : '',
                $ext->enabled ? ($used ?: 'enabled') : 'disabled',
            ];
        }

        $lines = $rows
            ? array_merge($lines, $this->table(['Name', 'Type', 'Version', 'Author', 'Update server', 'Use on the site'], $rows))
            : array_merge($lines, ['- None.']);

        // 5. Database engines and collations
        $lines[] = '';
        $lines[] = '### Database tables: engine and collation';
        $lines[] = '';

        try {
            $like  = str_replace(['\\', '_', '%'], ['\\\\', '\\_', '\\%'], $this->prefix) . '%';
            $query = 'SELECT ENGINE AS engine, TABLE_COLLATION AS collation, COUNT(*) AS total'
                . ' FROM information_schema.TABLES'
                . ' WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE ' . $this->db->quote($like)
                . ' GROUP BY ENGINE, TABLE_COLLATION ORDER BY total DESC';

            foreach ((array) $this->db->setQuery($query)->loadObjectList() as $row) {
                $lines[] = '- ' . $row->engine . ' / ' . $row->collation . ': ' . (int) $row->total . ' table(s)';
            }
        } catch (\Exception $e) {
            $lines[] = '- Not available on this database server.';
        }

        $lines[] = '';
        $lines[] = 'Not covered by this file: changes made directly to Joomla core files, and custom code inside the template.';

        return $lines;
    }

    private function detectFrameworks()
    {
        $known = [
            ['plugin', 'system', 'gantry5', 'Gantry 5'],
            ['component', '', 'com_gantry5', 'Gantry 5'],
            ['plugin', 'system', 'gantry', 'Gantry 4'],
            ['plugin', 'system', 'helixultimate', 'Helix Ultimate'],
            ['plugin', 'system', 'helix3', 'Helix 3'],
            ['plugin', 'system', 't3', 'T3 Framework'],
            ['plugin', 'system', 't4', 'T4 Framework'],
            ['plugin', 'system', 'astroid', 'Astroid'],
            ['library', '', 'astroid', 'Astroid'],
            ['template', '', 'yootheme', 'YOOtheme Pro'],
            ['plugin', 'system', 'jsntplframework', 'JSN Sun Framework'],
            ['plugin', 'system', 'zengridframework', 'Zen Grid Framework'],
        ];

        $found = [];

        foreach ($known as $item) {
            $query = $this->query()
                ->select('COUNT(*)')
                ->from($this->db->quoteName('#__extensions'))
                ->where($this->db->quoteName('type') . ' = ' . $this->db->quote($item[0]))
                ->where($this->db->quoteName('element') . ' = ' . $this->db->quote($item[2]));

            if ($item[1] !== '') {
                $query->where($this->db->quoteName('folder') . ' = ' . $this->db->quote($item[1]));
            }

            if ((int) $this->db->setQuery($query)->loadResult() > 0) {
                $found[$item[3]] = $item[3];
            }
        }

        // Warp (YOOtheme Joomla 3 templates) ships inside the template folder.
        foreach ((array) glob(JPATH_SITE . '/templates/*/warp', GLOB_ONLYDIR) as $dir) {
            $found['Warp'] = 'Warp (templates/' . basename(\dirname($dir)) . ')';
        }

        return array_values($found);
    }

    private function sectionFiles()
    {
        $lines = ['## SEO and server files', ''];

        // robots.txt
        $robotsRaw = $this->readRootFile('robots.txt');
        $robots    = $robotsRaw === null ? null : $this->truncate($this->compressRuns($robotsRaw, [$this, 'robotsKey']));
        $lines[] = '### robots.txt';
        $lines[] = '';
        $lines   = array_merge($lines, $robots === null ? ['- No robots.txt file at the site root.'] : $this->codeBlock($robots));
        $lines[] = '';

        // Sitemaps
        $sitemaps = [];

        if ($robotsRaw !== null && preg_match_all('/^\s*Sitemap:\s*(\S+)/mi', $robotsRaw, $matches)) {
            $sitemaps = $matches[1];
        }

        foreach (['sitemap.xml', 'sitemap_index.xml'] as $file) {
            if (is_file(JPATH_ROOT . '/' . $file)) {
                $sitemaps[] = $this->siteUrl . $file;
            }
        }

        $lines[] = '### Sitemap';
        $lines[] = '';
        $lines[] = $sitemaps ? '- ' . implode("\n- ", array_unique($sitemaps)) : '- No sitemap declared in robots.txt or found at the site root (it may be generated by an extension).';
        $lines[] = '';

        // .htaccess
        $lines[] = '### .htaccess';
        $lines[] = '';

        if ($this->param('include_htaccess', 1)) {
            $htaccess = $this->readRootFile('.htaccess');

            if ($htaccess !== null) {
                $htaccess = $this->truncate($this->compressRuns($htaccess, [$this, 'htaccessKey']));
            }

            if ($htaccess === null) {
                $lines[] = is_file(JPATH_ROOT . '/htaccess.txt')
                    ? '- No .htaccess file: only the default htaccess.txt is present (or the server does not use Apache).'
                    : '- No .htaccess file at the site root.';
            } else {
                $lines = array_merge($lines, $this->codeBlock($htaccess, 'apache'));
            }
        } else {
            $lines[] = '- Not included (plugin setting).';
        }

        return $lines;
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function query()
    {
        return method_exists($this->db, 'createQuery') ? $this->db->createQuery() : $this->db->getQuery(true);
    }

    private function param($name, $default)
    {
        return (int) $this->params->get($name, $default);
    }

    private function tableExists($name)
    {
        $real = str_replace('#__', $this->prefix, $name);

        return \in_array($real, (array) $this->db->getTableList(), true);
    }

    private function isPluginEnabled($folder, $element)
    {
        $query = $this->query()
            ->select($this->db->quoteName('enabled'))
            ->from($this->db->quoteName('#__extensions'))
            ->where($this->db->quoteName('type') . ' = ' . $this->db->quote('plugin'))
            ->where($this->db->quoteName('folder') . ' = ' . $this->db->quote($folder))
            ->where($this->db->quoteName('element') . ' = ' . $this->db->quote($element));

        return (bool) $this->db->setQuery($query)->loadResult();
    }

    private function defaultSiteLanguage()
    {
        $query = $this->query()
            ->select($this->db->quoteName('params'))
            ->from($this->db->quoteName('#__extensions'))
            ->where($this->db->quoteName('element') . ' = ' . $this->db->quote('com_languages'))
            ->where($this->db->quoteName('type') . ' = ' . $this->db->quote('component'));

        $params = json_decode((string) $this->db->setQuery($query)->loadResult());

        return isset($params->site) ? $params->site : '';
    }

    private function isCore($ext)
    {
        $helper = '\\Joomla\\CMS\\Extension\\ExtensionHelper';

        if (class_exists($helper) && method_exists($helper, 'checkIfCoreExtension')) {
            return $helper::checkIfCoreExtension($ext->type, $ext->element, (int) $ext->client_id, (string) $ext->folder);
        }

        // Joomla 3: core extensions are installed with an ID below 10000.
        return (int) $ext->extension_id < 10000;
    }

    private function listFiles($dir)
    {
        if (!is_dir($dir)) {
            return [];
        }

        $files    = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));

        foreach ($iterator as $file) {
            if ($file->isFile() && \in_array(strtolower($file->getExtension()), ['php', 'css', 'js', 'xml'], true)) {
                $files[] = str_replace('\\', '/', substr($file->getPathname(), \strlen($dir) + 1));
            }

            if (\count($files) >= self::MAX_OVERRIDES) {
                $files[] = '… (list truncated)';
                break;
            }
        }

        sort($files);

        return $files;
    }

    private function readRootFile($name)
    {
        $path = JPATH_ROOT . '/' . $name;

        if (!is_file($path) || !is_readable($path)) {
            return null;
        }

        $content = (string) file_get_contents($path, false, null, 0, self::MAX_READ_SIZE);

        return rtrim($content);
    }

    /**
     * Keeps the first lines of each long run of similar lines and summarises the others:
     * hundreds of redirections or blocked user agents hide the rest of the file.
     *
     * @param string   $content The file content
     * @param callable $keyFn   Returns a grouping key for a line, or null if the line is not grouped
     */
    private function compressRuns($content, $keyFn)
    {
        $lines  = explode("\n", str_replace("\r", '', $content));
        $output = [];
        $buffer = [];
        $key    = null;
        $flush  = function () use (&$output, &$buffer, &$key) {
            // Short runs are kept as they are: only long lists are summarised.
            if (\count($buffer) > self::MIN_RUN) {
                $output   = array_merge($output, \array_slice($buffer, 0, self::LINES_KEPT));
                $output[] = '# … ' . (\count($buffer) - self::LINES_KEPT) . ' more similar lines (' . $key . ') omitted by the AI Context plugin';
            } else {
                $output = array_merge($output, $buffer);
            }

            $buffer = [];
        };

        foreach ($lines as $line) {
            $lineKey = \call_user_func($keyFn, $line);

            if ($lineKey === null) {
                $flush();
                $key      = null;
                $output[] = $line;
                continue;
            }

            if ($lineKey !== $key) {
                $flush();
                $key = $lineKey;
            }

            $buffer[] = $line;
        }

        $flush();

        return implode("\n", $output);
    }

    public function htaccessKey($line)
    {
        if (preg_match('/^\s*(Redirect|RedirectPermanent|RedirectMatch|RedirectTemp)\s/i', $line)) {
            return 'redirect rules';
        }

        if (preg_match('/^\s*RewriteCond\s+(%\{[A-Z_:]+\})/i', $line, $m)) {
            return 'RewriteCond ' . strtoupper($m[1]);
        }

        if (preg_match('/^\s*Require\s+not\s+ip\s/i', $line)) {
            return 'blocked IP addresses';
        }

        return null;
    }

    public function robotsKey($line)
    {
        return preg_match('/^\s*User-agent\s*:/i', $line) ? 'User-agent' : null;
    }

    /**
     * Cuts a file that is still too long at the end of a line, and says so.
     */
    private function truncate($content)
    {
        if (\strlen($content) <= self::MAX_FILE_SIZE) {
            return $content;
        }

        $cut = substr($content, 0, self::MAX_FILE_SIZE);
        $end = strrpos($cut, "\n");

        return ($end !== false ? substr($cut, 0, $end) : $cut) . "\n# … file truncated by the AI Context plugin (" . round(\strlen($content) / 1024) . ' KB in total)';
    }

    private function codeBlock($content, $lang = '')
    {
        return array_merge(['```' . $lang], explode("\n", str_replace("\r", '', $content)), ['```']);
    }

    private function table(array $headers, array $rows)
    {
        $lines   = [];
        $lines[] = '| ' . implode(' | ', $headers) . ' |';
        $lines[] = '|' . str_repeat(' --- |', \count($headers));

        foreach ($rows as $row) {
            $cells   = array_map([$this, 'cell'], $row);
            $lines[] = '| ' . implode(' | ', $cells) . ' |';
        }

        return $lines;
    }

    private function cell($value)
    {
        return str_replace(['|', "\n", "\r"], ['\\|', ' ', ''], (string) $value);
    }

    private function flag($value)
    {
        if ($value === true || $value === 1 || $value === '1') {
            return 'yes (1)';
        }

        if ($value === false || $value === 0 || $value === '0') {
            return 'no (0)';
        }

        return $this->clean((string) $value);
    }

    private function clean($value)
    {
        return trim(preg_replace('/\s+/', ' ', strip_tags((string) $value)));
    }
}
