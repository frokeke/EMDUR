<?php
declare(strict_types=1);

/**
 * Consultas e operacoes de persistencia relacionadas as movimentacoes.
 */
final class MovimentoModel
{
    public static function buscarTokenPendente(string $tokenHash): ?array
    {
        $movimento = row(
            "SELECT id,pessoa,nota FROM movimentos
             WHERE token=? AND expira>? AND falhas<5 AND estado='Pendente'
             FOR UPDATE",
            $tokenHash,
            time()
        );

        return $movimento ?: null;
    }

    public static function registrarFalha(int $id): void
    {
        q('UPDATE movimentos SET falhas=falhas+1 WHERE id=?', $id);
    }

    public static function confirmarRecebimento(
        int $id,
        string $arquivo,
        string $mime,
        ?string $foto,
        string $registro
    ): void {
        q(
            "UPDATE movimentos
             SET estado='Confirmado',arquivo=?,mime=?,foto=?,validado=?,token=NULL,registro=?
             WHERE id=?",
            $arquivo,
            $mime,
            $foto,
            agora(),
            $registro,
            $id
        );
    }

    public static function criar(
        string $tipo,
        string $estado,
        ?int $pessoaId,
        ?int $origemId,
        string $data,
        int $operadorId,
        string $nota
    ): int {
        q(
            'INSERT INTO movimentos(tipo,estado,pessoa,origem,data,operador,nota) VALUES(?,?,?,?,?,?,?)',
            $tipo,
            $estado,
            $pessoaId,
            $origemId,
            $data,
            $operadorId,
            $nota
        );

        global $db;

        return (int) $db->lastInsertId();
    }

    public static function buscarEntregaConfirmada(int $id): ?array
    {
        $movimento = row(
            "SELECT pessoa FROM movimentos
             WHERE id=? AND tipo='Entrega' AND estado='Confirmado'
             FOR UPDATE",
            $id
        );

        return $movimento ?: null;
    }

    public static function buscarPendente(int $id): ?array
    {
        $movimento = row(
            "SELECT id FROM movimentos WHERE id=? AND estado='Pendente' FOR UPDATE",
            $id
        );

        return $movimento ?: null;
    }

    public static function cancelar(int $id): void
    {
        q("UPDATE movimentos SET estado='Cancelado',token=NULL WHERE id=?", $id);
    }

    public static function gerarToken(int $id, string $tokenHash, int $expiracao): void
    {
        q(
            'UPDATE movimentos SET token=?,expira=?,falhas=0 WHERE id=?',
            $tokenHash,
            $expiracao,
            $id
        );
    }

    public static function buscarArquivo(int $id, string $tipo): ?array
    {
        $coluna = $tipo === 'foto' ? 'foto' : 'arquivo';
        $arquivo = row("SELECT $coluna AS dados,mime FROM movimentos WHERE id=?", $id);

        return $arquivo ?: null;
    }

    public static function invalidarTokensDaPessoa(int $pessoaId): void
    {
        q('UPDATE movimentos SET token=NULL WHERE pessoa=?', $pessoaId);
    }

    public static function buscarDetalhes(int $id): ?array
    {
        $movimento = row(
            'SELECT m.*,p.nome,p.matricula,p.setor,o.login
             FROM movimentos m
             LEFT JOIN pessoas p ON p.id=m.pessoa
             JOIN operadores o ON m.operador=o.id
             WHERE m.id=?',
            $id
        );

        return $movimento ?: null;
    }

    public static function listarPorPessoa(int $pessoaId)
    {
        return q(
            "SELECT l.* FROM linhas l
             JOIN movimentos m ON m.id=l.mov
             WHERE m.tipo='Entrega' AND m.estado='Confirmado' AND m.pessoa=?",
            $pessoaId
        );
    }

    public static function listarParaExportacao()
    {
        return q(
            'SELECT p.nome,p.matricula,p.setor,m.id,m.origem,m.data,m.tipo,m.estado,
                    l.descricao,l.qtd,m.nota
             FROM pessoas p
             LEFT JOIN movimentos m ON m.pessoa=p.id
             LEFT JOIN linhas l ON l.mov=m.id
             ORDER BY p.nome,m.id'
        );
    }

    public static function listarResumo(string $filtro = '1', array $parametros = [])
    {
        return q(
            "SELECT m.id,m.data,m.tipo,m.estado,p.nome
             FROM movimentos m
             LEFT JOIN pessoas p ON p.id=m.pessoa
             WHERE $filtro
             ORDER BY m.id DESC",
            ...$parametros
        );
    }

    public static function listarEntregasConfirmadasPorPessoa(int $pessoaId)
    {
        return q(
            "SELECT l.*
             FROM linhas l
             JOIN movimentos m ON m.id=l.mov
             WHERE m.tipo='Entrega' AND m.estado='Confirmado' AND m.pessoa=?",
            $pessoaId
        );
    }

    public static function contarPendentes(): int
    {
        return (int) row("SELECT COUNT(*) AS total FROM movimentos WHERE estado='Pendente'")['total'];
    }
}
