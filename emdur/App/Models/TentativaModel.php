<?php
declare(strict_types=1);

/**
 * Controle das tentativas de autenticacao por endereco IP.
 */
final class TentativaModel
{
    public static function registrar(string $ip): void
    {
        $agora = time();

        q(
            'INSERT INTO tentativas VALUES (?,1,?)
             ON DUPLICATE KEY UPDATE
                n=IF(ate<? ,1,n+1),
                ate=IF(ate<? ,VALUES(ate),ate)',
            $ip,
            $agora + 900,
            $agora,
            $agora
        );
    }

    public static function contarPorIp(string $ip): int
    {
        return (int) row('SELECT n FROM tentativas WHERE ip=?', $ip)['n'];
    }

    public static function limparPorIp(string $ip): void
    {
        q('DELETE FROM tentativas WHERE ip=?', $ip);
    }
}
