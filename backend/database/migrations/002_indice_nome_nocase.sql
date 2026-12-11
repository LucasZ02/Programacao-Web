DROP INDEX IF EXISTS idx_pessoas_nome;

CREATE INDEX IF NOT EXISTS idx_pessoas_nome_nocase ON pessoas (nome COLLATE NOCASE, id);
