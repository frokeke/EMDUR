<?php
declare(strict_types=1);

/**
 * Responsavel pelo fluxo de autenticacao dos operadores.
 *
 * A conexao com o banco e as funcoes auxiliares sao inicializadas
 * pelo fluxo principal antes deste controller ser executado.
 */
final class AuthController
{
    public static function handle(string $action, string $ip, array $config): void
    {
        $uid = (int) ($_SESSION['uid'] ?? 0);

        if ($uid > 0) {
            return;
        }

        $primeiroAcesso = !row('SELECT id FROM operadores LIMIT 1');

        if ($action === 'login') {
            self::registrarTentativa($ip);

            exigir(
                (int) row('SELECT n FROM tentativas WHERE ip=?', $ip)['n'] <= 8,
                'Aguarde 15 minutos.'
            );

            if ($primeiroAcesso) {
                self::cadastrarAdministradorInicial($config);
            }

            $operador = row(
                'SELECT * FROM operadores WHERE login=?',
                p('login')
            );

            exigir(
                $operador && password_verify(p('senha'), $operador['senha']),
                'Login ou senha inválidos.'
            );

            q('DELETE FROM tentativas WHERE ip=?', $ip);

            session_regenerate_id(true);
            $_SESSION = [
                'uid' => $operador['id'],
                'hora' => time(),
            ];

            ir();
        }

        self::exibirFormulario($primeiroAcesso);
        exit;
    }

    private static function registrarTentativa(string $ip): void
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

    private static function cadastrarAdministradorInicial(array $config): void
    {
        exigir(
            strlen($config['ativacao'] ?? '') >= 32
                && !str_starts_with($config['ativacao'], 'TROQUE')
                && hash_equals($config['ativacao'], p('chave')),
            'Confira a chave de ativação.'
        );

        exigir(
            p('login')
                && strlen(p('senha')) >= 12
                && strlen(p('senha')) <= 72,
            'Informe login e senha de 12 a 72 bytes.'
        );

        q(
            'INSERT INTO operadores VALUES (1,?,?)',
            p('login'),
            password_hash(p('senha'), PASSWORD_DEFAULT)
        );
    }

    private static function exibirFormulario(bool $primeiroAcesso): void
    {
        topo($primeiroAcesso ? 'Cadastrar administrador' : 'Acesso ao estoque');
        form('login');

        if ($primeiroAcesso) {
            campo('chave', 'Chave de ativação', '', 'password', 'required');
        }

        campo('login', 'Usuário', '', 'text', 'required');
        campo(
            'senha',
            $primeiroAcesso ? 'Senha de pelo menos 12 caracteres' : 'Senha',
            '',
            'password',
            'required'
        );

        botao('Entrar');
    }
}
