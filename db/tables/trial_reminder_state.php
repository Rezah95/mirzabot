<?php

return ['create' => <<<SQL
    invoice_id VARCHAR(200) PRIMARY KEY,
    user_id VARCHAR(20) NOT NULL,
    ended_at BIGINT NOT NULL,
    next_at BIGINT NOT NULL,
    message_number TINYINT NOT NULL DEFAULT 0,
    coupon_code VARCHAR(40) NULL UNIQUE,
    coupon_until BIGINT NOT NULL DEFAULT 0,
    coupon_text TEXT NULL,
    coupon_pending TINYINT NOT NULL DEFAULT 0,
    message_id BIGINT NULL,
    coupon_message_id BIGINT NULL,
    error_code INT NULL
SQL];
