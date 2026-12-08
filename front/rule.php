<?php
// GPL-3.0-or-later; GLPI 10 compatibility controller.
require_once dirname(__DIR__, 3) . "/inc/includes.php";
Session::checkLoginUser();
\GlpiPlugin\Emailticketcleaner\Access::refresh();
Session::checkRight(\GlpiPlugin\Emailticketcleaner\Settings::RIGHT, READ);
$dropdown = new \GlpiPlugin\Emailticketcleaner\Rule();
// Explicit toolbar: GLPI 10's generic dropdown header does not resolve
// this plugin's custom menu consistently. Keep the standard search list.
Html::header($dropdown::getTypeName(2), '', 'config', \GlpiPlugin\Emailticketcleaner\Menu::class);
$base = Plugin::getWebDir('emailticketcleaner', true);
echo '<div class="d-flex gap-2 flex-wrap mb-3">';
if ($dropdown::canCreate()) {
    echo '<a class="btn btn-primary" href="' . htmlspecialchars($base . '/front/rule.form.php?id=-1', ENT_QUOTES, 'UTF-8') . '"><i class="ti ti-plus me-1"></i>Adicionar regra</a>';
}
echo '<a class="btn btn-outline-secondary" href="' . htmlspecialchars($base . '/front/config.form.php', ENT_QUOTES, 'UTF-8') . '"><i class="ti ti-settings me-1"></i>Configurações</a>';
echo '</div>';
Search::show(get_class($dropdown));
Html::footer();
