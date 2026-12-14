<?php

return [
    'create' => <<<SQL
        id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        code varchar(2000) NULL,
        price varchar(200) NULL,
        limituse varchar(200) NULL,
        target_user_id VARCHAR(20) NULL,
        expires_at BIGINT NULL,
        limitused varchar(200) NULL
        SQL,
    'columns' => [
        ['limituse', null, 'VARCHAR(200)'],
        ['target_user_id', null, 'VARCHAR(20) NULL'],
        ['expires_at', null, 'BIGINT NULL'],
        ['limitused', null, 'VARCHAR(200)'],
    ],
];
