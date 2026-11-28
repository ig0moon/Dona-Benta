-- Run once on an existing TiDB database to enable native account passwords and image storage.
ALTER TABLE perfis ADD COLUMN IF NOT EXISTS senha_hash VARCHAR(255) DEFAULT NULL;
UPDATE perfis SET email = NULL, role = 'cliente' WHERE id = 'admin-dona-benta' AND senha_hash IS NULL;

CREATE TABLE IF NOT EXISTS arquivos (
    bucket VARCHAR(40) NOT NULL,
    path VARCHAR(500) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    conteudo LONGBLOB NOT NULL,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (bucket, path)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Número do pedido único (o servidor passou a gerar o número; o índice impede repetição).
-- 1) Antes, confira se já existem números repetidos. Se a consulta abaixo retornar linhas,
--    corrija esses pedidos (ou deixe numero_pedido = NULL neles) antes do passo 2.
--    SELECT numero_pedido, COUNT(*) FROM pedidos WHERE numero_pedido IS NOT NULL GROUP BY numero_pedido HAVING COUNT(*) > 1;
-- 2) Troque o índice comum pelo índice único:
ALTER TABLE pedidos DROP INDEX IF EXISTS idx_pedidos_numero;
ALTER TABLE pedidos ADD UNIQUE INDEX IF NOT EXISTS uq_pedidos_numero (numero_pedido);

-- Registros de acesso (Marco Civil da Internet, art. 15): data, hora e IP de logins e cadastros,
-- guardados por 6 meses. A limpeza do que passou do prazo é feita pelo próprio site.
CREATE TABLE IF NOT EXISTS registros_acesso (
    id BIGINT AUTO_INCREMENT NOT NULL,
    perfil_id VARCHAR(255) NOT NULL,
    evento VARCHAR(30) NOT NULL,
    ip VARCHAR(45) NOT NULL,
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_registros_perfil (perfil_id),
    INDEX idx_registros_criado_em (criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Frete da entrega: valor fixo definido no servidor (LOJA_FRETE) e guardado em cada pedido.
-- valor_total passa a ser subtotal dos itens + frete. Pedidos antigos ficam com frete 0.
-- Rode uma vez só (se a coluna já existir, o erro "Duplicate column name" pode ser ignorado).
ALTER TABLE pedidos ADD COLUMN frete DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER valor_total;

-- Várias fotos por produto: a capa continua em imagem_url; as demais ficam aqui (lista JSON).
-- Rode uma vez só (se a coluna já existir, o erro "Duplicate column name" pode ser ignorado).
ALTER TABLE produtos ADD COLUMN imagens_extras TEXT DEFAULT NULL AFTER imagem_url;
