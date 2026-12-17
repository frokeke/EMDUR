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

    public static function salvar(array $dados, ?int $id = null): void
    {
        $camposPermitidos = [
            'nome', 'matricula', 'setor', 'cargo', 'calcado',
            'calca', 'camisa', 'admissao', 'desligamento', 'ativo',
        ];

        $dados = array_intersect_key($dados, array_flip($camposPermitidos));
        $nomes = array_keys($dados);

        if ($id !== null) {
            $atualizacoes = implode('=?,', $nomes) . '=?';
            q("UPDATE pessoas SET $atualizacoes WHERE id=?", ...array_merge(array_values($dados), [$id]));
            return;
        }

        $colunas = implode(',', $nomes);
        $marcadores = implode(',', array_fill(0, count($nomes), '?'));
        q("INSERT INTO pessoas ($colunas) VALUES ($marcadores)", ...array_values($dados));
    }

    public static function contarAtivos(): int
    {
        return (int) row('SELECT COUNT(*) AS total FROM pessoas WHERE ativo=1')['total'];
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
