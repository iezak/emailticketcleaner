<?php
namespace Glpi\Plugin {
    final class Hooks { const CONFIG_PAGE = 'config_page'; const MENU_TOADD = 'menu_toadd'; }
}
namespace {
    define('READ', 1);
    class Session {
        public static function haveRight($name, $right) { return (int) ($_SESSION['glpiactiveprofile'][$name] ?? 0) & $right; }
    }
    class ProfileRight {
        public static array $data = [4 => 31, 6 => 31, 8 => 0];
        public static function getProfileRights($id, array $rights = []) {
            return ['plugin_emailticketcleaner_config' => self::$data[$id] ?? 0];
        }
    }
    require __DIR__.'/../src/Settings.php';
    require __DIR__.'/../src/Access.php';
    use GlpiPlugin\Emailticketcleaner\Access;
    use GlpiPlugin\Emailticketcleaner\Settings;
    function check($ok, $message) {
        if (!$ok) { fwrite(STDERR, "FAIL: $message\n"); exit(1); }
        echo "OK: $message\n";
    }
    $PLUGIN_HOOKS = [];
    $_SESSION = ['glpiID'=>10, 'glpiprofiles'=>[4=>['entities'=>[0]], 8=>['entities'=>[0]]],
        'glpiactiveprofile'=>['id'=>4,'interface'=>'central']];
    Access::registerMenu();
    check($_SESSION['glpiactiveprofile'][Settings::RIGHT]===31 && isset($PLUGIN_HOOKS['config_page']['emailticketcleaner']), 'refresh missing right for authorized profile');
    $_SESSION['glpiactiveprofile']=['id'=>8,'interface'=>'central',Settings::RIGHT=>31];
    Access::registerMenu();
    check($_SESSION['glpiactiveprofile'][Settings::RIGHT]===0 && !isset($PLUGIN_HOOKS['config_page']['emailticketcleaner']), 'remove stale right on profile switch');
    $_SESSION['glpiactiveprofile']=['id'=>6,'interface'=>'central',Settings::RIGHT=>31];
    Access::registerMenu();
    check($_SESSION['glpiactiveprofile'][Settings::RIGHT]===0, 'unassigned profile denied');
    $_SESSION['glpiactiveprofile']=['id'=>4,'interface'=>'helpdesk',Settings::RIGHT=>31];
    Access::registerMenu();
    check($_SESSION['glpiactiveprofile'][Settings::RIGHT]===0, 'helpdesk denied');
    unset($_SESSION['glpiID']);
    $_SESSION['glpiactiveprofile']=['id'=>4,'interface'=>'central',Settings::RIGHT=>31];
    Access::registerMenu();
    check($_SESSION['glpiactiveprofile'][Settings::RIGHT]===0, 'anonymous denied');
}
