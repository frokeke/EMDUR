<?php
declare(strict_types=1);

/*
 * Ponto de inicializacao temporario durante a migracao para MVC.
 * A aplicacao ainda utiliza o fluxo legado de web.php.
 * As proximas etapas moverao esse fluxo para Controllers, Models,
 * Views e Services, preservando o comportamento existente.
 */

require_once dirname(__DIR__) . '/web.php';
