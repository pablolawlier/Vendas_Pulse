<?php
return array(
    'db_host' => '127.0.0.1',
    'db_port' => 3306,
    'db_name' => 'seu_banco',
    'db_user' => 'seu_usuario',
    'db_pass' => 'sua_senha',
    'upload_max_bytes' => 85 * 1024 * 1024,
    // Cliente intercompany excluido da Central de oportunidades (vazio = sem exclusao).
    // O nome real fica somente no config.php local, que nao vai para o Git.
    'intercompany_customer' => '',
);