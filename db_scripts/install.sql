/*
 * Finance: creates the newest schema when the plugin is installed.
 *
 * IF NOT EXISTS and the indexes inside of CREATE TABLE allow an interrupted installation to be
 * repeated. A deleted role or profile field leaves the tariff in place without it, so that Admidio
 * can delete both and the tariff list shows what is missing.
 *
 * Copyright 2026 Fritze1974, GNU General Public License v2.0 only
 */

CREATE TABLE IF NOT EXISTS %PREFIX%_finance_tariffs
(
    ftr_id                  integer unsigned    NOT NULL    AUTO_INCREMENT,
    ftr_uuid                varchar(36)         NOT NULL,
    ftr_org_id              integer unsigned    NOT NULL,
    ftr_name                varchar(100)        NOT NULL,
    ftr_rol_id              integer unsigned,
    ftr_type                varchar(10)         NOT NULL,
    ftr_amount              decimal(12,4)       NOT NULL    DEFAULT 0,
    ftr_tiers               varchar(500),
    ftr_usf_id              integer unsigned,
    ftr_percent_of          varchar(500),
    ftr_per                 varchar(10)         NOT NULL,
    ftr_period              smallint            NOT NULL    DEFAULT 1,
    ftr_age_from            smallint,
    ftr_age_to              smallint,
    ftr_composition         varchar(500),
    ftr_replaces            varchar(500),
    ftr_min_people          smallint            NOT NULL    DEFAULT 1,
    ftr_group               varchar(50),
    ftr_offer               varchar(10),
    ftr_year_from           smallint,
    ftr_year_to             smallint,
    ftr_text                varchar(140),
    ftr_usr_id_create       integer unsigned,
    ftr_timestamp_create    timestamp           NOT NULL    DEFAULT CURRENT_TIMESTAMP,
    ftr_usr_id_change       integer unsigned,
    ftr_timestamp_change    timestamp           NULL        DEFAULT NULL,
    PRIMARY KEY (ftr_id),
    CONSTRAINT %PREFIX%_idx_ftr_uuid UNIQUE (ftr_uuid),
    CONSTRAINT %PREFIX%_fk_ftr_org FOREIGN KEY (ftr_org_id) REFERENCES %PREFIX%_organizations (org_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_ftr_rol FOREIGN KEY (ftr_rol_id) REFERENCES %PREFIX%_roles (rol_id) ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_ftr_usf FOREIGN KEY (ftr_usf_id) REFERENCES %PREFIX%_user_fields (usf_id) ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_ftr_usr_create FOREIGN KEY (ftr_usr_id_create) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_ftr_usr_change FOREIGN KEY (ftr_usr_id_change) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT
)
ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS %PREFIX%_finance_family_links
(
    ffl_id                  integer unsigned    NOT NULL    AUTO_INCREMENT,
    ffl_org_id              integer unsigned    NOT NULL,
    ffl_ure_id              integer unsigned    NOT NULL,
    ffl_run                 varchar(36)         NOT NULL,
    ffl_usr_id_create       integer unsigned,
    ffl_timestamp_create    timestamp           NOT NULL    DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (ffl_id),
    CONSTRAINT %PREFIX%_idx_ffl_ure UNIQUE (ffl_ure_id),
    CONSTRAINT %PREFIX%_fk_ffl_org FOREIGN KEY (ffl_org_id) REFERENCES %PREFIX%_organizations (org_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_ffl_ure FOREIGN KEY (ffl_ure_id) REFERENCES %PREFIX%_user_relations (ure_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_ffl_usr_create FOREIGN KEY (ffl_usr_id_create) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT
)
ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS %PREFIX%_finance_comparison_notes
(
    fcn_id                  integer unsigned    NOT NULL    AUTO_INCREMENT,
    fcn_org_id              integer unsigned    NOT NULL,
    fcn_usr_id              integer unsigned    NOT NULL,
    fcn_year                smallint            NOT NULL,
    fcn_old                 decimal(12,2),
    fcn_new                 decimal(12,2),
    fcn_text                varchar(250)        NOT NULL,
    fcn_usr_id_create       integer unsigned,
    fcn_timestamp_create    timestamp           NOT NULL    DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (fcn_id),
    CONSTRAINT %PREFIX%_idx_fcn_org_usr_year UNIQUE (fcn_org_id, fcn_usr_id, fcn_year),
    CONSTRAINT %PREFIX%_fk_fcn_org FOREIGN KEY (fcn_org_id) REFERENCES %PREFIX%_organizations (org_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fcn_usr FOREIGN KEY (fcn_usr_id) REFERENCES %PREFIX%_users (usr_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fcn_usr_create FOREIGN KEY (fcn_usr_id_create) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT
)
ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS %PREFIX%_finance_fees
(
    ffe_id                  integer unsigned    NOT NULL    AUTO_INCREMENT,
    ffe_uuid                varchar(36)         NOT NULL,
    ffe_org_id              integer unsigned    NOT NULL,
    ffe_usr_id              integer unsigned,
    ffe_name                varchar(200)        NOT NULL,
    ffe_year                smallint            NOT NULL,
    ffe_amount              decimal(12,2)       NOT NULL,
    ffe_calculated          decimal(12,2)       NOT NULL,
    ffe_text                varchar(140)        NOT NULL,
    ffe_items               text                NOT NULL,
    ffe_is_manual           boolean             NOT NULL    DEFAULT false,
    ffe_reason              varchar(250),
    ffe_is_reserved         boolean             NOT NULL    DEFAULT false,
    ffe_usr_id_create       integer unsigned,
    ffe_timestamp_create    timestamp           NOT NULL    DEFAULT CURRENT_TIMESTAMP,
    ffe_usr_id_change       integer unsigned,
    ffe_timestamp_change    timestamp           NULL        DEFAULT NULL,
    ffe_timestamp_requested timestamp           NULL        DEFAULT NULL,
    ffe_timestamp_request_failed timestamp      NULL        DEFAULT NULL,
    PRIMARY KEY (ffe_id),
    CONSTRAINT %PREFIX%_idx_ffe_uuid UNIQUE (ffe_uuid),
    CONSTRAINT %PREFIX%_idx_ffe_org_usr_year UNIQUE (ffe_org_id, ffe_usr_id, ffe_year),
    CONSTRAINT %PREFIX%_fk_ffe_org FOREIGN KEY (ffe_org_id) REFERENCES %PREFIX%_organizations (org_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_ffe_usr FOREIGN KEY (ffe_usr_id) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_ffe_usr_create FOREIGN KEY (ffe_usr_id_create) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_ffe_usr_change FOREIGN KEY (ffe_usr_id_change) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT
)
ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS %PREFIX%_finance_payments
(
    fpa_id                  integer unsigned    NOT NULL    AUTO_INCREMENT,
    fpa_uuid                varchar(36)         NOT NULL,
    fpa_org_id              integer unsigned    NOT NULL,
    fpa_ffe_id              integer unsigned    NOT NULL,
    fpa_date                date                NOT NULL,
    fpa_amount              decimal(12,2)       NOT NULL,
    fpa_note                varchar(250),
    fpa_run                 varchar(36),
    fpa_fce_id              integer unsigned,
    fpa_shares              varchar(2000),
    fpa_is_skipped          boolean             NOT NULL    DEFAULT false,
    fpa_usr_id_create       integer unsigned,
    fpa_timestamp_create    timestamp           NOT NULL    DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (fpa_id),
    CONSTRAINT %PREFIX%_idx_fpa_uuid UNIQUE (fpa_uuid),
    CONSTRAINT %PREFIX%_idx_fpa_ffe UNIQUE (fpa_ffe_id, fpa_id),
    CONSTRAINT %PREFIX%_fk_fpa_org FOREIGN KEY (fpa_org_id) REFERENCES %PREFIX%_organizations (org_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fpa_ffe FOREIGN KEY (fpa_ffe_id) REFERENCES %PREFIX%_finance_fees (ffe_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fpa_usr_create FOREIGN KEY (fpa_usr_id_create) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT
)
ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS %PREFIX%_finance_year_log
(
    fyl_id                  integer unsigned    NOT NULL    AUTO_INCREMENT,
    fyl_org_id              integer unsigned    NOT NULL,
    fyl_year                smallint            NOT NULL,
    fyl_is_closed           boolean             NOT NULL    DEFAULT true,
    fyl_reason              varchar(250),
    fyl_usr_id_create       integer unsigned,
    fyl_timestamp_create    timestamp           NOT NULL    DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (fyl_id),
    CONSTRAINT %PREFIX%_fk_fyl_org FOREIGN KEY (fyl_org_id) REFERENCES %PREFIX%_organizations (org_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fyl_usr_create FOREIGN KEY (fyl_usr_id_create) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT
)
ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS %PREFIX%_finance_collections
(
    fco_id                  integer unsigned    NOT NULL    AUTO_INCREMENT,
    fco_uuid                varchar(36)         NOT NULL,
    fco_org_id              integer unsigned    NOT NULL,
    fco_year                smallint            NOT NULL,
    fco_due_date            date                NOT NULL,
    fco_creditor_name       varchar(70)         NOT NULL,
    fco_creditor_iban       varchar(34)         NOT NULL,
    fco_creditor_bic        varchar(11),
    fco_creditor_id         varchar(35)         NOT NULL,
    fco_usr_id_create       integer unsigned,
    fco_timestamp_create    timestamp           NOT NULL    DEFAULT CURRENT_TIMESTAMP,
    fco_usr_id_complete     integer unsigned,
    fco_timestamp_complete  timestamp           NULL        DEFAULT NULL,
    PRIMARY KEY (fco_id),
    CONSTRAINT %PREFIX%_idx_fco_uuid UNIQUE (fco_uuid),
    CONSTRAINT %PREFIX%_fk_fco_org FOREIGN KEY (fco_org_id) REFERENCES %PREFIX%_organizations (org_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fco_usr_create FOREIGN KEY (fco_usr_id_create) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fco_usr_complete FOREIGN KEY (fco_usr_id_complete) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT
)
ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS %PREFIX%_finance_collection_items
(
    fci_id                  integer unsigned    NOT NULL    AUTO_INCREMENT,
    fci_fco_id              integer unsigned    NOT NULL,
    fci_ffe_id              integer unsigned    NOT NULL,
    fci_usr_id              integer unsigned,
    fci_amount              decimal(12,2)       NOT NULL,
    fci_name                varchar(70)         NOT NULL,
    fci_iban                varchar(34)         NOT NULL,
    fci_bic                 varchar(11),
    fci_reference           varchar(35)         NOT NULL,
    fci_mandate_date        date                NOT NULL,
    fci_original_reference  varchar(35),
    fci_is_new_account      boolean             NOT NULL    DEFAULT false,
    fci_text                varchar(140),
    fci_street              varchar(70),
    fci_postcode            varchar(16),
    fci_city                varchar(35),
    fci_country             varchar(2),
    fci_timestamp_notified  timestamp           NULL        DEFAULT NULL,
    fci_is_notify_failed    boolean             NOT NULL    DEFAULT false,
    PRIMARY KEY (fci_id),
    CONSTRAINT %PREFIX%_idx_fci_fco_ffe UNIQUE (fci_fco_id, fci_ffe_id),
    CONSTRAINT %PREFIX%_fk_fci_fco FOREIGN KEY (fci_fco_id) REFERENCES %PREFIX%_finance_collections (fco_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fci_ffe FOREIGN KEY (fci_ffe_id) REFERENCES %PREFIX%_finance_fees (ffe_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fci_usr FOREIGN KEY (fci_usr_id) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT
)
ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS %PREFIX%_finance_associations
(
    fas_id                  integer unsigned    NOT NULL    AUTO_INCREMENT,
    fas_uuid                varchar(36)         NOT NULL,
    fas_org_id              integer unsigned    NOT NULL,
    fas_name                varchar(100)        NOT NULL,
    fas_short               varchar(20),
    fas_is_collected        boolean             NOT NULL    DEFAULT false,
    fas_period              smallint            NOT NULL    DEFAULT 1,
    fas_text                varchar(500),
    fas_fields              varchar(500),
    fas_fcb_id              integer unsigned,
    fas_usr_id_create       integer unsigned,
    fas_timestamp_create    timestamp           NOT NULL    DEFAULT CURRENT_TIMESTAMP,
    fas_usr_id_change       integer unsigned,
    fas_timestamp_change    timestamp           NULL        DEFAULT NULL,
    PRIMARY KEY (fas_id),
    CONSTRAINT %PREFIX%_idx_fas_uuid UNIQUE (fas_uuid),
    CONSTRAINT %PREFIX%_fk_fas_org FOREIGN KEY (fas_org_id) REFERENCES %PREFIX%_organizations (org_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fas_usr_create FOREIGN KEY (fas_usr_id_create) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fas_usr_change FOREIGN KEY (fas_usr_id_change) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT
)
ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS %PREFIX%_finance_association_levels
(
    fal_id                  integer unsigned    NOT NULL    AUTO_INCREMENT,
    fal_uuid                varchar(36)         NOT NULL,
    fal_fas_id              integer unsigned    NOT NULL,
    fal_name                varchar(100)        NOT NULL,
    fal_amount              decimal(12,2),
    fal_text                varchar(250),
    fal_age_from            smallint,
    fal_age_to              smallint,
    fal_is_main_required    boolean             NOT NULL    DEFAULT false,
    fal_is_proof_required   boolean             NOT NULL    DEFAULT false,
    fal_is_offered          boolean             NOT NULL    DEFAULT false,
    fal_usr_id_create       integer unsigned,
    fal_timestamp_create    timestamp           NOT NULL    DEFAULT CURRENT_TIMESTAMP,
    fal_usr_id_change       integer unsigned,
    fal_timestamp_change    timestamp           NULL        DEFAULT NULL,
    PRIMARY KEY (fal_id),
    CONSTRAINT %PREFIX%_idx_fal_uuid UNIQUE (fal_uuid),
    CONSTRAINT %PREFIX%_fk_fal_fas FOREIGN KEY (fal_fas_id) REFERENCES %PREFIX%_finance_associations (fas_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fal_usr_create FOREIGN KEY (fal_usr_id_create) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fal_usr_change FOREIGN KEY (fal_usr_id_change) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT
)
ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS %PREFIX%_finance_association_members
(
    fam_id                  integer unsigned    NOT NULL    AUTO_INCREMENT,
    fam_uuid                varchar(36)         NOT NULL,
    fam_fas_id              integer unsigned    NOT NULL,
    fam_usr_id              integer unsigned    NOT NULL,
    fam_fal_id              integer unsigned    NOT NULL,
    fam_number              varchar(50),
    fam_begin               date                NOT NULL,
    fam_end                 date,
    fam_main_last_name      varchar(100),
    fam_main_first_name     varchar(100),
    fam_main_number         varchar(50),
    fam_is_proven           boolean             NOT NULL    DEFAULT false,
    fam_consent_date        date,
    fam_consent_text        varchar(1000),
    fam_timestamp_reported  timestamp           NULL        DEFAULT NULL,
    fam_timestamp_end_reported timestamp        NULL        DEFAULT NULL,
    fam_reported_data       text,
    fam_usr_id_create       integer unsigned,
    fam_timestamp_create    timestamp           NOT NULL    DEFAULT CURRENT_TIMESTAMP,
    fam_usr_id_change       integer unsigned,
    fam_timestamp_change    timestamp           NULL        DEFAULT NULL,
    PRIMARY KEY (fam_id),
    CONSTRAINT %PREFIX%_idx_fam_uuid UNIQUE (fam_uuid),
    CONSTRAINT %PREFIX%_idx_fam_fas_usr UNIQUE (fam_fas_id, fam_usr_id),
    CONSTRAINT %PREFIX%_fk_fam_fas FOREIGN KEY (fam_fas_id) REFERENCES %PREFIX%_finance_associations (fas_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fam_fal FOREIGN KEY (fam_fal_id) REFERENCES %PREFIX%_finance_association_levels (fal_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fam_usr FOREIGN KEY (fam_usr_id) REFERENCES %PREFIX%_users (usr_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fam_usr_create FOREIGN KEY (fam_usr_id_create) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fam_usr_change FOREIGN KEY (fam_usr_id_change) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT
)
ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS %PREFIX%_finance_cash_accounts
(
    fca_id                  integer unsigned    NOT NULL    AUTO_INCREMENT,
    fca_uuid                varchar(36)         NOT NULL,
    fca_org_id              integer unsigned    NOT NULL,
    fca_name                varchar(60)         NOT NULL,
    fca_kind                varchar(10)         NOT NULL,
    fca_iban                varchar(34),
    fca_opening             decimal(12,2)       NOT NULL    DEFAULT 0,
    fca_opening_date        date                NOT NULL,
    fca_purpose             varchar(250),
    fca_limit               decimal(12,2),
    fca_is_default          boolean             NOT NULL    DEFAULT false,
    fca_is_hidden           boolean             NOT NULL    DEFAULT false,
    fca_usr_id_create       integer unsigned,
    fca_timestamp_create    timestamp           NOT NULL    DEFAULT CURRENT_TIMESTAMP,
    fca_usr_id_change       integer unsigned,
    fca_timestamp_change    timestamp           NULL        DEFAULT NULL,
    PRIMARY KEY (fca_id),
    CONSTRAINT %PREFIX%_idx_fca_uuid UNIQUE (fca_uuid),
    CONSTRAINT %PREFIX%_fk_fca_org FOREIGN KEY (fca_org_id) REFERENCES %PREFIX%_organizations (org_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fca_usr_create FOREIGN KEY (fca_usr_id_create) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fca_usr_change FOREIGN KEY (fca_usr_id_change) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT
)
ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS %PREFIX%_finance_cash_account_roles
(
    fcr_fca_id              integer unsigned    NOT NULL,
    fcr_rol_id              integer unsigned    NOT NULL,
    fcr_can_book            boolean             NOT NULL    DEFAULT false,
    PRIMARY KEY (fcr_fca_id, fcr_rol_id),
    CONSTRAINT %PREFIX%_fk_fcr_fca FOREIGN KEY (fcr_fca_id) REFERENCES %PREFIX%_finance_cash_accounts (fca_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fcr_rol FOREIGN KEY (fcr_rol_id) REFERENCES %PREFIX%_roles (rol_id) ON DELETE CASCADE ON UPDATE RESTRICT
)
ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS %PREFIX%_finance_cash_labels
(
    fcb_id                  integer unsigned    NOT NULL    AUTO_INCREMENT,
    fcb_uuid                varchar(36)         NOT NULL,
    fcb_org_id              integer unsigned    NOT NULL,
    fcb_type                varchar(10)         NOT NULL,
    fcb_name                varchar(60)         NOT NULL,
    fcb_kind                varchar(10)         NOT NULL,
    fcb_code                varchar(10),
    fcb_is_hidden           boolean             NOT NULL    DEFAULT false,
    fcb_is_default          boolean             NOT NULL    DEFAULT false,
    fcb_is_donation         boolean             NOT NULL    DEFAULT false,
    fcb_tax                 decimal(4,2)        NOT NULL    DEFAULT 0,
    fcb_usr_id_create       integer unsigned,
    fcb_timestamp_create    timestamp           NOT NULL    DEFAULT CURRENT_TIMESTAMP,
    fcb_usr_id_change       integer unsigned,
    fcb_timestamp_change    timestamp           NULL        DEFAULT NULL,
    PRIMARY KEY (fcb_id),
    CONSTRAINT %PREFIX%_idx_fcb_uuid UNIQUE (fcb_uuid),
    CONSTRAINT %PREFIX%_fk_fcb_org FOREIGN KEY (fcb_org_id) REFERENCES %PREFIX%_organizations (org_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fcb_usr_create FOREIGN KEY (fcb_usr_id_create) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fcb_usr_change FOREIGN KEY (fcb_usr_id_change) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT
)
ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS %PREFIX%_finance_cash_entries
(
    fce_id                  integer unsigned    NOT NULL    AUTO_INCREMENT,
    fce_uuid                varchar(36)         NOT NULL,
    fce_org_id              integer unsigned    NOT NULL,
    fce_fca_id              integer unsigned    NOT NULL,
    fce_date                date                NOT NULL,
    fce_amount              decimal(12,2)       NOT NULL,
    fce_partner             varchar(200),
    fce_purpose             varchar(500),
    fce_no_receipt          varchar(200),
    fce_transfer            varchar(36),
    fce_status              varchar(10)         NOT NULL,
    fce_year                integer,
    fce_number              integer unsigned,
    fce_booked_by           varchar(200),
    fce_timestamp_booked    timestamp           NULL        DEFAULT NULL,
    fce_fce_id_cancels      integer unsigned,
    fce_reason              varchar(250),
    fce_fit_id              integer unsigned,
    fce_fdn_id              integer unsigned,
    fce_position            integer unsigned,
    fce_hash                varchar(80),
    fce_usr_id_create       integer unsigned,
    fce_timestamp_create    timestamp           NOT NULL    DEFAULT CURRENT_TIMESTAMP,
    fce_usr_id_change       integer unsigned,
    fce_timestamp_change    timestamp           NULL        DEFAULT NULL,
    PRIMARY KEY (fce_id),
    CONSTRAINT %PREFIX%_idx_fce_uuid UNIQUE (fce_uuid),
    CONSTRAINT %PREFIX%_idx_fce_number UNIQUE (fce_org_id, fce_year, fce_number),
    CONSTRAINT %PREFIX%_idx_fce_position UNIQUE (fce_org_id, fce_year, fce_position),
    CONSTRAINT %PREFIX%_idx_fce_cancels UNIQUE (fce_fce_id_cancels),
    CONSTRAINT %PREFIX%_fk_fce_org FOREIGN KEY (fce_org_id) REFERENCES %PREFIX%_organizations (org_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fce_fca FOREIGN KEY (fce_fca_id) REFERENCES %PREFIX%_finance_cash_accounts (fca_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fce_cancels FOREIGN KEY (fce_fce_id_cancels) REFERENCES %PREFIX%_finance_cash_entries (fce_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fce_usr_create FOREIGN KEY (fce_usr_id_create) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fce_usr_change FOREIGN KEY (fce_usr_id_change) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT
)
ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS %PREFIX%_finance_cash_lines
(
    fcn_fce_id              integer unsigned    NOT NULL,
    fcn_position            smallint            NOT NULL,
    fcn_amount              decimal(12,2)       NOT NULL,
    fcn_fcb_id_center       integer unsigned,
    fcn_fcb_id_category     integer unsigned,
    fcn_text                varchar(200),
    fcn_number              varchar(60),
    fcn_tax                 decimal(4,2)        NOT NULL    DEFAULT 0,
    PRIMARY KEY (fcn_fce_id, fcn_position),
    CONSTRAINT %PREFIX%_fk_fcn_fce FOREIGN KEY (fcn_fce_id) REFERENCES %PREFIX%_finance_cash_entries (fce_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fcn_center FOREIGN KEY (fcn_fcb_id_center) REFERENCES %PREFIX%_finance_cash_labels (fcb_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fcn_category FOREIGN KEY (fcn_fcb_id_category) REFERENCES %PREFIX%_finance_cash_labels (fcb_id) ON DELETE CASCADE ON UPDATE RESTRICT
)
ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS %PREFIX%_finance_cash_counters
(
    fcu_org_id              integer unsigned    NOT NULL,
    fcu_year                smallint            NOT NULL,
    fcu_code                varchar(10)         NOT NULL,
    fcu_pattern             varchar(30)         NOT NULL,
    fcu_number              integer unsigned    NOT NULL,
    PRIMARY KEY (fcu_org_id, fcu_year, fcu_code),
    CONSTRAINT %PREFIX%_fk_fcu_org FOREIGN KEY (fcu_org_id) REFERENCES %PREFIX%_organizations (org_id) ON DELETE CASCADE ON UPDATE RESTRICT
)
ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS %PREFIX%_finance_cash_log
(
    fcg_id                  integer unsigned    NOT NULL    AUTO_INCREMENT,
    fcg_org_id              integer unsigned    NOT NULL,
    fcg_entry_uuid          varchar(36),
    fcg_action              varchar(20)         NOT NULL,
    fcg_year                integer,
    fcg_text                text,
    fcg_user_name           varchar(200),
    fcg_usr_id_create       integer unsigned,
    fcg_timestamp_create    timestamp           NOT NULL    DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (fcg_id),
    CONSTRAINT %PREFIX%_fk_fcg_org FOREIGN KEY (fcg_org_id) REFERENCES %PREFIX%_organizations (org_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fcg_usr_create FOREIGN KEY (fcg_usr_id_create) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT
)
ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS %PREFIX%_finance_cash_receipts
(
    fcv_id                  integer unsigned    NOT NULL    AUTO_INCREMENT,
    fcv_uuid                varchar(36)         NOT NULL,
    fcv_fce_id              integer unsigned    NOT NULL,
    fcv_name                varchar(150)        NOT NULL,
    fcv_type                varchar(50)         NOT NULL,
    fcv_size                integer unsigned    NOT NULL,
    fcv_hash                varchar(64)         NOT NULL,
    fcv_is_late             boolean             NOT NULL    DEFAULT false,
    fcv_user_name           varchar(200),
    fcv_usr_id_create       integer unsigned,
    fcv_timestamp_create    timestamp           NOT NULL    DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (fcv_id),
    CONSTRAINT %PREFIX%_uk_fcv_uuid UNIQUE (fcv_uuid),
    CONSTRAINT %PREFIX%_fk_fcv_fce FOREIGN KEY (fcv_fce_id) REFERENCES %PREFIX%_finance_cash_entries (fce_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fcv_usr_create FOREIGN KEY (fcv_usr_id_create) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT
)
ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS %PREFIX%_finance_cash_statements
(
    fcs_id                  integer unsigned    NOT NULL    AUTO_INCREMENT,
    fcs_uuid                varchar(36)         NOT NULL,
    fcs_fca_id              integer unsigned    NOT NULL,
    fcs_number              varchar(35),
    fcs_begin               date                NOT NULL,
    fcs_end                 date                NOT NULL,
    fcs_opening             decimal(12,2),
    fcs_closing             decimal(12,2),
    fcs_is_complete         boolean             NOT NULL    DEFAULT false,
    fcs_usr_id_create       integer unsigned,
    fcs_timestamp_create    timestamp           NOT NULL    DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (fcs_id),
    CONSTRAINT %PREFIX%_idx_fcs_uuid UNIQUE (fcs_uuid),
    CONSTRAINT %PREFIX%_fk_fcs_fca FOREIGN KEY (fcs_fca_id) REFERENCES %PREFIX%_finance_cash_accounts (fca_id) ON DELETE CASCADE ON UPDATE RESTRICT
)
ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS %PREFIX%_finance_cash_movements
(
    fcm_id                  integer unsigned    NOT NULL    AUTO_INCREMENT,
    fcm_uuid                varchar(36)         NOT NULL,
    fcm_fcs_id              integer unsigned    NOT NULL,
    fcm_fca_id              integer unsigned    NOT NULL,
    fcm_fce_id              integer unsigned,
    fcm_is_ignored          boolean             NOT NULL    DEFAULT false,
    fcm_date                date                NOT NULL,
    fcm_amount              decimal(12,2)       NOT NULL,
    fcm_partner             varchar(200),
    fcm_iban                varchar(34),
    fcm_purpose             varchar(500),
    fcm_text                varchar(200),
    fcm_reference           varchar(60),
    fcm_mandate             varchar(60),
    fcm_key                 varchar(64),
    PRIMARY KEY (fcm_id),
    CONSTRAINT %PREFIX%_idx_fcm_uuid UNIQUE (fcm_uuid),
    CONSTRAINT %PREFIX%_idx_fcm_fce UNIQUE (fcm_fce_id),
    CONSTRAINT %PREFIX%_fk_fcm_fcs FOREIGN KEY (fcm_fcs_id) REFERENCES %PREFIX%_finance_cash_statements (fcs_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fcm_fca FOREIGN KEY (fcm_fca_id) REFERENCES %PREFIX%_finance_cash_accounts (fca_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fcm_fce FOREIGN KEY (fcm_fce_id) REFERENCES %PREFIX%_finance_cash_entries (fce_id) ON DELETE SET NULL ON UPDATE RESTRICT
)
ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS %PREFIX%_finance_cash_rules
(
    fcx_id                  integer unsigned    NOT NULL    AUTO_INCREMENT,
    fcx_uuid                varchar(36)         NOT NULL,
    fcx_org_id              integer unsigned    NOT NULL,
    fcx_text                varchar(100)        NOT NULL,
    fcx_is_expense          boolean             NOT NULL    DEFAULT false,
    fcx_fcb_id_category     integer unsigned    NOT NULL,
    fcx_fcb_id_center       integer unsigned,
    fcx_usr_id_create       integer unsigned,
    fcx_timestamp_create    timestamp           NOT NULL    DEFAULT CURRENT_TIMESTAMP,
    fcx_usr_id_change       integer unsigned,
    fcx_timestamp_change    timestamp           NULL        DEFAULT NULL,
    PRIMARY KEY (fcx_id),
    CONSTRAINT %PREFIX%_idx_fcx_uuid UNIQUE (fcx_uuid),
    CONSTRAINT %PREFIX%_fk_fcx_org FOREIGN KEY (fcx_org_id) REFERENCES %PREFIX%_organizations (org_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fcx_category FOREIGN KEY (fcx_fcb_id_category) REFERENCES %PREFIX%_finance_cash_labels (fcb_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fcx_center FOREIGN KEY (fcx_fcb_id_center) REFERENCES %PREFIX%_finance_cash_labels (fcb_id) ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fcx_usr_create FOREIGN KEY (fcx_usr_id_create) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fcx_usr_change FOREIGN KEY (fcx_usr_id_change) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT
)
ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS %PREFIX%_finance_cash_settlements
(
    fch_id                  integer unsigned    NOT NULL    AUTO_INCREMENT,
    fch_uuid                varchar(36)         NOT NULL,
    fch_org_id              integer unsigned    NOT NULL,
    fch_begin               date                NOT NULL,
    fch_end                 date                NOT NULL,
    fch_data                text                NOT NULL,
    fch_hash                varchar(64)         NOT NULL,
    fch_status              varchar(10)         NOT NULL,
    fch_reason              varchar(250),
    fch_fca_id              integer unsigned,
    fch_user_name           varchar(200),
    fch_decided_by          varchar(200),
    fch_timestamp_decided   timestamp           NULL        DEFAULT NULL,
    fch_usr_id_create       integer unsigned,
    fch_timestamp_create    timestamp           NOT NULL    DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (fch_id),
    CONSTRAINT %PREFIX%_idx_fch_uuid UNIQUE (fch_uuid),
    CONSTRAINT %PREFIX%_fk_fch_org FOREIGN KEY (fch_org_id) REFERENCES %PREFIX%_organizations (org_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fch_fca FOREIGN KEY (fch_fca_id) REFERENCES %PREFIX%_finance_cash_accounts (fca_id) ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fch_usr_create FOREIGN KEY (fch_usr_id_create) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT
)
ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS %PREFIX%_finance_cash_recurring
(
    fcw_id                  integer unsigned    NOT NULL    AUTO_INCREMENT,
    fcw_uuid                varchar(36)         NOT NULL,
    fcw_org_id              integer unsigned    NOT NULL,
    fcw_fca_id              integer unsigned    NOT NULL,
    fcw_amount              decimal(12,2)       NOT NULL,
    fcw_partner             varchar(200),
    fcw_purpose             varchar(500)        NOT NULL,
    fcw_months              integer             NOT NULL,
    fcw_day                 integer             NOT NULL,
    fcw_next                date                NOT NULL,
    fcw_end                 date,
    fcw_fcb_id_category     integer unsigned,
    fcw_fcb_id_center       integer unsigned,
    fcw_usr_id_create       integer unsigned,
    fcw_timestamp_create    timestamp           NOT NULL    DEFAULT CURRENT_TIMESTAMP,
    fcw_usr_id_change       integer unsigned,
    fcw_timestamp_change    timestamp           NULL        DEFAULT NULL,
    PRIMARY KEY (fcw_id),
    CONSTRAINT %PREFIX%_idx_fcw_uuid UNIQUE (fcw_uuid),
    CONSTRAINT %PREFIX%_fk_fcw_org FOREIGN KEY (fcw_org_id) REFERENCES %PREFIX%_organizations (org_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fcw_fca FOREIGN KEY (fcw_fca_id) REFERENCES %PREFIX%_finance_cash_accounts (fca_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fcw_category FOREIGN KEY (fcw_fcb_id_category) REFERENCES %PREFIX%_finance_cash_labels (fcb_id) ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fcw_center FOREIGN KEY (fcw_fcb_id_center) REFERENCES %PREFIX%_finance_cash_labels (fcb_id) ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fcw_usr_create FOREIGN KEY (fcw_usr_id_create) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fcw_usr_change FOREIGN KEY (fcw_usr_id_change) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT
)
ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS %PREFIX%_finance_cash_items
(
    fit_id                  integer unsigned    NOT NULL    AUTO_INCREMENT,
    fit_uuid                varchar(36)         NOT NULL,
    fit_org_id              integer unsigned    NOT NULL,
    fit_kind                varchar(10)         NOT NULL,
    fit_amount              decimal(12,2)       NOT NULL,
    fit_partner             varchar(200)        NOT NULL,
    fit_purpose             varchar(500)        NOT NULL,
    fit_date                date                NOT NULL,
    fit_due                 date,
    fit_status              varchar(10)         NOT NULL,
    fit_reason              varchar(250),
    fit_decided_by          varchar(200),
    fit_timestamp_decided   timestamp           NULL        DEFAULT NULL,
    fit_fcb_id_category     integer unsigned,
    fit_fcb_id_center       integer unsigned,
    fit_usr_id_create       integer unsigned,
    fit_timestamp_create    timestamp           NOT NULL    DEFAULT CURRENT_TIMESTAMP,
    fit_usr_id_change       integer unsigned,
    fit_timestamp_change    timestamp           NULL        DEFAULT NULL,
    PRIMARY KEY (fit_id),
    CONSTRAINT %PREFIX%_idx_fit_uuid UNIQUE (fit_uuid),
    CONSTRAINT %PREFIX%_fk_fit_org FOREIGN KEY (fit_org_id) REFERENCES %PREFIX%_organizations (org_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fit_category FOREIGN KEY (fit_fcb_id_category) REFERENCES %PREFIX%_finance_cash_labels (fcb_id) ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fit_center FOREIGN KEY (fit_fcb_id_center) REFERENCES %PREFIX%_finance_cash_labels (fcb_id) ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fit_usr_create FOREIGN KEY (fit_usr_id_create) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fit_usr_change FOREIGN KEY (fit_usr_id_change) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT
)
ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS %PREFIX%_finance_cash_donations
(
    fdn_id                  integer unsigned    NOT NULL    AUTO_INCREMENT,
    fdn_uuid                varchar(36)         NOT NULL,
    fdn_org_id              integer unsigned    NOT NULL,
    fdn_year                integer             NOT NULL,
    fdn_number              integer             NOT NULL,
    fdn_name                varchar(200),
    fdn_amount              decimal(12,2),
    fdn_data                text                NOT NULL,
    fdn_reason              varchar(250),
    fdn_revoked_by          varchar(200),
    fdn_timestamp_revoked   timestamp           NULL        DEFAULT NULL,
    fdn_usr_id_create       integer unsigned,
    fdn_timestamp_create    timestamp           NOT NULL    DEFAULT CURRENT_TIMESTAMP,
    fdn_usr_id_change       integer unsigned,
    fdn_timestamp_change    timestamp           NULL        DEFAULT NULL,
    PRIMARY KEY (fdn_id),
    CONSTRAINT %PREFIX%_idx_fdn_uuid UNIQUE (fdn_uuid),
    CONSTRAINT %PREFIX%_idx_fdn_number UNIQUE (fdn_org_id, fdn_year, fdn_number),
    CONSTRAINT %PREFIX%_fk_fdn_org FOREIGN KEY (fdn_org_id) REFERENCES %PREFIX%_organizations (org_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fdn_usr_create FOREIGN KEY (fdn_usr_id_create) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fdn_usr_change FOREIGN KEY (fdn_usr_id_change) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT
)
ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS %PREFIX%_finance_cash_datev
(
    fct_id                  integer unsigned    NOT NULL    AUTO_INCREMENT,
    fct_uuid                varchar(36)         NOT NULL,
    fct_org_id              integer unsigned    NOT NULL,
    fct_data                text                NOT NULL,
    fct_usr_id_create       integer unsigned,
    fct_timestamp_create    timestamp           NOT NULL    DEFAULT CURRENT_TIMESTAMP,
    fct_usr_id_change       integer unsigned,
    fct_timestamp_change    timestamp           NULL        DEFAULT NULL,
    PRIMARY KEY (fct_id),
    CONSTRAINT %PREFIX%_idx_fct_uuid UNIQUE (fct_uuid),
    CONSTRAINT %PREFIX%_idx_fct_org UNIQUE (fct_org_id),
    CONSTRAINT %PREFIX%_fk_fct_org FOREIGN KEY (fct_org_id) REFERENCES %PREFIX%_organizations (org_id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fct_usr_create FOREIGN KEY (fct_usr_id_create) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT %PREFIX%_fk_fct_usr_change FOREIGN KEY (fct_usr_id_change) REFERENCES %PREFIX%_users (usr_id) ON DELETE SET NULL ON UPDATE RESTRICT
)
ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_unicode_ci;
