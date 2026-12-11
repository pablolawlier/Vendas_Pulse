# Atacado Pulse

Sistema PHP + MySQL para XAMPP com importacao CSV, filtros, KPIs, rankings e analises comerciais.

## Instalacao local

1. Inicie Apache e MySQL no XAMPP.
2. Copie `config.example.php` para `config.php`.
3. Preencha em `config.php` somente as credenciais do seu ambiente local e, se houver, o cliente intercompany a excluir das oportunidades (`intercompany_customer`).
4. Abra `http://localhost/atacado_pulse/install.php` e crie o administrador.
5. Entre no painel e importe seus dados pela interface.

`config.php`, dumps SQL, backups e arquivos importados sao ignorados pelo Git e nao devem ser publicados. O repositorio nao inclui dados reais nem credenciais.

O importador aceita relatorios separados por `;`, processa os registros em blocos transacionais e ignora linhas duplicadas por hash.

## Antes de publicar

Confira os arquivos que serao enviados com `git status` e nunca force a inclusao de arquivos ignorados contendo dados locais.

Mais detalhes estao em [Instalacao no XAMPP](docs/INSTALAR_NO_XAMPP.md) e [Roadmap](docs/ROADMAP.md).
