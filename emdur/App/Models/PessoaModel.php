<?php
declare(strict_types=1);

/**
 * Consultas e operacoes de persistencia relacionadas aos funcionarios.
 *
 * Este Model utiliza as funcoes de banco inicializadas em comum.php.
 */
final class PessoaModel
{
    public static function buscarPorId(int $id, bool $bloquearRegistro = false): ?array
    {
        $consulta = 'SELECT * FROM pessoas WHERE id=?';

        if ($bloquearRegistro) {
            $consulta .= ' FOR UPDATE';
        }

        $pessoa = row($consulta, $id);

        return $pessoa ?: null;
    }

    public static function listarTodos()
    {
        return q('SELECT * FROM pessoas ORDER BY nome');
    }

    public static function listarAtivos()
    {
        return q('SELECT * FROM pessoas WHERE ativo=1 ORDER BY nome');
    }

    public static function atualizarPin(int $id, string $pinHash): void
    {
        q('UPDATE pessoas SET pin=? WHERE id=?', $pinHash, $id);
    }

    public static function limparPin(int $id): void
    {
        q("UPDATE pessoas SET pin='',sal='' WHERE id=?", $id);
    }
}
