<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../app/core.php';
if ($argc !== 4) { fwrite(STDERR, "Uso: php bin/create-admin.php ORGANIZACAO ADMIN EMAIL\n"); exit(1); }
try {
    $name = cut($argv[1], 180);
    $person = cut($argv[2], 180);
    $email = strtolower(trim($argv[3]));
    if (!$name || !$person || !email_valid($email)) { throw new DomainException('Dados invalidos.'); }
    $input = fgets(STDIN);
    if ($input === false) { throw new DomainException('Senha nao recebida.'); }
    $pass = rtrim($input, "\r\n");
    unset($input);
    $hash = hash_password($pass);
    unset($pass);
    $p = db();
    if (q('SELECT id FROM users WHERE email=?', [$email])->fetch()) {
        fwrite(STDERR, "Este e-mail ja esta cadastrado. Nenhuma alteracao realizada.\n"); exit(2);
    }
    $p->beginTransaction();
    try {
        q('INSERT INTO organizations(name) VALUES(?)', [$name]);
        $org = (int)$p->lastInsertId();
        q('INSERT INTO users(org_id,name,email,password_hash,role) VALUES(?,?,?,?,?)', [$org,$person,$email,$hash,'admin']);
        $p->commit();
    } catch (Throwable $e) {
        if ($p->inTransaction()) $p->rollBack();
        throw $e;
    }
    echo "Administrador criado com sucesso!\n";
} catch (DomainException $e) {
    fwrite(STDERR, $e->getMessage()."\n"); exit(1);
} catch (Throwable $e) {
    fwrite(STDERR, "Falha ao criar administrador. Codigo: ".$e->getCode()."\n"); exit(1);
}
