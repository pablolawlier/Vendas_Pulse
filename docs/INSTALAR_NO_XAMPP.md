# Instalacao do Atacado Pulse em outra maquina

1. Instale o XAMPP e inicie **Apache** e **MySQL**.
2. Extraia a pasta `atacado_pulse` dentro de `C:\xampp\htdocs`.
3. Copie `config.example.php` para `config.php` e informe somente as credenciais do banco dessa maquina.
4. Abra `http://localhost/atacado_pulse/install.php`, cadastre o primeiro administrador e clique em **Instalar e atualizar**.
5. Importe os dados necessarios pela interface do sistema. Dumps e dados reais nao fazem parte do repositorio.
6. Abra `install.php` novamente para confirmar que todas as estruturas estao atualizadas.
7. Entre no sistema e abra **Seguranca** para cadastrar gerentes e vendedores.
8. Execute `scripts/agendar_backup.bat` como administrador uma unica vez para ativar o backup diario as 23h.

O instalador pode ser executado novamente depois de uma atualizacao. Ele cria somente as estruturas ausentes e nao apaga vendas existentes.

Os backups locais ficam em `C:\xampp\htdocs\atacado_pulse\backups`, sao ignorados pelo Git e os 14 mais recentes sao mantidos.