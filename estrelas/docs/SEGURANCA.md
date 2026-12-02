# Homologação de segurança — ambiente próprio e autorizado

## Matriz de 30 frentes (não são 30 agentes)

| # | Frente | Critério / situação |
|---|---|---|
|1|Arquitetura|Document root exclusivo public/ — verificar no cPanel|
|2|PHP|8.4 recomendado — sintaxe conferida localmente|
|3|Banco|PDO MySQL — execução pendente|
|4|Migrações|Criar e repetir em banco vazio — pendente PHP PDO|
|5|Integridade|FKs por organização — teste SQLite fornecido|
|6|SQL injection|Parâmetros preparados — testar HTTP com entradas adversas|
|7|XSS|Escape HTML — unitário, validar navegador|
|8|CSRF|Token obrigatório em POST — unitário e testar HTTP|
|9|Senha|Hash Argon2id quando disponível — unitário|
|10|Sessão|Regeneração de ID e timeout — testar navegador|
|11|Cookies|Secure/HttpOnly/SameSite — validar cabeçalho HTTPS|
|12|HTTPS|Recusa sem HTTPS em produção — validar hospedagem|
|13|Força bruta|Limites IP/conta — testar 9 tentativas em homologação|
|14|RBAC|Admin e operador — teste de helper; testar todas as rotas|
|15|IDOR|Alterar IDs com duas organizações — verificar 0 mudanças externas|
|16|CSP|Política restritiva — verificar headers e console|
|17|Clickjacking|Frame-ancestors none e DENY — verificar headers|
|18|Segredos|Config fora do document root — verificar 403/404|
|19|Validação URL|HTTPS e hosts autorizados — unitário|
|20|Consentimento|Fila exige autorização — testar revogação|
|21|Duplicidade|Índice exclusivo de convite — teste SQLite fornecido|
|22|Auditoria|Registro de operações — conferir rollback e acessos|
|23|Privacidade|Minimizar dados, política de retenção/exclusão — pendente|
|24|Backup|Configurar e simular recuperação — pendente|
|25|MFA|Implementação futura|
|26|OAuth|Aplicativo aprovado e credenciais protegidas — futuro|
|27|Conformidade|Convites neutros e sem incentivo — unitário para texto|
|28|UX|Responsividade e contraste — teste visual pendente|
|29|Desempenho|Paginação e carga — pendente|
|30|Release|Revisão independente/pentest autorizado — pendente|

## Roteiro de validação manual

Crie dois workspaces A e B em banco de homologação. Crie um admin e um operador em A. Teste login incorreto e limitação, logout e expiração, permissão de criar/desativar usuários, envio de formulário sem CSRF, tentativa de usar ID de empresa/cliente/campanha de B em sessão de A, strings com HTML em campos de nome e comentário, e-mails inválidos, link não HTTPS, convite repetido, cliente sem consentimento, cancelamento, registro de envio e revogação. Confirme que nenhuma ação modifica o workspace errado. Verifique o cabeçalho CSP, HSTS, cache no-store e cookies. Teste acesso a /app/config.php e /bin/setup.php: devem ser inacessíveis. Teste restauração de backup em banco separado e confirme totais. Registre resultado observado, evidência, responsável e data de cada teste. Não use o Google como alvo de testes de evasão. Os testes unitários são verificações de helpers, não uma certificação nem testes de integração.
