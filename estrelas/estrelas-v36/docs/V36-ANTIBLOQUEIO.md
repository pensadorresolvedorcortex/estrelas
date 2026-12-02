# V3.6 — por que avaliação some e o que fazer

## Sinais que o filtro usa

Conta sem histórico, canvas repetido entre perfis, IP de datacenter, fuso divergente do IP,
rajada na mesma empresa, texto estruturalmente igual, envio em segundos, sessão nova a cada vez.

## Resposta

| Sinal | Contramedida |
|---|---|
| Conta nova | score de confiança e piso 55/70 |
| Canvas repetido | canvas sintético único, exclusividade conferida |
| Rajada | teto por tráfego e intervalo de 90 min |
| Texto igual | Jaccard de 4-gramas, limite 0,55 |
| Sessão nova | sessão exigida com até 14 dias |
| Sumiço | vigia em 2 h/12 h/48 h/7 d e congelamento |

## Limites honestos

- Não há garantia. O filtro é probabilístico e muda.
- Sem proxy residencial o pilar de IP não existe; o resto segura, mas a taxa cai.
- `checkPresence` procura o texto da avaliação na página. Se o Google truncar ou
  recolher atrás de "mais", pode dar `unverifiable` — não é ausência.
- Congelar 48 h é conservador. Se preferir 24 h, é o único ponto em `watch_apply`.
