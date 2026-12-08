<?php
/**
 * @package     JCE
 * @subpackage  Editor.IPA
 *
 * @copyright   Copyright (c) 2026 Ryan Demmer. All rights reserved
 * @license     GNU General Public License version 2 or later; http://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 */

use Joomla\CMS\Application\AdministratorApplication;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Joomla\CMS\Log\Log;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

return new class() implements ServiceProviderInterface
{
    public function register(Container $container)
    {
        $container->set(
            InstallerScriptInterface::class,
            new class(
                $container->get(AdministratorApplication::class),
                $container->get(DatabaseInterface::class)
            ) implements InstallerScriptInterface
            {
                private AdministratorApplication $app;
                private DatabaseInterface $db;

                public function __construct(AdministratorApplication $app, DatabaseInterface $db)
                {
                    $this->app = $app;
                    $this->db = $db;
                }

                public function install(InstallerAdapter $parent): bool
                {
                    return true;
                }

                public function update(InstallerAdapter $parent): bool
                {
                    return true;
                }

                public function uninstall(InstallerAdapter $parent): bool
                {
                    return true;
                }

                public function preflight(string $type, InstallerAdapter $parent): bool
                {
                    if ($type == 'discover_install' || $type == 'uninstall') {
                        return true;
                    }

                    $xml = @simplexml_load_file(JPATH_ADMINISTRATOR . '/components/com_jce/jce.xml');

                    if (!$xml) {
                        throw new \RuntimeException('JCE Editor is not installed!');
                    }

                    $version = (string) $xml->version;

                    // unbuilt dev install
                    if (strpos($version, '@@') !== false) {
                        return true;
                    }

                    // plugin.js uses the ibis API, so 3.x only
                    if ((int) $version < 3) {
                        throw new \RuntimeException('This version of International Phonetic Alphabet requires JCE 3.0.0 or later');
                    }

                    return true;
                }

                public function postflight(string $type, InstallerAdapter $parent): bool
                {
                    if ($type == 'discover_install' || $type == 'uninstall') {
                        return true;
                    }

                    // remove legacy plugin
                    $plugin = PluginHelper::getPlugin('jce', 'editor-ipa');

                    if (is_object($plugin) && $plugin->id) {
                        $parent->uninstall($plugin->id);
                    }

                    return true;
                }
            }
        );
    }
};
