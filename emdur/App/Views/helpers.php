<?php
/**
 * Funcoes de apresentacao compartilhadas pelas telas.
 *
 * O HTML, as classes CSS, os textos e os caminhos dos recursos foram
 * preservados para manter a identidade visual existente.
 */

function form($acao)
{
    global $csrf;

    echo "<form method=post enctype='multipart/form-data'><input type=hidden name=csrf value='$csrf'><input type=hidden name=a value='$acao'>";
}

function campo($nomeCampo, $rotulo, $valor = '', $tipo = 'text', $atributos = '')
{
    echo "<label>$rotulo<input name='$nomeCampo' type='$tipo' value='" . h($valor) . "' $atributos></label>";
}

function botao($textoBotao)
{
    echo "<button>$textoBotao</button></form>";
}

function topo($tituloPagina)
{
    global $uid;

    echo "<!doctype html><html lang=pt-BR><meta charset=utf-8><meta name=viewport content='width=device-width,initial-scale=1'><title>EMDUR • $tituloPagina</title><link rel=stylesheet href=Assets/Style/estilo.css><script defer src=Assets/Scripts/qrcode.js></script><script defer src=ui.js></script><body><header><strong>EMDUR</strong> &nbsp; Segurança do Trabalho";

    if ($uid) {
        echo "<nav>";

        foreach ([
            'inicio' => 'Painel',
            'pessoas' => 'Funcionários',
            'itens' => 'Estoque',
            'novo' => 'Movimentar',
            'historico' => 'Histórico',
            'pendentes' => 'Validações',
            'csv' => 'Exportar CSV',
            'conta' => 'Conta',
        ] as $rota => $rotulo) {
            echo "<a href='?v=$rota'>$rotulo</a>";
        }

        form('sair');
        botao('Sair');
        echo '</nav>';
    }

    echo "</header><main><h1>$tituloPagina</h1>";
}
