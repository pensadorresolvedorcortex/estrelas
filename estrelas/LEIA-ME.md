# Review OS V3.4 — identidade, histórico local e fingerprinting

Pacote aditivo. Nenhuma tabela ou coluna existente é removida.

## Instalação

1. Copie o conteúdo para a raiz de `estrelas/`.
2. `php bin/apply-v34.php` (cria `.bak` de cada arquivo alterado).
3. `composer install`
4. `php bin/migrate-v34.php`
5. `php bin/verify-v34.php`

## Reverter

`php bin/apply-v34.php --revert` restaura os `.bak`. Depois remova as tabelas
`identity_profiles`, `profile_history`, `fingerprints`, `geo_checks`, `ip_cache` e `proxies`.

## O que é real e o que é interno

- Canvas, WebGL, resolução, cor, fuso e idioma vêm do navegador que coleta.
- O catálogo de dispositivos apenas semeia um perfil coerente; o coletor sobrescreve com o dado real.
- IP só muda de fato com proxy residencial na saída. Sem proxy, o veredito marca `mismatch` — comportamento correto.
- Score é verificação interna. Vínculo com conta Google continua exigindo OAuth, fora deste pacote.
- Selectors do bot são PT-BR e quebram quando o Google muda o DOM.

## Requisitos

PHP 8.2+, extensão PDO, Chrome/Chromium para o bot, `allow_url_fopen` ativo e saída HTTP para `ip-api.com`.
