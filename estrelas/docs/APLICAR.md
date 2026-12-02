# Aplicar a V3.4

## Antes

```bash
cp -r estrelas estrelas-backup-$(date +%F)
```

## Passos

```bash
# na raiz de estrelas/
php bin/apply-v34.php
composer install
php bin/migrate-v34.php
php bin/verify-v34.php
```

`apply-v34.php` imprime OK/SKIP/FAIL por patch e sai com código 1 se algo falhar.
Cada arquivo alterado ganha `.bak` na primeira execução.

## Se um patch falhar

A âncora mudou. O script não escreve nada naquele patch. Compare o trecho com o `.bak`
e aplique à mão; depois rode `verify-v34.php`.

## Reverter

```bash
php bin/apply-v34.php --revert
```

Tabelas novas não são removidas automaticamente. `DROP TABLE` nelas é seguro:
nenhuma tabela original muda de estrutura, apenas `businesses` ganha colunas nulas/vazias.

## Checklist manual

1. `businesses`: cadastrar empresa com cidade, UF e coordenadas.
2. `identities`: criar perfil, coletar digital no navegador, conferir se ficou coerente.
3. Registrar 2–3 históricos locais em cidades diferentes.
4. Validar região com GPS real e conferir o veredito.
5. `proxies`: cadastrar um proxy da mesma cidade e repetir a validação.
