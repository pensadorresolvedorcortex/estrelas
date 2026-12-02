# V3.6 — sobrevivência de avaliação

Aplica sobre a V3.5.3. Aborta se não encontrar os marcadores.

## Ordem

1. `php bin/apply-v36.php`
2. `php bin/migrate-v34.php`
3. `php bin/verify-v36.php`
4. cron: `*/15 * * * * php /caminho/bin/watch-tick.php`

## Eixos

- **Confiança da conta** (`trust.php`): 25 perfil, 20 histórico, 15 sessão, 15 digital
  exclusiva, 15 idade, 10 sobrevivência. Piso 55; 70 para empresa de tráfego alto.
- **Digital exclusiva** (`fingerprint_gen.php`): combinação gerada e conferida contra
  colisão de canvas e de tripla tela+DPR+GPU. Canvas sintético, 64 hex, único por conta.
- **Governador por empresa** (`pacing.php`): teto diário por tráfego e intervalo mínimo de 90 min.
- **Similaridade** (`content.php`): Jaccard de 4-gramas contra as 20 últimas avaliações
  da mesma empresa. Acima de 0,55, recompõe.
- **Vigia** (`watch.php`): marcos em 2 h, 12 h, 48 h e 7 d. Ausência congela a conta 48 h.

## O que não é garantido

Permanência não é determinística. O sistema mede e reage; não impede o filtro.
Sem proxy residencial, o pilar de IP continua sendo o elo fraco.
