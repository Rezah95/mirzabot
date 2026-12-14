<?php

return ['create' => <<<SQL
    user_id VARCHAR(20) PRIMARY KEY,
    due_at BIGINT NULL,
    message_id BIGINT NULL,
    error_code INT NULL,
    INDEX (due_at)
SQL];
