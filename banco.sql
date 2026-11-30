-- =====================================================================
-- Doce Encomenda - banco de dados (MariaDB/MySQL do XAMPP)
-- Pode ser importado varias vezes: nao apaga nem duplica dados existentes.
-- =====================================================================
CREATE DATABASE IF NOT EXISTS doceria CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE doceria;

-- ---------- Tabelas ----------
CREATE TABLE IF NOT EXISTS lojas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(80) NOT NULL,
  bairro VARCHAR(60) NOT NULL,
  endereco VARCHAR(160) NOT NULL,
  telefone VARCHAR(20) NOT NULL,
  horario VARCHAR(60) NOT NULL,
  abre TIME NOT NULL,
  fecha TIME NOT NULL,
  destaque VARCHAR(40) NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_loja_nome (nome)
);

CREATE TABLE IF NOT EXISTS produtos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(80) NOT NULL,
  categoria VARCHAR(30) NOT NULL,
  descricao VARCHAR(200) NULL,
  preco DECIMAL(10,2) NOT NULL,
  imagem VARCHAR(255) NULL,
  destaque TINYINT(1) NOT NULL DEFAULT 0,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_produto_nome (nome)
);

CREATE TABLE IF NOT EXISTS pedidos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cliente VARCHAR(80) NOT NULL,
  telefone VARCHAR(20) NOT NULL,
  loja_id INT NULL,
  produto_id INT NOT NULL,
  quantidade INT NOT NULL,
  tipo_entrega VARCHAR(20) NOT NULL DEFAULT 'levar',
  data_entrega DATE NOT NULL,
  endereco VARCHAR(200) NULL,
  homenageado VARCHAR(80) NULL,
  mensagem VARCHAR(150) NULL,
  observacao VARCHAR(200) NULL,
  desconto DECIMAL(10,2) NOT NULL DEFAULT 0,
  frete DECIMAL(10,2) NOT NULL DEFAULT 0,
  total DECIMAL(10,2) NOT NULL,
  status ENUM('Pendente','Em produção','Entregue','Cancelado') NOT NULL DEFAULT 'Pendente',
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (produto_id) REFERENCES produtos(id)
);

-- ---------- Atualizacao de bancos criados na versao anterior ----------
ALTER TABLE produtos ADD COLUMN IF NOT EXISTS imagem VARCHAR(255) NULL;
ALTER TABLE produtos ADD COLUMN IF NOT EXISTS destaque TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE pedidos ADD COLUMN IF NOT EXISTS loja_id INT NULL;
ALTER TABLE pedidos ADD COLUMN IF NOT EXISTS endereco VARCHAR(200) NULL;
ALTER TABLE pedidos ADD COLUMN IF NOT EXISTS homenageado VARCHAR(80) NULL;
ALTER TABLE pedidos ADD COLUMN IF NOT EXISTS mensagem VARCHAR(150) NULL;
ALTER TABLE pedidos MODIFY tipo_entrega VARCHAR(20) NOT NULL DEFAULT 'levar';
UPDATE pedidos SET tipo_entrega = 'levar' WHERE tipo_entrega = 'retirada';
UPDATE produtos SET categoria = 'Docinhos' WHERE categoria = 'Doces';
ALTER TABLE produtos ADD UNIQUE INDEX IF NOT EXISTS uq_produto_nome (nome);

-- ---------- Lojas (3 unidades) ----------
INSERT IGNORE INTO lojas (nome, bairro, endereco, telefone, horario, abre, fecha, destaque, ativo) VALUES
('Sabor de Casa Asa Sul','Asa Sul','CLS 405, Bloco A, Loja 12 - Asa Sul, Brasília - DF','(61) 3333-0101','Todos os dias, das 8h às 20h','08:00:00','20:00:00','Loja principal',1),
('Sabor de Casa Lago Norte','Lago Norte','SHIN CA 5, Lote 3, Loja 7 - Lago Norte, Brasília - DF','(61) 3333-0202','Todos os dias, das 9h às 19h','09:00:00','19:00:00','Especialista em festas',1),
('Sabor de Casa Águas Claras','Águas Claras','Rua 25 Sul, Lote 4, Loja 3 - Águas Claras, Brasília - DF','(61) 3333-0303','Todos os dias, das 10h às 22h','10:00:00','22:00:00','Aberta até mais tarde',1);

