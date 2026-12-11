CREATE TABLE tx_jobsync_domain_model_job (
    external_id varchar(255) DEFAULT '' NOT NULL,
    title varchar(255) DEFAULT '' NOT NULL,
    slug varchar(2048) DEFAULT '' NOT NULL,
    company varchar(255) DEFAULT '' NOT NULL,
    location varchar(255) DEFAULT '' NOT NULL,
    remote tinyint(4) unsigned DEFAULT '0' NOT NULL,
    description text,
    apply_url varchar(2048) DEFAULT '' NOT NULL,

    UNIQUE KEY external_id (external_id, pid, deleted)
);

