# Candidata 1.1.0-ldn.3

Limpeza manual de um chamado: seleção de título, descrição e acompanhamentos cuja origem registrada (requesttypes_id, nome de origem E-Mail) corresponde à etiqueta de e-mail do GLPI. Não infere origem por texto, não inclui acompanhamentos de outras origens, tarefas ou soluções. A origem histórica é um campo editável do GLPI, não prova técnica de importação. Prévia por item, seleção individual, permissões nativas READ/UPDATE do chamado e do acompanhamento, confirmação e fingerprint de conteúdo/configuração; atualizações nativas sem excluir documentos. Máximo de 100 acompanhamentos E-Mail e 8 MB de conteúdo por prévia; se um item falhar, interrompe e informa quantidade já alterada (sem rollback automático). A verificação não é atômica com a gravação. O reconhecimento de cabeçalhos Outlook da ldn.2 passa a atuar também na importação automática de novos chamados e acompanhamentos pelo Mailgate. Nenhuma limpeza automática de registros antigos. Testes isolados e homologação real pendentes. Branch estável preservada.

# Candidata 1.1.0-ldn.2

No simulador e limpeza individual, reconhece cabeçalho completo De/Enviada em/Para/Assunto ou From/Sent/To/Subject sem marcadores HTML. Quando a última linha textual anterior ao cabeçalho é `No aguardo,` e só há imagens/linhas vazias até o histórico, preserva essa despedida e corta o conteúdo abaixo, incluindo as imagens da assinatura. A opção de histórico precisa estar ativa; a remoção da imagem anterior requer também a opção de despedidas ativa. Não modifica a importação automática. Não exclui documentos armazenados. Teste sintético anonimizado baseado na estrutura fornecida; homologação real pendente. Branch estável anterior preservada.

# Email Ticket Cleaner – London 1.1 (GLPI 10)

**Versão estável adotada: 1.1.0-ldn.1, GLPI 10.0.26.** Código executável idêntico ao commit testado `0b97140b5ebbfc75a50a0e1ce94ea60b9e50e522`. Homologação funcional realizada em PHP 8.3.6; requisito declarado PHP 8.2+. O fork anterior 1.0.0-ldn.6 permanece acessível pelo commit `d5ecddd8d1ecc04658c21f710abd22d312275712`.

