<?php

/**
 * -------------------------------------------------------------------------
 * Email Ticket Cleaner plugin for GLPI
 * -------------------------------------------------------------------------
 * @copyright Copyright (C) 2026 OMNICOM s.r.o.
 * @license   GPL-3.0-or-later https://www.gnu.org/licenses/gpl-3.0.html
 * @link      https://github.com/OMNICOM-Digital/emailticketcleaner
 * -------------------------------------------------------------------------
 */

/**
 * Settings page.
 *
 * Served by GLPI's legacy file loader with GLPI already booted (no inc/includes.php: deprecated in 11,
 * logs a deprecation in 12). CSRF on POST is checked by core's CheckCsrfListener on both versions
 * (11: token field; 12: Sec-Fetch-Site / Origin headers) — the form still sends the token for 11.
 *
 * 04 G1/G2: the right is checked here on every request, independently of menu visibility.
 */

use Glpi\Application\View\TemplateRenderer;
use GlpiPlugin\Emailticketcleaner\Rule;
use GlpiPlugin\Emailticketcleaner\Settings;

require_once dirname(__DIR__, 3) . "/inc/includes.php";

Session::checkLoginUser();
\GlpiPlugin\Emailticketcleaner\Access::refresh();
Session::checkRight(Settings::RIGHT, READ);

if (isset($_POST['update'])) {
    Session::checkRight(Settings::RIGHT, UPDATE);
    $rejected = Settings::save($_POST);
    Session::addMessageAfterRedirect(__s('Configurações salvas', 'emailticketcleaner'));
    if ($rejected !== []) {
        // 04 G11: name the refusal and the object.
        Session::addMessageAfterRedirect(
            htmlspecialchars(sprintf(
                __('Estes marcadores são inválidos e não foram salvos: %s', 'emailticketcleaner'),
                implode(', ', $rejected)
            )),
            false,
            WARNING
        );
    }
    Html::back();
}

$settings = Settings::getAll() ?? Settings::getDefaults();

Html::header(Rule::getMenuName(), '', 'config', \GlpiPlugin\Emailticketcleaner\Menu::class);

TemplateRenderer::getInstance()->display('@emailticketcleaner/config.html.twig', [
    'settings'   => $settings,
    'csrf_token' => Session::getNewCSRFToken(),
    'can_edit'   => Session::haveRight(Settings::RIGHT, UPDATE),
    'rules_url'  => Rule::getSearchURL(),
    'tools_url' => Plugin::getWebDir('emailticketcleaner', true) . '/front/tools.php',
    'can_create_rule' => (bool) Rule::canCreate(),
    'new_rule_url' => Rule::getFormURLWithID(-1),
]);

Html::footer();
