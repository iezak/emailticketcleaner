<?php
// London GLPI 10 compatibility layer. GPL-3.0-or-later.
namespace GlpiPlugin\Emailticketcleaner;

use Glpi\Plugin\Hooks;
use ProfileRight;
use Session;
use Throwable;

final class Access
{
    /**
     * Read ONLY the current authenticated central profile's existing right.
     * Do not grant rights, modify profiles, use core-config as a fallback,
     * or trust a profile identifier supplied by a request.
     */
    public static function refresh(): void
    {
        $profile = $_SESSION['glpiactiveprofile'] ?? null;
        if (!is_array($profile)) {
            return;
        }
        $id = (int) ($profile['id'] ?? 0);
        $_SESSION['glpiactiveprofile'][Settings::RIGHT] = 0;
        if (empty($_SESSION['glpiID']) || $id <= 0
            || ($profile['interface'] ?? '') !== 'central'
            || empty($_SESSION['glpiprofiles'][$id]['entities'])) {
            return;
        }
        try {
            $rights = ProfileRight::getProfileRights($id, [Settings::RIGHT]);
            $_SESSION['glpiactiveprofile'][Settings::RIGHT] = (int) ($rights[Settings::RIGHT] ?? 0);
        } catch (Throwable $e) {
            // Fail closed. Existing tickets and imports are unaffected.
            Log::write('Access', 'rights-read-failed', ['error' => get_class($e)]);
        }
    }

    public static function registerMenu(): void
    {
        global $PLUGIN_HOOKS;
        self::refresh();
        if (!empty($_SESSION['glpiID']) && Session::haveRight(Settings::RIGHT, READ)) {
            $PLUGIN_HOOKS[Hooks::CONFIG_PAGE]['emailticketcleaner'] = 'front/config.form.php';
            $PLUGIN_HOOKS[Hooks::MENU_TOADD]['emailticketcleaner'] = ['config' => Menu::class];
        } else {
            unset($PLUGIN_HOOKS[Hooks::CONFIG_PAGE]['emailticketcleaner']);
            unset($PLUGIN_HOOKS[Hooks::MENU_TOADD]['emailticketcleaner']);
        }
    }
}