-- ---------- Catalogo (91 produtos) ----------
INSERT IGNORE INTO produtos (nome, categoria, descricao, preco, imagem, destaque, ativo) VALUES
('Bolo de Chocolate','Bolos','Massa fofinha com cobertura de brigadeiro (serve 10).',65.00,NULL,0,1),
('Bolo de Cenoura','Bolos','Cobertura de chocolate cremoso (serve 10).',55.00,NULL,0,1),
('Bolo de Morango','Bolos','Massa branca com creme e morangos frescos (serve 10).',75.00,NULL,0,1),
('Bolo de Ninho com Morango','Bolos','Recheio de leite ninho e morangos (serve 10).',85.00,NULL,1,1),
('Bolo Red Velvet','Bolos','Massa aveludada com cream cheese (serve 10).',90.00,NULL,1,1),
('Bolo de Coco','Bolos','Massa úmida com coco fresco (serve 10).',58.00,NULL,0,1),
('Bolo de Limão','Bolos','Massa leve com calda e cobertura de limão (serve 10).',60.00,NULL,0,1),
('Bolo Prestígio','Bolos','Chocolate com recheio de coco cremoso (serve 10).',78.00,NULL,0,1),
('Bolo de Fubá','Bolos','Clássico caseiro, ótimo com café (serve 8).',38.00,NULL,0,1),
('Bolo Floresta Negra','Bolos','Chocolate, cereja e chantilly (serve 10).',95.00,NULL,0,1),
('Torta de Limão','Tortas','Base crocante e creme de limão com merengue.',48.00,NULL,0,1),
('Torta de Morango','Tortas','Creme de baunilha e morangos frescos.',52.00,NULL,0,1),
('Torta Holandesa','Tortas','Base de biscoito, creme branco e cobertura de chocolate.',50.00,NULL,0,1),
('Mousse de Chocolate (copo)','Mousses','Copo de 150 g, cremoso e aerado.',9.00,NULL,0,1),
('Mousse de Maracujá (copo)','Mousses','Copo de 150 g, cremoso e aerado.',9.00,NULL,1,1),
('Mousse de Limão (copo)','Mousses','Copo de 150 g, cremoso e aerado.',9.00,NULL,0,1),
('Mousse de Morango (copo)','Mousses','Copo de 150 g, cremoso e aerado.',9.50,NULL,0,1),
('Mousse de Leite Ninho (copo)','Mousses','Copo de 150 g, cremoso e aerado.',10.00,NULL,0,1),
('Mousse de Coco (copo)','Mousses','Copo de 150 g, cremoso e aerado.',9.00,NULL,0,1),
('Mousse de Doce de Leite (copo)','Mousses','Copo de 150 g, cremoso e aerado.',10.00,NULL,0,1),
('Mousse de Café (copo)','Mousses','Copo de 150 g, cremoso e aerado.',10.00,NULL,0,1),
('Mousse de Chocolate Branco (copo)','Mousses','Copo de 150 g, cremoso e aerado.',10.50,NULL,0,1),
('Mousse de Abacaxi (copo)','Mousses','Copo de 150 g, cremoso e aerado.',9.00,NULL,0,1),
('Sorvete de Creme (pote 500 ml)','Sorvetes','Sorvete artesanal em pote de 500 ml.',24.00,NULL,0,1),
('Sorvete de Chocolate (pote 500 ml)','Sorvetes','Sorvete artesanal em pote de 500 ml.',26.00,NULL,0,1),
('Sorvete de Morango (pote 500 ml)','Sorvetes','Sorvete artesanal em pote de 500 ml.',26.00,NULL,0,1),
('Sorvete de Flocos (pote 500 ml)','Sorvetes','Sorvete artesanal em pote de 500 ml.',27.00,NULL,0,1),
('Sorvete de Napolitano (pote 500 ml)','Sorvetes','Sorvete artesanal em pote de 500 ml.',27.00,NULL,0,1),
('Sorvete de Coco (pote 500 ml)','Sorvetes','Sorvete artesanal em pote de 500 ml.',26.00,NULL,0,1),
('Sorvete de Pistache (pote 500 ml)','Sorvetes','Sorvete artesanal em pote de 500 ml.',34.00,NULL,0,1),
('Sorvete de Doce de Leite (pote 500 ml)','Sorvetes','Sorvete artesanal em pote de 500 ml.',27.00,NULL,0,1),
('Sorvete de Maracujá (pote 500 ml)','Sorvetes','Sorvete artesanal em pote de 500 ml.',25.00,NULL,0,1),
('Sorvete de Limão Siciliano (pote 500 ml)','Sorvetes','Sorvete artesanal em pote de 500 ml.',26.00,NULL,0,1),
('Picolé de Morango','Picolés','Picolé artesanal feito com frutas e ingredientes selecionados.',5.50,NULL,0,1),
('Picolé de Chocolate','Picolés','Picolé artesanal feito com frutas e ingredientes selecionados.',6.50,NULL,0,1),
('Picolé de Limão','Picolés','Picolé artesanal feito com frutas e ingredientes selecionados.',5.50,NULL,0,1),
('Picolé de Uva','Picolés','Picolé artesanal feito com frutas e ingredientes selecionados.',5.50,NULL,0,1),
('Picolé de Coco','Picolés','Picolé artesanal feito com frutas e ingredientes selecionados.',6.00,NULL,0,1),
('Picolé de Maracujá','Picolés','Picolé artesanal feito com frutas e ingredientes selecionados.',5.50,NULL,0,1),
('Picolé de Abacaxi com Hortelã','Picolés','Picolé artesanal feito com frutas e ingredientes selecionados.',6.00,NULL,0,1),
('Picolé de Milho Verde','Picolés','Picolé artesanal feito com frutas e ingredientes selecionados.',6.50,NULL,0,1),
('Picolé de Leite Condensado','Picolés','Picolé artesanal feito com frutas e ingredientes selecionados.',6.50,NULL,0,1),
('Picolé de Manga','Picolés','Picolé artesanal feito com frutas e ingredientes selecionados.',5.50,NULL,0,1),
('Brigadeiro Tradicional (unidade)','Docinhos','Clássico de chocolate com granulado.',2.80,NULL,0,1),
('Brigadeiro Gourmet (unidade)','Docinhos','Brigadeiro belga, mínimo recomendado de 25 unidades.',3.50,NULL,0,1),
('Brigadeiro Belga (unidade)','Docinhos','Chocolate belga com cobertura crocante.',3.50,NULL,1,1),
('Beijinho (unidade)','Docinhos','Coco cremoso com cravo.',2.80,NULL,0,1),
('Cajuzinho (unidade)','Docinhos','Amendoim e chocolate, enrolado no açúcar.',2.80,NULL,0,1),
('Olho de Sogra (unidade)','Docinhos','Ameixa recheada com doce de coco.',3.20,NULL,0,1),
('Casadinho (unidade)','Docinhos','Brigadeiro de chocolate com brigadeiro branco.',3.20,NULL,0,1),
('Bicho de Pé (unidade)','Docinhos','Brigadeiro de morango com açúcar cristal.',3.00,NULL,0,1),
('Surpresa de Uva (unidade)','Docinhos','Uva envolta em brigadeiro branco.',3.50,NULL,0,1),
('Coxinha (unidade)','Salgados','Frango com catupiry, frita na hora.',4.50,NULL,0,1),
('Enroladinho de Salsicha (unidade)','Salgados','Massa macia assada com salsicha.',4.00,NULL,0,1),
('Kibe (unidade)','Salgados','Carne moída com trigo e hortelã.',4.50,NULL,0,1),
('Sanduíche Natural (unidade)','Salgados','Pão de forma, frango desfiado, cenoura e alface.',11.00,NULL,0,1),
('Pastel de Forno (unidade)','Salgados','Recheio de carne ou queijo, assado.',4.50,NULL,0,1),
('Empada de Frango (unidade)','Salgados','Massa amanteigada com recheio cremoso.',5.00,NULL,0,1),
('Esfiha de Carne (unidade)','Salgados','Esfiha aberta com carne temperada.',4.80,NULL,0,1),
('Pão de Queijo (unidade)','Salgados','Receita mineira, crocante por fora e macio por dentro.',2.50,NULL,0,1),
('Risole de Presunto e Queijo (unidade)','Salgados','Massa fina e recheio de presunto com queijo.',4.50,NULL,0,1),
('Suco de Laranja (copo 400 ml)','Sucos','Suco natural, feito na hora.',8.00,NULL,0,1),
('Suco de Limão (copo 400 ml)','Sucos','Suco natural, feito na hora.',7.00,NULL,0,1),
('Suco de Maracujá (copo 400 ml)','Sucos','Suco natural, feito na hora.',8.50,NULL,0,1),
('Suco de Abacaxi (copo 400 ml)','Sucos','Suco natural, feito na hora.',8.00,NULL,0,1),
('Suco de Abacaxi com Hortelã (copo 400 ml)','Sucos','Suco natural, feito na hora.',8.50,NULL,0,1),
('Suco de Acerola (copo 400 ml)','Sucos','Suco natural, feito na hora.',8.00,NULL,0,1),
('Suco de Goiaba (copo 400 ml)','Sucos','Suco natural, feito na hora.',8.00,NULL,0,1),
('Suco de Caju (copo 400 ml)','Sucos','Suco natural, feito na hora.',8.50,NULL,0,1),
('Suco de Manga (copo 400 ml)','Sucos','Suco natural, feito na hora.',8.50,NULL,0,1),
('Suco de Morango (copo 400 ml)','Sucos','Suco natural, feito na hora.',9.00,NULL,0,1),
('Suco de Uva (copo 400 ml)','Sucos','Suco natural, feito na hora.',8.50,NULL,0,1),
('Suco de Melancia (copo 400 ml)','Sucos','Suco natural, feito na hora.',7.50,NULL,0,1),
('Suco de Graviola (copo 400 ml)','Sucos','Suco natural, feito na hora.',9.50,NULL,0,1),
('Suco de Cupuaçu (copo 400 ml)','Sucos','Suco natural, feito na hora.',10.00,NULL,0,1),
('Suco de Tangerina (copo 400 ml)','Sucos','Suco natural, feito na hora.',8.00,NULL,0,1),
('Refrigerante Cola (lata 350 ml)','Refrigerantes','Lata gelada de 350 ml.',5.50,NULL,0,1),
('Refrigerante Cola Zero (lata 350 ml)','Refrigerantes','Lata gelada de 350 ml.',5.50,NULL,0,1),
('Refrigerante Guaraná (lata 350 ml)','Refrigerantes','Lata gelada de 350 ml.',5.50,NULL,0,1),
('Refrigerante Guaraná Zero (lata 350 ml)','Refrigerantes','Lata gelada de 350 ml.',5.50,NULL,0,1),
('Refrigerante Laranja (lata 350 ml)','Refrigerantes','Lata gelada de 350 ml.',5.50,NULL,0,1),
('Refrigerante Limão (lata 350 ml)','Refrigerantes','Lata gelada de 350 ml.',5.50,NULL,0,1),
('Refrigerante Uva (lata 350 ml)','Refrigerantes','Lata gelada de 350 ml.',5.50,NULL,0,1),
('Refrigerante Água Tônica (lata 350 ml)','Refrigerantes','Lata gelada de 350 ml.',6.00,NULL,0,1),
('Refrigerante Ginger Ale (lata 350 ml)','Refrigerantes','Lata gelada de 350 ml.',6.00,NULL,0,1),
('Refrigerante Soda Limonada (lata 350 ml)','Refrigerantes','Lata gelada de 350 ml.',6.00,NULL,0,1),
('Kit Mini Festa (15 pessoas)','Kits de Festa','1 bolo, 50 docinhos e 40 salgados variados.',215.00,NULL,0,1),
('Kit Festa Média (30 pessoas)','Kits de Festa','2 bolos, 100 docinhos e 120 salgados variados.',420.00,NULL,1,1),
('Kit Festa Grande (50 pessoas)','Kits de Festa','3 bolos, 180 docinhos e 200 salgados variados.',690.00,NULL,0,1),
('Kit Salgados (100 unidades)','Kits de Festa','Coxinha, kibe, enroladinho e pastel de forno.',360.00,NULL,0,1),
('Kit Docinhos (100 unidades)','Kits de Festa','Brigadeiros, beijinhos, cajuzinhos e casadinhos.',260.00,NULL,0,1);

