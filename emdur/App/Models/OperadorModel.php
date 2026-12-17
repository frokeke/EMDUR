<?php
declare(strict_types=1);

/**
 * Consultas e operacoes de persistencia relacionadas aos operadores.
 */
final class OperadorModel
{
    public static function existeAlgum(): bool
    {
        return (bool) row('SELECT id FROM operadores LIMIT 1');
    }

    public static function buscarPorLogin(string $login): ?array
    {
        $operador = row('SELECT * FROM operadores WHERE login=?', $login);

        return $operador ?: null;
    }

    public static function buscarSenha(int $id): ?string
    {
        $operador = row('SELECT senha FROM operadores WHERE id=?', $id);

        return $operador['senha'] ?? null;
    }

    public static function cadastrarInicial(string $login, string $senhaHash): void
    {
        q('INSERT INTO operadores VALUES (1,?,?)', $login, $senhaHash);
    }

    public static function atualizarSenha(int $id, string $senhaHash): void
    {
        q('UPDATE operadores SET senha=? WHERE id=?', $senhaHash, $id);
    }
}
