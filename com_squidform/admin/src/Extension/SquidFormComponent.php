<?php

/**
 * @package     SquidForm
 * @subpackage  com_squidform
 * @license     GNU General Public License version 2 or later
 */

namespace SquidForm\Component\SquidForm\Administrator\Extension;

use Joomla\CMS\Extension\BootableExtensionInterface;
use Joomla\CMS\Extension\MVCComponent;
use Psr\Container\ContainerInterface;
use SquidForm\Component\SquidForm\Administrator\Engine\LogFile;

\defined('_JEXEC') or die;

/**
 * Component entry point. SquidForm uses Joomla's standard MVC factory and
 * dispatcher; the form engine lives in Administrator\Engine.
 */
class SquidFormComponent extends MVCComponent implements BootableExtensionInterface
{
    public function boot(ContainerInterface $container): void
    {
        LogFile::register();
    }
}
