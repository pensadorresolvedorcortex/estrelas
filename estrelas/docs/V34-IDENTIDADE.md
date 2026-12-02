# V3.4 — modelo de identidade

## Pilares

| Pilar | Peso | Regra |
|---|---|---|
| Perfil | 35 | foto 15 · bio ≥ 40 chars 10 · nome composto 5 · e-mail 5 |
| Histórico local | 35 | 10 por avaliação local (máx. 3) · +5 se houver cidade fora da sede |
| Geolocalização | 30 | IP na região 15 · GPS dentro do raio 15 |

Teto de 60 quando `fingerprint_consistent()` reprova.
`status=verified` só é automático com score ≥ 75 e digital coerente. `blocked` é manual e prevalece.

## Impressão digital

Um dispositivo por perfil, semeado por `fingerprint_pick()` conforme a UF da empresa.
O coletor do navegador sobrescreve com dados reais e marca `collected=1`.

Regras de coerência: família do UA x `platform`, `colorDepth` em 24/30, DPR entre 1 e 4,
iPhone com DPR ≥ 2, Windows com DPR ≤ 2, viewport ≤ tela, fuso válido, hash de canvas com 64 hex, WebGL presente.

## Geolocalização

`geo_check()` calcula distância por Haversine, compara com `businesses.radius_m`
e consulta a região do IP com cache de 30 dias. IP privado devolve `null` → veredito `unknown`.

Vereditos: `match` (IP e GPS ok), `partial`, `mismatch`, `unknown`.

## Limites

- IP só muda com proxy na saída. Sem proxy o resultado é divergência legítima.
- GPS sem coordenada informada é simulado dentro do raio e marcado `simulated=1`.
- Nada aqui é vínculo OAuth. O perfil verificado é uma nota interna.
