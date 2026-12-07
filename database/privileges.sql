-- Run as the database administrator after bookshelf.sql. Replace the example password first.
CREATE USER 'bookshelf_app'@'localhost' IDENTIFIED BY 'REPLACE_WITH_A_LONG_RANDOM_PASSWORD';
GRANT SELECT, INSERT ON bookshelf.`User` TO 'bookshelf_app'@'localhost';
GRANT SELECT, INSERT ON bookshelf.Book TO 'bookshelf_app'@'localhost';
GRANT SELECT, INSERT ON bookshelf.Author TO 'bookshelf_app'@'localhost';
GRANT SELECT, INSERT ON bookshelf.Genre TO 'bookshelf_app'@'localhost';
GRANT SELECT, INSERT ON bookshelf.BookAuthor TO 'bookshelf_app'@'localhost';
GRANT SELECT, INSERT ON bookshelf.BookGenre TO 'bookshelf_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON bookshelf.ShelfEntry TO 'bookshelf_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON bookshelf.Review TO 'bookshelf_app'@'localhost';
GRANT SELECT, INSERT, DELETE ON bookshelf.ProgressLog TO 'bookshelf_app'@'localhost';
GRANT SELECT, INSERT, UPDATE ON bookshelf.ReadingGoal TO 'bookshelf_app'@'localhost';
GRANT EXECUTE ON PROCEDURE bookshelf.GetBooksOnShelf TO 'bookshelf_app'@'localhost';
-- UPDATE is needed for duplicate-key handling during catalog imports.
GRANT UPDATE ON bookshelf.Book TO 'bookshelf_app'@'localhost';
GRANT UPDATE ON bookshelf.Author TO 'bookshelf_app'@'localhost';
GRANT UPDATE ON bookshelf.Genre TO 'bookshelf_app'@'localhost';
GRANT UPDATE ON bookshelf.BookAuthor TO 'bookshelf_app'@'localhost';
GRANT UPDATE ON bookshelf.BookGenre TO 'bookshelf_app'@'localhost';
SHOW GRANTS FOR 'bookshelf_app'@'localhost';
