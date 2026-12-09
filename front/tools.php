<?php
// GPL-3.0-or-later. GLPI 10 authenticated preview and explicit single-ticket cleanup.
use Glpi\Toolbox\Sanitizer;
use Glpi\RichText\RichText;
use GlpiPlugin\Emailticketcleaner\Access;
use GlpiPlugin\Emailticketcleaner\Settings;
use GlpiPlugin\Emailticketcleaner\RuleRepository;
use GlpiPlugin\Emailticketcleaner\HashImages;
use GlpiPlugin\Emailticketcleaner\ManualPreview;
use GlpiPlugin\Emailticketcleaner\TicketCleanup;
use GlpiPlugin\Emailticketcleaner\Log;
use GlpiPlugin\Emailticketcleaner\Menu;

require_once dirname(__DIR__, 3) . '/inc/includes.php';
Session::checkLoginUser();
Access::refresh();
Session::checkRight(Settings::RIGHT, READ);

function etc_tools_e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function etc_tools_token(): string {
    return '<input type="hidden" name="_glpi_csrf_token" value="'.etc_tools_e(Session::getNewCSRFToken()).'">';
}
function etc_tools_post(string $key): string {
    return is_string($_POST[$key] ?? null) ? Sanitizer::unsanitize($_POST[$key]) : '';
}
function etc_tools_preview(string $old, string $title, array $p, bool $html): void {
    echo '<div class="row g-3 mb-3">';
    foreach (['Antes'=>[$title,$old], 'Depois'=>[$p['title'],$p['body']]] as $label=>$values) {
        echo '<div class="col-md-6"><div class="card p-3"><h3>'.etc_tools_e($label).'</h3><strong>'.etc_tools_e($values[0]).'</strong>';
        echo '<pre style="white-space:pre-wrap;overflow-wrap:anywhere">'.etc_tools_e(ManualPreview::display($values[1],$html)).'</pre>';
        echo '<details><summary>Ver conteúdo original/HTML</summary><pre style="white-space:pre-wrap;overflow-wrap:anywhere">'.etc_tools_e($values[1]).'</pre></details></div></div>';
    }
    echo '</div><p>Operações: '.etc_tools_e(implode(', ',array_unique($p['applied']))).'</p>';
    if (!$p['safe']) { echo '<div class="alert alert-warning">Proteção acionada: conteúdo original preservado.</div>'; }
}
$action = etc_tools_post('action');
$settings = Settings::getAll();
$rules = $settings === null ? [] : RuleRepository::getActiveRules();
$can_write = (bool) Session::haveRight(Settings::RIGHT, UPDATE);
$preview = null;
$notice = '';
$hash = null;
$ticket = null;
$entries = [];
$scope = $action === 'ticket_preview' ? TicketCleanup::scope($_POST['scope'] ?? []) : TicketCleanup::DEFAULT_SCOPE;
$old = $title = '';
$html = false;
$token = null;
$ticket_id = filter_var($_POST['ticket_id'] ?? '', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
try {
    if ($action === 'hash') {
        Session::checkRight(Settings::RIGHT, UPDATE);
        $file = $_FILES['image'] ?? [];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK && is_string($file['tmp_name'] ?? null)
            && is_uploaded_file($file['tmp_name'])) {
            $hash = HashImages::digest($file['tmp_name']);
        }
        if ($hash === null) { $notice = 'Imagem inválida ou maior que 20 MB.'; }
    } elseif ($action === 'simulate' && $settings !== null) {
        $old = etc_tools_post('body');
        $title = etc_tools_post('title');
        $html = etc_tools_post('format') === 'html';
        $preview = ManualPreview::calculate($old,$title,$html,$settings,$rules);
    } elseif (in_array($action, ['ticket_preview','ticket_apply'], true) && $settings !== null) {
        Session::checkRight(Settings::RIGHT, UPDATE);
        if (!$ticket_id) { throw new RuntimeException('Informe um ID de chamado válido.'); }
        if ($action === 'ticket_apply') {
            $saved = $_SESSION['etc_manual_preview'] ?? [];
            unset($_SESSION['etc_manual_preview']);
            if (etc_tools_post('confirm') !== '1' || !is_string($saved['token'] ?? null)
                || !hash_equals($saved['token'],etc_tools_post('preview_token'))
                || ($saved['expires'] ?? 0) < time() || ($saved['id'] ?? 0) !== $ticket_id) {
                throw new RuntimeException('stale-preview');
            }
            $scope = TicketCleanup::scope($saved['scope'] ?? []);
            $entries = TicketCleanup::plan($ticket_id,$scope,$settings,$rules);
            if (!hash_equals((string)($saved['fingerprint'] ?? ''),TicketCleanup::fingerprint($ticket_id,$scope,$entries,$settings,$rules))) {
                throw new RuntimeException('stale-preview');
            }
            $selected = TicketCleanup::selected($entries,$_POST['selected'] ?? []);
            $result = TicketCleanup::apply($ticket_id,$selected,$scope,$settings,$rules);
            if (!$result['complete']) {
                $notice = 'Limpeza interrompida. Itens atualizados: '.count($result['done']).' de '.count($selected).'. Confira o chamado e gere nova prévia. Alterações já realizadas não foram revertidas.';
                $entries = [];
            } else {
                Session::addMessageAfterRedirect('Limpeza manual concluída: '.count($result['done']).' item(ns). Confira o chamado.');
                $ticket = new Ticket();
                $ticket->check($ticket_id,READ);
                Html::redirect($ticket->getLinkURL());
            }
        } else {
            unset($_SESSION['etc_manual_preview']);
            $entries = TicketCleanup::plan($ticket_id,$scope,$settings,$rules);
            if (array_filter($entries,static fn($e)=>$e['changed']) !== []) {
                $token = bin2hex(random_bytes(24));
                $_SESSION['etc_manual_preview'] = ['token'=>$token,'id'=>$ticket_id,'scope'=>$scope,
                    'fingerprint'=>TicketCleanup::fingerprint($ticket_id,$scope,$entries,$settings,$rules),'expires'=>time()+600];
            } else {
                $notice = 'Nenhum conteúdo elegível precisa de limpeza. Acompanhamentos sem origem E-Mail ou sem permissão de edição não são incluídos.';
            }
        }
    }
} catch (Throwable $e) {
    // No raw exception detail, mail or document content in logs.
    $notice = 'Não foi possível concluir a operação. Verifique os dados e gere nova prévia.';
    Log::write('tools','error',['exception'=>$e::class]);
    $token = null;
    $entries = [];
}
Html::header('Ferramentas Email Ticket Cleaner', '', 'config', Menu::class);
$base = Plugin::getWebDir('emailticketcleaner',true);
echo '<div class="container-fluid"><h2>Ferramentas de limpeza</h2><p><a href="'.etc_tools_e($base.'/front/config.form.php').'">Voltar às configurações</a></p>';
if ($notice !== '') { echo '<div class="alert alert-warning">'.etc_tools_e($notice).'</div>'; }
if ($settings === null) { echo '<div class="alert alert-warning">Configuração indisponível.</div>'; }
echo '<div class="card p-3 mb-3"><h3>Simulador visual</h3><p>Não altera chamados. Exibe texto e HTML escapado; não lê anexos nem carrega imagens externas.</p><form method="post">'.etc_tools_token().'<input type="hidden" name="action" value="simulate">';
echo '<label>Título</label><input class="form-control mb-2" name="title" value="'.etc_tools_e($action==='simulate'?$title:'').'">';
echo '<label>Formato</label><select class="form-select mb-2" name="format"><option value="text">Texto simples</option><option value="html"'.($action==='simulate'&&$html?' selected':'').'>HTML original do e-mail</option></select>';
echo '<label>Conteúdo</label><textarea class="form-control mb-2" rows="8" name="body">'.etc_tools_e($action==='simulate'?$old:'').'</textarea><button class="btn btn-primary">Simular</button></form>';
if ($action==='simulate' && $preview!==null) { etc_tools_preview($old,$title,$preview,$html); }
echo '</div>';
if ($can_write) {
    echo '<div class="card p-3 mb-3"><h3>Calculadora SHA-256</h3><p>Envie um logo PNG, JPEG, GIF, BMP ou WebP (até 20 MB). O arquivo não será cadastrado nem armazenado pelo plugin. Copie o hash e cole na lista de imagens ignoradas nas configurações.</p><form method="post" enctype="multipart/form-data">'.etc_tools_token().'<input type="hidden" name="action" value="hash"><input class="form-control mb-2" type="file" name="image" accept="image/png,image/jpeg,image/gif,image/bmp,image/webp" required><button class="btn btn-primary">Calcular hash</button></form>';
    if ($hash!==null) { echo '<label>SHA-256</label><input readonly class="form-control" value="'.etc_tools_e($hash).'">'; }
    echo '</div><div class="card p-3 mb-3"><h3>Limpeza manual de chamado antigo</h3><p>Um chamado por vez. Apenas título, descrição e acompanhamentos com origem E-Mail. Não altera acompanhamentos manuais, soluções, tarefas, documentos ou anexos. Faça backup antes; alterações são permanentes. Funciona independentemente do modo de importação.</p><form method="post">'.etc_tools_token().'<input type="hidden" name="action" value="ticket_preview"><label>ID interno do chamado</label><input class="form-control mb-2" type="number" min="1" name="ticket_id" value="'.etc_tools_e($ticket_id?(string)$ticket_id:'').'" required>';
    foreach (['title'=>'Título do chamado','description'=>'Descrição do chamado','email'=>'Acompanhamentos com origem E-Mail'] as $key=>$label) {
        echo '<label class="d-block"><input type="checkbox" name="scope[]" value="'.$key.'"'.(in_array($key,$scope,true)?' checked':'').'> '.etc_tools_e($label).'</label>';
    }
    echo '<button class="btn btn-primary mt-2">Gerar prévia</button></form>';
    if ($entries!==[]) {
        if ($token!==null) {
            echo '<form method="post">'.etc_tools_token().'<input type="hidden" name="action" value="ticket_apply"><input type="hidden" name="ticket_id" value="'.(int)$ticket_id.'"><input type="hidden" name="preview_token" value="'.etc_tools_e($token).'">';
        }
        foreach ($entries as $entry) {
            $label = $entry['type']==='ticket' ? 'Título e descrição (conforme seleção)' : 'Acompanhamento E-Mail #'.$entry['id'];
            echo '<div class="border rounded p-3 mt-3"><h4>'.etc_tools_e($label).'</h4>';
            if ($entry['changed'] && $token!==null) {
                echo '<label><input type="checkbox" name="selected[]" value="'.etc_tools_e($entry['key']).'" checked> Aplicar limpeza neste item</label>';
            } else {
                echo '<p class="text-muted">Sem alterações elegíveis.</p>';
            }
            etc_tools_preview($entry['old'],$entry['title'],$entry['preview'],$entry['html']);
            echo '</div>';
        }
        if ($token!==null) {
            echo '<label class="d-block mt-3"><input type="checkbox" name="confirm" value="1" required> Conferi todas as prévias e autorizo alterar os itens selecionados deste chamado.</label><button class="btn btn-danger mt-2">Aplicar limpeza manual</button></form>';
        }
    }
    echo '</div>';
}
echo '</div>';
Html::footer();
