<?php
/**
 * Verifica se um e-mail já está em uso em QUALQUER tabela do sistema.
 *
 * $tabelaAtual: 'usuario', 'padre' ou 'funcionario' (quando estiver alterando)
 * $idAtual: id do registro atual (para não barrar ele mesmo na alteração)
 */
function email_em_uso(PDO $pdo, string $email, ?string $tabelaAtual = null, ?int $idAtual = null): bool
{
    $sql = "
        SELECT email, origem, id_registro FROM (
            SELECT 
                email      AS email,
                'usuario'  AS origem,
                idUsuario  AS id_registro
            FROM usuario

            UNION ALL

            SELECT 
                emailPadre AS email,
                'padre'    AS origem,
                idPadre    AS id_registro
            FROM padre

            UNION ALL

            SELECT 
                emailFunc  AS email,
                'funcionario' AS origem,
                idFuncionario AS id_registro
            FROM funcionario
        ) AS todos
        WHERE email = :email
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':email' => $email]);
    $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($registros as $r) {
        // se for o próprio registro que estamos editando, ignora
        if (
            $tabelaAtual !== null &&
            $idAtual !== null &&
            $r['origem'] === $tabelaAtual &&
            (int) $r['id_registro'] === (int) $idAtual
        ) {
            continue;
        }

        // achou o e-mail em outro lugar → já está em uso
        return true;
    }

    // não encontrou esse e-mail em tabela nenhuma
    return false;
}