-- Imagem padrao por categoria (so preenche onde ainda nao ha foto)
UPDATE produtos SET imagem = CASE categoria
  WHEN 'Bolos' THEN 'imagens/placeholders/bolos.svg'
  WHEN 'Tortas' THEN 'imagens/placeholders/tortas.svg'
  WHEN 'Mousses' THEN 'imagens/placeholders/mousses.svg'
  WHEN 'Sorvetes' THEN 'imagens/placeholders/sorvetes.svg'
  WHEN 'Picolés' THEN 'imagens/placeholders/picoles.svg'
  WHEN 'Docinhos' THEN 'imagens/placeholders/docinhos.svg'
  WHEN 'Salgados' THEN 'imagens/placeholders/salgados.svg'
  WHEN 'Sucos' THEN 'imagens/placeholders/sucos.svg'
  WHEN 'Refrigerantes' THEN 'imagens/placeholders/refrigerantes.svg'
  WHEN 'Kits de Festa' THEN 'imagens/placeholders/festas.svg'
  ELSE 'imagens/placeholders/padrao.svg' END
WHERE imagem IS NULL OR imagem = '';

-- ---------- Tabela de Clientes (Regra de Negocio: cadastro obrigatorio) ----------
CREATE TABLE IF NOT EXISTS clientes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(80) NOT NULL,
  email VARCHAR(120) NOT NULL,
  cpf VARCHAR(14) NOT NULL,
  telefone VARCHAR(20) NOT NULL,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_cliente_cpf (cpf),
  UNIQUE KEY uq_cliente_email (email)
);

-- ---------- Vinculo do cliente e forma de pagamento nos pedidos ----------
ALTER TABLE pedidos ADD COLUMN IF NOT EXISTS cliente_id INT NULL AFTER id;
ALTER TABLE pedidos ADD COLUMN IF NOT EXISTS forma_pagamento VARCHAR(30) NOT NULL DEFAULT 'Pix' AFTER tipo_entrega;