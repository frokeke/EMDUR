<?php
declare(strict_types=1);

/**
 * Consultas e operacoes de persistencia relacionadas aos materiais.
 *
 * Este Model utiliza as funcoes de banco inicializadas em comum.php.
 */
final class ItemModel
{
    public static function buscarPorId(int $id, bool $bloquearRegistro = false): ?array
    {
        $consulta = 'SELECT * FROM itens WHERE id=?';

        if ($bloquearRegistro) {
            $consulta .= ' FOR UPDATE';
        }

        $item = row($consulta, $id);

        return $item ?: null;
    }

    public static function listarTodos()
    {
        return q('SELECT * FROM itens ORDER BY nome');
    }

    public static function atualizarSaldoSeDisponivel(int $id, int $quantidade): bool
    {
        $resultado = q(
            'UPDATE itens SET saldo=saldo-? WHERE id=? AND saldo>=?',
            $quantidade,
            $id,
            $quantidade
        );

        return $resultado->rowCount() > 0;
    }

    public static function adicionarSaldo(int $id, int $quantidade): void
    {
        q('UPDATE itens SET saldo=saldo+? WHERE id=?', $quantidade, $id);
    }

    public static function salvar(array $dados, ?int $id = null): void
    {
        $camposPermitidos = [
            'nome', 'codigo', 'categoria', 'unidade', 'minimo',
            'marca', 'ca', 'tamanho', 'lote',
        ];

        $dados = array_intersect_key($dados, array_flip($camposPermitidos));
        $nomes = array_keys($dados);

        if ($id !== null) {
            $atualizacoes = implode('=?,', $nomes) . '=?';
            q("UPDATE itens SET $atualizacoes WHERE id=?", ...array_merge(array_values($dados), [$id]));
            return;
        }

        $colunas = implode(',', $nomes);
        $marcadores = implode(',', array_fill(0, count($nomes), '?'));
        q("INSERT INTO itens ($colunas) VALUES ($marcadores)", ...array_values($dados));
    }

    public static function contarNoMinimoOuAbaixo(): int
    {
        return (int) row('SELECT COUNT(*) AS total FROM itens WHERE saldo<=minimo')['total'];
    }
}
