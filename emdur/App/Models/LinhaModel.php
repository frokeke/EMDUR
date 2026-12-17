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
