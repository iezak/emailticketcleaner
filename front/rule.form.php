<?php
// GPL-3.0-or-later; GLPI 10 compatibility controller.
require_once dirname(__DIR__, 3) . "/inc/includes.php";
Session::checkLoginUser();
\GlpiPlugin\Emailticketcleaner\Access::refresh();
Session::checkRight(\GlpiPlugin\Emailticketcleaner\Settings::RIGHT, READ);
$dropdown = new \GlpiPlugin\Emailticketcleaner\Rule();
require GLPI_ROOT . '/front/dropdown.common.form.php';
