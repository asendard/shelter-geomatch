<?php
// MySQL DDL commits immediately. Each step can resume after an interruption.
function hasColumn(string $table,string $column):bool {
    return (bool)sql('SELECT COUNT(*) FROM information_schema.columns
        WHERE table_schema=DATABASE() AND table_name=? AND column_name=?',[$table,$column])->fetchColumn();
}
if (!hasColumn('sgm_users','session_version')) {
    sql("ALTER TABLE sgm_users ADD session_version INT NOT NULL DEFAULT 1,
        ADD pending BOOLEAN NOT NULL DEFAULT FALSE, ADD email VARCHAR(254) UNIQUE NULL");
}
sql("CREATE TABLE IF NOT EXISTS sgm_tokens (
    user_id INT PRIMARY KEY, token_hash CHAR(64) NOT NULL UNIQUE,
    purpose ENUM('activate','reset') NOT NULL, expires BIGINT NOT NULL,
    FOREIGN KEY(user_id) REFERENCES sgm_users(id)
) ENGINE=InnoDB");
sql("CREATE TABLE IF NOT EXISTS sgm_clients (
    id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) UNIQUE NOT NULL,
    active BOOLEAN NOT NULL DEFAULT FALSE
) ENGINE=InnoDB");
if (!sql('SELECT COUNT(*) FROM sgm_clients')->fetchColumn()) {
    sql('INSERT INTO sgm_clients(id,name,active) VALUES(1,?,1),(2,?,0)',[
        getenv('SGM_DEMO')==='1'?'Simulasi':'J&T Express','JNE Express'
    ]);
}
if (!hasColumn('dc','client_id')) {
    sql('ALTER TABLE dc ADD client_id INT NOT NULL DEFAULT 1,
         ADD INDEX client_status(client_id,is_active,verified),
         ADD FOREIGN KEY(client_id) REFERENCES sgm_clients(id)');
}
// Names are unique within a client. Keep every row when replacing the legacy global constraint.
if(sql("SELECT COUNT(*) FROM information_schema.statistics
    WHERE table_schema=DATABASE() AND table_name='dc' AND index_name='name' AND non_unique=0")->fetchColumn()){
    sql("ALTER TABLE dc ADD UNIQUE KEY client_name(client_id,name), DROP INDEX name");
}
if (!hasColumn('sgm_audit','target_user')) {
    sql('ALTER TABLE sgm_audit ADD target_user INT NULL, ADD client_id INT NULL');
}
sql('INSERT IGNORE INTO sgm_migrations(version) VALUES(2)');
