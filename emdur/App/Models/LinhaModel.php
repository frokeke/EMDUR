<?php
declare(strict_types=1);

/**
 * Consultas e operacoes de persistencia das linhas de movimentacao.
 */
final class LinhaModel
{
    public static function listarPorMovimento(int $movimentoId)
    {
        return q('SELECT * FROM linhas WHERE mov=? ORDER BY item', $movimentoId)->fetchAll();
    }

    public static function saldoRestanteDaEntrega(int $movimentoId, int $itemId): int
    {
        $resultado = row(
            'SELECT l.qtd-COALESCE(
                (SELECT SUM(d.qtd)
                 FROM linhas d
                 JOIN movimentos m ON m.id=d.mov
                 WHERE m.origem=l.mov AND d.item=l.item),
                0
             ) AS restante
             FROM linhas l
             WHERE l.mov=? AND l.item=?',
            $movimentoId,
            $itemId
        );

        return (int) ($resultado['restante'] ?? 0);
    }

    public static function inserir(int $movimentoId, int $itemId, int $quantidade, string $descricao): void
    {
        q(
            'INSERT INTO linhas VALUES (?,?,?,?)',
            $movimentoId,
            $itemId,
            $quantidade,
            $descricao
        );
    }
}
