# EMDUR
Controle de estoque, cautelas e fichas em PHP e MySQL.

Use `emdur/schema.sql` somente para uma instalação vazia. Os cadastros da EMDUR ficam fora do Git. Nunca reimporte o SQL durante uma atualização.

Mantenha `emdur/` fora da raiz pública. Disponibilize somente `public_html/emdur/` via HTTPS. No servidor, crie `emdur/config.php` com base em `emdur/App/config.exemplo.php`, preenchendo os dados reais e mantendo o arquivo fora do Git.

Agende diariamente `emdur/App/backup.php` pelo PHP CLI. O script grava os arquivos em `emdur/copias/`; confira o painel e mantenha uma cópia externa protegida.

Antes de atualizar, verifique o backup e teste a versão em homologação. Preserve `config.php`, `copias/` e o banco existente. Este repositório não publica automaticamente na hospedagem.
