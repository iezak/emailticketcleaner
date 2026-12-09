# London 1.1.0-ldn.3 — estável adotada em 2026-12-09

- Limpeza manual de título, descrição e acompanhamentos E-Mail por chamado, com prévia e seleção individual.
- Exclui acompanhamentos de outras origens, tarefas e soluções; revalida origem, vínculo e direitos nativos.
- Ativa reconhecimento textual de cabeçalhos Outlook também no Mailgate.
- Sem alteração de esquema, sem limpeza geral ou exclusão de documentos.
- Homologação funcional: descrição e acompanhamento E-Mail limpos em chamado real, autoria preservada, importação de resposta sem histórico e exclusão de acompanhamento manual da prévia confirmadas pelo operador.
- Testes isolados aprovados (run 48333359419). Promoção sem alteração de código executável; limites no README.

# London 1.1.0-ldn.2 — candidata histórica

- Reconhece histórico Outlook sem marcadores explícitos em prévia manual/simulador.
- Mantém `No aguardo,` como última linha quando seguido de imagem e cabeçalho confirmado; corta o restante. Não altera importação automática.
- Testes adicionais aprovados (run 48329461458); operador confirmou correção no chamado real.

# London 1.1.0-ldn.1 — estável adotada em 2026-12-09

- Regras com substituição de texto e grupos de captura.
- Cadastro de SHA-256 exato, calculadora e descarte de imagens conhecidas (sem exclusão por nome ou extensão).
- Simulação visual antes/depois e limpeza manual de título/descrição por ID, com autorização, CSRF e confirmação de prévia.
- Não exclui documentos retroativamente nem altera acompanhamentos antigos.
- Testes isolados aprovados (run 48060042638) e homologação funcional dos fluxos principais no GLPI 10.0.26. Limites da validação no README.
- Limpeza retroativa mantida manual, individual, com prévia e confirmação; sem limpeza em massa.
- Promoção sem alterações no código executável ou permissões.

# London — baseline estável 1.0.0-ldn.6 (2026-12-08)

- Homologação funcional concluída no GLPI 10.0.26, incluindo operações manuais confirmadas pelo operador.
- Pipeline automatizado ldn.6 aprovado: run 48056250861.
- Branch estável com o mesmo código executável homologado; somente documentação atualizada.
- Compatibilidade restrita ao GLPI 10.0.26. Limpeza heurística; backups e revisão de parâmetros recomendados.

# London RC1 — 1.0.0-ldn.6

- Exibe botão Adicionar regra na lista e nas configurações para perfis com permissão CREATE.
- Mantém o formulário e as verificações de autorização nativas do GLPI, sem alterar permissões ou dados.
- Adiciona retorno para configurações na lista. Homologação visual pendente.

# London RC1 — 1.0.0-ldn.5

- Prioriza marcadores explícitos de histórico e despedida antes de heurísticas de assinatura Outlook.
- Não usa linhas vazias como fronteira de assinatura quando o remetente escreveu dentro do bloco Signature.
- Aplica o mínimo configurado antes dos cortes; mantém proteção final e registra metadados adicionais quando o original é preservado.
- Testes sintéticos de respostas Outlook adicionados; o HTML exato do e-mail observado não foi reproduzido. Homologação real pendente.

# London RC1 — 1.0.0-ldn.4

- Adapta os marcadores de imagens `#tag#` do GLPI 10 ao mecanismo de limpeza.
- Restaura referências mantidas; descarta apenas imagens identificadas nas partes removidas quando a opção está habilitada.
- Registra `legacy_refs` e `attachments_dropped`; preserva anexos sem referência comprovada.
- Testes isolados para logos, capturas, PDFs, imagens avulsas e referências repetidas. Homologação real pendente.

# London RC1 — 1.0.0-ldn.3

- Corrige detecção da origem de e-mails no GLPI 10.0.26 após conversão de `_message` em string pelo Sanitizer.
- Exige a pilha real de `MailCollector::collect()` para impedir que campos enviados por formulário/API simulem uma importação.
- Registra metadados quando o coletor entrega uma estrutura inesperada, sem gravar conteúdo.
- Adiciona teste isolado de regressão da detecção de origem. Homologação real pendente.

# London RC1 — 1.0.0-ldn.2

- Recarrega a permissão própria do perfil central autenticado a partir do banco, sem conceder novas permissões.
- Registra menu de configuração após troca de perfil e adiciona acesso direto em Configurar.
- Mantém o modo de simulação e as configurações já gravadas.
- Teste de autorização isolado incluído. Homologação real pendente.

# London RC1 — 1.0.0-ldn.1

- Backport para GLPI 10.0.26: hooks, controladores front, CSRF, contrato de sanitização legado e regras.
- Simulação por padrão, anexos preservados, interface e despedidas PT-BR.
- Testes isolados adicionados; integração real ainda não homologada.

---

# Changelog

Release history of Email Ticket Cleaner. Releases are published under [Releases](https://github.com/OMNICOM-Digital/emailticketcleaner/releases), free for everyone.

## Support period and release convention

- **Support period:** every release receives security fixes for five years from its own release date, as shown on [Releases](https://github.com/OMNICOM-Digital/emailticketcleaner/releases). A security patch does not restart the period of the release it fixes. See [SECURITY.md](SECURITY.md).
- **Feature releases** (`1.x.0`): new features, other fixes, or newly supported GLPI versions (GLPI 12 is planned for 1.1.0).
- **Security patches** (`1.x.y`, y > 0): security fixes only, never mixed with features or other changes; each is published as a GitHub Release with a Security Advisory.
- **Tags** are the plain version number without a prefix (for example `1.0.0`), matching the version in `setup.php`. Release packages are named `emailticketcleaner-X_Y_Z.zip` (for example `emailticketcleaner-1_0_0.zip`).
- Entries prefixed **Security:** fix a vulnerability or close a security gap.

## 1.0.0 — 2026-11-27

First release. For GLPI 11.0.11 to 11.0.x, PHP 8.2 or later.

- Cleans emails imported by the mail collector, for new tickets and follow-ups; items created in GLPI, through the API or forms, and later edits are never changed
- Signature removal: the signature and everything below it, recognised by mail-client markers (Outlook web, new and mobile, Gmail, Apple Mail, Thunderbird, Edison)
- Outlook's signature block is cut where the signature text starts, not as a whole: screenshots pasted into the block above the signature are kept, and text typed into it is kept when an empty line or a signature card follows
- Quoted reply and forward threads removed
- Blocks removed on their own, such as the Microsoft 365 "You don't often get email from..." banner
- Sign-off phrases: cut from a closing phrase on its own line; editable list with English, Norwegian, Slovak and Czech defaults and mail-app footers
- Regex rules on the message text or the ticket title, remove-only, validated on save
- Formatting strip: keeps text, links, lists, tables and pasted screenshots; removes styles, fonts, colours, remote images and scripts
- Inline images from removed parts are not saved as documents; real attachments are kept
- Fail-safe: on any error, or when too little text would remain, the original email is kept unchanged
- Settings in GLPI's core configuration; own right `plugin_emailticketcleaner_config`, granted on install to profiles with the General setup right
- GLPI 12 code paths are included and tested offline; GLPI 12 is declared after live tests (planned 1.1.0)
