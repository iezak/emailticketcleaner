<?php
// London GLPI 10 compatibility layer. GPL-3.0-or-later.
namespace GlpiPlugin\Emailticketcleaner;

use CommonGLPI;
use Plugin;
use Session;

final class Menu extends CommonGLPI
{
    public static function getMenuName()
    {
        return 'Email Ticket Cleaner';
    }

    public static function getIcon()
    {
        return 'ti ti-mail-cog';
    }

    public static function getMenuContent()
    {
        if (!Session::haveRight(Settings::RIGHT, READ)) {
            return false;
        }
        $base = Plugin::getWebDir('emailticketcleaner', false);
        $links = ['search' => $base . '/front/rule.php'];
        if (Rule::canCreate()) {
            $links['add'] = $base . '/front/rule.form.php?id=-1';
        }
        return [
            'title' => self::getMenuName(),
            'page' => $base . '/front/config.form.php',
            'icon' => self::getIcon(),
            'links' => $links,
        ];
    }
}
