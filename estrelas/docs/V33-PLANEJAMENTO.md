# V3.3 — Identity Hub e Regional Intelligence (planejamento, não implementado)

## Identity Hub
- Login e vinculação iniciados pelo próprio titular mediante Google OAuth 2.0 / OpenID Connect; escopos mínimos openid, email e profile.
- Importação de nome, e-mail, email_verified, foto quando fornecida e identificador sub. A autenticação não verifica experiência comercial nem a aprovação de uma avaliação.
- Biografia opcional fornecida pelo titular; acesso a contribuições pessoais pelo próprio Google Maps. Histórico geral de avaliações retirado dos requisitos. Não há API oficial de publicação de avaliações pessoais.
- Vinculação explícita, sem associar automaticamente contas pelo e-mail. Consentimento, revogação, isolamento por organização e auditoria sem segredos.
- Validar assinatura, emissor, audiência, expiração, state, nonce e PKCE; bibliotecas mantidas; cookies seguros; tokens empresariais separados e criptografados quando necessário.
- Estruturas propostas (não migradas): google_identities, google_connections, google_permissions, google_auth_events, google_consent_logs, google_sync_logs.
- Integração empresarial separada, sujeita à aprovação Google Business Profile e autorização do responsável.

## Regional Intelligence
- Cadastro de região do estabelecimento; registro de atendimentos reais e histórico regional comercial.
- Localização real do titular opcional, autorizada e minimizada; IP fornece apenas estimativa regional. Nenhuma exigência de localização para o consumidor avaliar uma experiência real.
- Não existe evidência de que IP, GPS, biografia ou histórico local sejam requisitos de aprovação de avaliações pelo Google.
- Simulação exclusivamente sintética para testes internos isolados, sem mudar IP ou GPS reais e sem enviar dados sintéticos a serviços externos.
- Não implementado: mascaramento de IP/GPS perante o Google, fabricação de histórico, armazenamento de senhas Google ou publicação de avaliações em nome dos consumidores.

## Critérios de aceite pendentes
- Credenciais Google Cloud, callback HTTPS e tela de consentimento aprovados; testes de login, rejeição de token inválido, revogação, associação indevida, isolamento e exclusão de dados.
- Testes de geolocalização com consentimento concedido/negado, retenção mínima e ausência de comunicação externa no ambiente sintético.
- Homologação PHP/MySQL e navegador. Não declarar a etapa validada antes dos testes.

## Referências para implementação futura
- https://developers.google.com/identity/openid-connect/openid-connect
- https://developers.google.com/my-business/content/review-data
- https://support.google.com/contributionpolicy/answer/7400114
