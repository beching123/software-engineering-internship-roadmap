INSERT INTO book (isbn, title, author, available_copies)
VALUES ('9780132350884', 'Clean Code', 'Robert C. Martin', 4) ON CONFLICT (isbn) DO NOTHING;