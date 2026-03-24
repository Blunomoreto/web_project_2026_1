-- =========================================================
-- seed.sql
-- Dados de demonstracao para SQLite
-- Senha das contas: demo123
-- =========================================================

PRAGMA foreign_keys = ON;

DELETE FROM messages;
DELETE FROM reservations;
DELETE FROM conversations;
DELETE FROM items;
DELETE FROM users;
DELETE FROM sqlite_sequence WHERE name IN ('users', 'items', 'conversations', 'messages', 'reservations');

INSERT INTO users (id, name, email, password_hash, created_at, updated_at) VALUES
(1, 'Ana Martins', 'ana@troca.local', '$2y$12$w3269lPodZFlDlVoHTbyiet30cpGAqWpUDOY5xxu5E13xSjZ9ak8y', '2026-03-20 09:00:00', '2026-03-20 09:00:00'),
(2, 'Bruno Lima', 'bruno@troca.local', '$2y$12$UTHdBn0qaXsOPmTns5zQnO9fbFD13/48AfnzA0AasBKOO/4ki19ka', '2026-03-20 09:15:00', '2026-03-20 09:15:00');

INSERT INTO items (id, owner_id, title, category, description, item_condition, status, city, public_contact, image_url, created_at, updated_at) VALUES
(1, 1, 'Jaqueta jeans azul', 'roupa', 'Jaqueta em bom estado, pouco usada, ideal para meia estacao. Entrego em maos na regiao central.', 'bom', 'disponivel', 'Sao Paulo - SP', 'WhatsApp: (11) 90000-0000', 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?auto=format&fit=crop&w=900&q=80', '2026-03-20 10:00:00', '2026-03-20 10:00:00'),
(2, 1, 'Kindle 10a geracao', 'utilidade', 'Leitor digital funcionando bem, acompanha cabo USB e capa simples. Troco por item util ou doo para quem realmente vai usar.', 'otimo', 'reservado', 'Sao Paulo - SP', 'Falar pelo chat do site primeiro', 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&w=900&q=80', '2026-03-20 11:00:00', '2026-03-23 09:00:00'),
(3, 2, 'Colecao de e-books de design', 'livro_eletronico', 'Anuncio de colecao digital para compartilhamento por link externo. O arquivo nao fica hospedado no sistema.', 'novo', 'disponivel', 'Campinas - SP', 'Contato por mensagem interna', 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&w=900&q=80', '2026-03-20 12:00:00', '2026-03-20 12:00:00'),
(4, 2, 'Mochila escolar preta', 'acessorio', 'Mochila usada, sem rasgos, com bastante espaco interno. Ja foi entregue e fica como exemplo de item finalizado.', 'regular', 'finalizado', 'Campinas - SP', NULL, 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=900&q=80', '2026-03-15 14:00:00', '2026-03-17 14:00:00');

INSERT INTO conversations (id, item_id, owner_id, interested_user_id, created_at, updated_at) VALUES
(1, 2, 1, 2, '2026-03-21 09:00:00', '2026-03-23 09:00:00'),
(2, 1, 1, 2, '2026-03-22 14:00:00', '2026-03-24 08:00:00'),
(3, 4, 2, 1, '2026-03-16 10:00:00', '2026-03-17 10:30:00');

INSERT INTO messages (id, conversation_id, sender_id, body, created_at) VALUES
(1, 1, 2, 'Oi! Tenho interesse no Kindle. Ele ainda esta funcionando normalmente?', '2026-03-21 09:10:00'),
(2, 1, 1, 'Sim, esta funcionando bem e posso entregar com a capa.', '2026-03-22 11:00:00'),
(3, 2, 2, 'A jaqueta ainda esta disponivel? Posso retirar no centro na sexta-feira.', '2026-03-24 08:00:00'),
(4, 3, 1, 'Recebi a mochila. Obrigado pela doacao!', '2026-03-17 10:00:00'),
(5, 3, 2, 'Que bom que deu certo. Aproveite bastante!', '2026-03-17 10:30:00');

INSERT INTO reservations (id, item_id, owner_id, interested_user_id, conversation_id, status, created_at, updated_at) VALUES
(1, 2, 1, 2, 1, 'approved', '2026-03-22 10:00:00', '2026-03-23 09:00:00'),
(2, 1, 1, 2, 2, 'requested', '2026-03-24 08:00:00', '2026-03-24 08:00:00'),
(3, 4, 2, 1, 3, 'completed', '2026-03-16 10:00:00', '2026-03-17 10:30:00');
