<?php

/**
 * @package     SquidForm
 * @subpackage  com_squidform
 * @license     GNU General Public License version 2 or later
 */

namespace SquidForm\Component\SquidForm\Administrator\Engine;

use Joomla\CMS\Log\Log;

\defined('_JEXEC') or die;

/**
 * Sends SquidForm's warnings and errors (Log category "squidform") to
 * administrator/logs/com_squidform.log.php (Joomla's log folder), so an admin
 * can see why an action failed. Before 1.1.0 nothing listened to that
 * category and the messages were lost.
 *
 * Registered once per request, by the component and by the system plugin.
 */
final class LogFile
{
    private static bool $done = false;

    public static function register(): void
    {
        if (self::$done) {
            return;
        }

        self::$done = true;
        Log::addLogger(['text_file' => 'com_squidform.log.php'], Log::ALL & ~Log::DEBUG, ['squidform']);
    }
}
