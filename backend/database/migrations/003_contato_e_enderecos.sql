ALTER TABLE pessoas ADD COLUMN data_nascimento TEXT NULL;

ALTER TABLE pessoas ADD COLUMN email TEXT NULL;

ALTER TABLE pessoas ADD COLUMN telefone TEXT NULL;

CREATE UNIQUE INDEX IF NOT EXISTS idx_pessoas_email ON pessoas (email) WHERE email IS NOT NULL;

CREATE INDEX IF NOT EXISTS idx_pessoas_criado_em ON pessoas (criado_em);

CREATE INDEX IF NOT EXISTS idx_pessoas_atualizado_em ON pessoas (atualizado_em);

CREATE TABLE IF NOT EXISTS enderecos (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    pessoa_id      INTEGER NOT NULL REFERENCES pessoas (id) ON DELETE CASCADE ON UPDATE CASCADE,
    tipo           TEXT NOT NULL CHECK (tipo IN ('residencial', 'comercial', 'outro')),
    cep            TEXT NOT NULL CHECK (length(cep) = 8),
    logradouro     TEXT NOT NULL,
    numero         TEXT NOT NULL,
    complemento    TEXT NULL,
    bairro         TEXT NOT NULL,
    cidade         TEXT NOT NULL,
    uf             TEXT NOT NULL CHECK (length(uf) = 2),
    criado_em      TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now')),
    atualizado_em  TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%SZ', 'now'))
);

CREATE INDEX IF NOT EXISTS idx_enderecos_pessoa ON enderecos (pessoa_id);

CREATE UNIQUE INDEX IF NOT EXISTS idx_enderecos_unico
    ON enderecos (pessoa_id, cep, numero, COALESCE(complemento, ''));