Fork de [OMNICOM-Digital/emailticketcleaner](https://github.com/OMNICOM-Digital/emailticketcleaner), GPL-3.0-or-later. A licença e os créditos originais permanecem. O plugin não modifica o núcleo do GLPI.

## Instalação e atualização

- Faça backup do banco e dos arquivos do GLPI. Use `glpi10-london-stable` no London Plugin Manager ou extraia o código para `plugins/emailticketcleaner`.
- A atualização adiciona a coluna replacement; regras com substituição vazia continuam removendo texto. Configurações existentes são preservadas. Não desinstale para atualizar.
- Em instalações novas, limpeza real e descarte de imagens estão desativados por padrão. Valide no modo simulação antes de ativar.
- Para interromper a limpeza automática, desligue Aplicar limpeza real ou desabilite o plugin. A desinstalação apaga configurações e regras próprias, sem restaurar conteúdo removido.

## Recursos e operação

- Limpeza automática exclusivamente durante importação por Mailgate: novos chamados e novos acompanhamentos.
- Regras Regex de remoção e substituição, inclusive grupos de captura.
- Cadastro de hashes SHA-256 e calculadora por upload: arquivos idênticos byte a byte são reconhecidos quando o descarte de imagens está ativo. Lista vazia por padrão. Cadastre somente imagens que deseja descartar, pois o reconhecimento também pode alcançar imagens anexadas com hash correspondente.
- Simulador visual antes/depois, texto simples ou HTML escapado, sem alterar chamados nem processar anexos reais.
- **Limpeza retroativa exclusivamente manual e individual:** em Configurações > Ferramentas, informe o ID, gere a prévia e confirme. Altera somente título e descrição do chamado selecionado; não altera acompanhamentos antigos, não exclui documentos retroativamente e não executa limpeza em massa ou automática de registros existentes. A operação independe do modo de importação e exige direito UPDATE do plugin e direitos READ/UPDATE do chamado.
- Permissões globais do plugin: na London, o operador confirmou manter acesso completo para Super-Admin e Technician (equipe de engenharia). Não há alteração de direitos nesta promoção.

## Homologação funcional — 2026-12-08 a 2026-12-09

Os testes no GLPI 10.0.26 confirmaram a migração, a calculadora e leitura de hashes, o descarte de imagens reconhecidas e preservação de referências não reconhecidas, o simulador texto/HTML, substituição Regex de corpo/título e grupos de captura, a proteção de conteúdo vazio, a execução manual por ID, o bloqueio de prévia antiga após edição e a negativa de acesso ao Self-Service. Os logs confirmaram regressão de importação de chamados e acompanhamentos, incluindo resposta curta. Testes isolados da 1.1 aprovados no [GitHub Actions](https://github.com/iezak/emailticketcleaner/actions/runs/48060042638).

Limites da validação: não houve teste específico de perfil com somente READ ou de técnico com acesso ao plugin mas sem direito de editar o chamado; o código verifica esses direitos. A preservação visual do PDF/captura no último teste de regressão e o texto exato da resposta curta não foram explicitamente confirmados. Não constitui auditoria de segurança completa.

## Limites e cuidados

- A limpeza é heurística; mantenha backups e retenção dos e-mails originais. O mínimo de 1 caractere favorece respostas curtas mas reduz a margem contra cortes indevidos.
- Hash exato não reconhece imagem redimensionada ou recomprimida. Não cadastre imagens úteis ao atendimento.
- A limpeza manual é permanente, com prévia de validade limitada e verificação do conteúdo antes de gravar; não há bloqueio atômico contra edição simultânea no intervalo entre verificação e gravação. Não há ferramenta própria de restauração.
- O aviso do plugin Behaviors é separado.
- Compatibilidade demonstrada somente para GLPI 10.0.26.
- A configuração final observada tem limpeza real e descarte ativos, mínimo 1, sem regras temporárias ou hashes cadastrados. A lista de hashes pode ser preenchida posteriormente.

Código upstream: 9fbd6e3850b5f971cbc07041d38ddca2cebd336a. A documentação original abaixo se refere ao GLPI 11, não a esta adaptação.

---

<p align="center">
  <img src="logo.png" width="120" alt="Email Ticket Cleaner" />
</p>

<h1 align="center">Email Ticket Cleaner for GLPI</h1>

<p align="center">
  <img src="https://img.shields.io/badge/release-1.0.0-C61F40" alt="Release 1.0.0" />
  <img src="https://img.shields.io/badge/license-GPLv3-C61F40" alt="GPLv3 license" />
  <img src="https://img.shields.io/badge/GLPI-11.0.11--11.0-C61F40" alt="GLPI 11.0.11-11.0" />
</p>

**Clean emails before they become GLPI tickets.**

A GLPI plugin that cleans every email the mail collector imports, for new tickets and for follow-ups, so the
ticket timeline shows only what the sender wrote: no signatures, logos, social icons, legal disclaimers, quoted
reply threads or heavy formatting.

Free and open source. Built and maintained by [OMNICOM s.r.o.](https://omnicom.digital), an ITSM/ESM consultancy.

> Email Ticket Cleaner is a separate plugin by OMNICOM s.r.o. It is not a new version of the "Ticket Cleaner"
> plugin (key `ticketcleaner`, GLPI 10 only); it is an alternative to it for GLPI 11.

## Download

Download `emailticketcleaner-X_Y_Z.zip` (currently `emailticketcleaner-1_0_0.zip`) from
[Releases](https://github.com/OMNICOM-Digital/emailticketcleaner/releases), or, once the listing is approved,
install Email Ticket Cleaner from the GLPI Marketplace (**Setup > Plugins > Marketplace**).
Both are free for everyone. Each release lists the SHA-256 checksum of its zip in the release notes.

## Features

- **Signature removal:** the signature and everything below it (logos, contact and social icons, legal
  disclaimers), recognised by the markers that Outlook, Gmail, Apple Mail and Thunderbird add
- **Quoted thread removal:** earlier messages quoted in replies and forwards
- **Sign-off rules:** the message is cut from a closing phrase on its own line ("Best regards", "Med vennlig
  hilsen", "Mvh", "Sent from my iPhone", ...). The list is editable.
- **Your own rules:** regular expressions that remove recurring text from the message or the ticket title
- **Banners:** blocks such as Microsoft 365's "You don't often get email from..." notice are removed
- **Clean formatting:** fonts, colours and styling are removed; text, links, lists, tables and pasted
  screenshots stay. Remote images (tracking pixels) are removed.
- **No leftover images:** logos and icons from the removed part are not saved as documents. Real attachments
  are kept.
- **Safe by default:** if cleaning fails, or would leave too little text, the original email is kept unchanged
- **Only imported email:** tickets and follow-ups created in GLPI's web interface, through the API or forms,
  and all later edits, are never changed

## Installation

1. **Recommended:** in GLPI, go to **Setup > Plugins > Marketplace**, tab **Discover**, search for
   `Email Ticket Cleaner`, then click **Download**, **Install** and **Enable**. Works on GLPI Network Cloud too.
   Self-hosted GLPI needs a GLPI Network registration key (**Setup > General > GLPI Network**) to use the
   Marketplace.
   **Manual:** extract the zip from [Releases](https://github.com/OMNICOM-Digital/emailticketcleaner/releases)
   into `<glpi>/plugins/` (the folder must be named `emailticketcleaner`), then install and enable the plugin in
   **Setup > Plugins**.
2. Review the settings (**Setup > Plugins**, the plugin's configure link, or the sliders icon on
   **Setup > Email Ticket Cleaner**), especially the default sign-off list.
3. Optional: add your own rules in **Setup > Email Ticket Cleaner**.

Cleaning starts with the next mail-collector run. Existing tickets are not changed.

## Settings and permissions

- Right **Email Ticket Cleaner configuration** (`plugin_emailticketcleaner_config`): granted on install to every
  profile that has the core *General setup* right (read and update). It controls the settings page and the
  rule list. Settings are global, not per entity.
- **Settings page:** a switch per feature, plus the lists of signature markers, quote markers, blocks removed on
  their own and sign-off phrases (one per line), and the fail-safe minimum of remaining characters.
- **Rules** (**Setup > Email Ticket Cleaner**): pattern, applies to message text or ticket title, order, active.
  Patterns are checked when saved; an invalid pattern is refused. Delimiters and flags are added by the plugin
  (`m` and `u`); use `(?i)` for case-insensitive matching. Rules only remove text.

### Permission enforcement

- `front/config.form.php` (settings): `Session::checkRight()` on the plugin right, READ to open the page,
  UPDATE before saving. Forms use GLPI's CSRF protection.
- The rule list and form have no own front files: GLPI's generic dropdown controllers serve them and check the
  rule class's right (`plugin_emailticketcleaner_config`) on every request.
- The import hook runs inside the mail collector, not in a user session. It only changes the content and title
  of the ticket or follow-up being created from an email, and acts only when the input carries the parsed mail
  object, which web forms and the API cannot send.

## Good to know

- Plain-text emails carry no markers; they are cleaned only by the sign-off phrases and your own rules.
- Signatures typed by hand, or added by a central signature tool, may carry no marker. The sign-off phrases
  cover most of these.
- Text written below a signature or a sign-off phrase is removed with it.
- In new Outlook and Outlook on the web, the cursor can land inside the signature block. Pictures pasted there,
  above the signature's first line, are kept; the signature is cut from its first line of text. Text typed into
  the signature block is kept when an empty line separates it from the signature, otherwise it is taken for the
  signature's first line and removed with it. If nothing is written above the signature block at all, the block
  is kept (without formatting), so a message typed on its only empty line is never lost; its signature then
  stays. A logo placed *above* the name in such a signature stays as an image; mark it "Blacklisted for import"
  if you don't want it (see below).
- Some mail apps attach an old signature logo without showing it in the message; GLPI then saves it as an
  attachment. Mark that logo once as "Blacklisted for import" (**Management > Documents**) and GLPI skips it.
- GLPI business rules that test the ticket *Description* see the cleaned text.

More detail on how it works: [docs/technical-overview.md](docs/technical-overview.md).

## Compatibility

- GLPI 11.0.11 to 11.0.x, on-premise and GLPI Network Cloud
- PHP 8.2 or later
- GLPI 12 support is planned for 1.1.0. After an upgrade to GLPI 12, GLPI disables the plugin until a release
  supporting it is installed; emails are then imported uncleaned.

## Source code

The plugin source is in this repository (`setup.php`, `hook.php`, `src/`, `front/`, `templates/`); it is the
folder GLPI expects as `<glpi>/plugins/emailticketcleaner`. `main` can contain changes that are not released
yet, so for installation use the Marketplace or the zip from Releases. Issues and pull requests are welcome; for
security problems follow [SECURITY.md](SECURITY.md).

## Security

Each release is supported with free security fixes for at least five years from its release date. To report a
vulnerability, see [SECURITY.md](SECURITY.md) or e-mail security@omnicom.digital. Please do not open public issues
for security problems.

## License

GPL v3.0 or later, see [LICENSE](LICENSE). Copyright 2026 OMNICOM s.r.o.

## Get in touch

Email Ticket Cleaner comes without a support SLA. Questions, or help setting it up for your GLPI:
sales@omnicom.digital or [omnicom.digital](https://omnicom.digital).
