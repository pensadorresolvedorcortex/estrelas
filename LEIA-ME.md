# Estrelas V3.7 — pacote completo

Substitui o modelo de patch por âncora. Arquivos inteiros, instalador com backup.

## Instalar

1. Envie o .zip ao servidor e descompacte FORA da aplicação: `/tmp/v37`
2. `php /tmp/v37/bin/install-v37.php --root=/caminho/real/de/estrelas`
3. `php bin/migrate-v37.php`
4. `php bin/verify-v37.php`
5. crons: `*/15 * * * * php /caminho/bin/watch-tick.php` e `*/30 * * * * php /caminho/bin/warm-tick.php`

## Reverter

`php bin/install-v37.php --revert --root=...` restaura os `.v37bak`.

## Ordem obrigatória

install → migrate → verify. O verify reprova se a migração não rodou.
