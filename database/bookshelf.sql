-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Oct 23, 2026 at 06:16 AM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

CREATE DATABASE IF NOT EXISTS `bookshelf` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `bookshelf`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `bookshelf`
--



-- --------------------------------------------------------

--
-- Table structure for table `Author`
--

CREATE TABLE `Author` (
  `author_id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `Author`
--

INSERT INTO `Author` (`author_id`, `name`) VALUES
(1, 'Frank Herbert'),
(2, 'Jane Austen'),
(3, 'J.R.R. Tolkien'),
(4, 'Harper Lee'),
(5, 'George Orwell'),
(6, 'F. Scott Fitzgerald'),
(7, 'J.K. Rowling'),
(8, 'J.D. Salinger'),
(9, 'Aldous Huxley'),
(10, 'Marcus Aurelius');

-- --------------------------------------------------------

--
-- Table structure for table `Book`
--

CREATE TABLE `Book` (
  `book_id` int(11) NOT NULL,
  `isbn` varchar(20) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `publication_year` int(11) DEFAULT NULL,
  `page_count` int(11) DEFAULT NULL,
  `cover_url` varchar(255) DEFAULT NULL,
  `external_catalog_id` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `Book`
--

INSERT INTO `Book` (`book_id`, `isbn`, `title`, `publication_year`, `page_count`, `cover_url`, `external_catalog_id`) VALUES
(1, '9780441172719', 'Dune', 1965, 412, NULL, 'OL45883W'),
(2, '9780141439518', 'Pride and Prejudice', 1813, 432, NULL, 'OL21507W'),
(3, '9780547928227', 'The Hobbit', 1937, 310, NULL, 'OL26360W'),
(4, '9780061120084', 'To Kill a Mockingbird', 1960, 281, NULL, 'OL752231W'),
(5, '9780451524935', '1984', 1949, 328, NULL, 'OL116105W'),
(6, '9780743273565', 'The Great Gatsby', 1925, 180, NULL, 'OL117353W'),
(7, '9780590353427', 'Harry Potter and the Sorcerer\'s Stone', 1997, 309, NULL, 'OL82533W'),
(8, '9780316769488', 'The Catcher in the Rye', 1951, 214, NULL, 'OL29543W'),
(9, '9780060850524', 'Brave New World', 1932, 288, NULL, 'OL117348W'),
(10, '9780544003415', 'The Lord of the Rings', 1954, 1178, NULL, 'OL27554W'),
(11, NULL, 'Meditations', 2002, 254, NULL, 'OL123456W'),
(12, '9780451526342', 'Animal Farm', 1945, 112, NULL, 'OL116129W');

-- --------------------------------------------------------

--
-- Table structure for table `BookAuthor`
--

CREATE TABLE `BookAuthor` (
  `book_id` int(11) NOT NULL,
  `author_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `BookAuthor`
--

INSERT INTO `BookAuthor` (`book_id`, `author_id`) VALUES
(1, 1),
(2, 2),
(3, 3),
(4, 4),
(5, 5),
(6, 6),
(7, 7),
(8, 8),
(9, 9),
(10, 3),
(11, 10),
(12, 5);

-- --------------------------------------------------------

--
-- Table structure for table `BookGenre`
--

CREATE TABLE `BookGenre` (
  `book_id` int(11) NOT NULL,
  `genre_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `BookGenre`
--

INSERT INTO `BookGenre` (`book_id`, `genre_id`) VALUES
(1, 1),
(2, 2),
(3, 3),
(4, 2),
(4, 4),
(5, 4),
(5, 5),
(6, 2),
(6, 4),
(7, 3),
(7, 6),
(8, 4),
(9, 1),
(9, 5),
(10, 3),
(10, 6),
(11, 2),
(12, 4),
(12, 5);

-- --------------------------------------------------------

--
-- Table structure for table `Genre`
--

CREATE TABLE `Genre` (
  `genre_id` int(11) NOT NULL,
  `name` varchar(60) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `Genre`
--

INSERT INTO `Genre` (`genre_id`, `name`) VALUES
(6, 'Adventure'),
(2, 'Classic'),
(5, 'Dystopian'),
(3, 'Fantasy'),
(4, 'Fiction'),
(1, 'Science Fiction');

-- --------------------------------------------------------

--
-- Table structure for table `ProgressLog`
--

CREATE TABLE `ProgressLog` (
  `user_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `entry_id` int(11) NOT NULL,
  `page_number` int(11) NOT NULL,
  `logged_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ProgressLog`
--

INSERT INTO `ProgressLog` (`user_id`, `book_id`, `entry_id`, `page_number`, `logged_at`) VALUES
(1, 1, 1, 60, '2026-10-02 10:00:00'),
(1, 1, 2, 120, '2026-10-05 10:00:00'),
(1, 1, 3, 180, '2026-10-21 10:00:00'),
(1, 5, 1, 50, '2026-10-06 09:00:00'),
(1, 5, 2, 100, '2026-10-08 09:00:00'),
(2, 9, 1, 150, '2026-10-04 19:00:00'),
(3, 10, 1, 200, '2026-10-03 20:00:00'),
(3, 10, 2, 400, '2026-10-07 20:00:00'),
(4, 11, 1, 80, '2026-10-09 18:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `ReadingGoal`
--

CREATE TABLE `ReadingGoal` (
  `goal_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `target_books` int(11) DEFAULT NULL,
  `year` int(11) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ReadingGoal`
--

INSERT INTO `ReadingGoal` (`goal_id`, `user_id`, `target_books`, `year`, `start_date`, `end_date`) VALUES
(1, 1, 24, 2026, '2026-01-01', '2026-12-31'),
(2, 2, 12, 2026, '2026-01-01', '2026-12-31'),
(3, 3, 20, 2026, '2026-01-01', '2026-12-31'),
(4, 4, 15, 2026, '2026-01-01', '2026-12-31');

-- --------------------------------------------------------

--
-- Table structure for table `Review`
--

CREATE TABLE `Review` (
  `user_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `rating` int(11) NOT NULL,
  `review_text` text DEFAULT NULL,
  `review_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `Review`
--

INSERT INTO `Review` (`user_id`, `book_id`, `rating`, `review_text`, `review_date`) VALUES
(1, 3, 5, 'Great adventure, fast read.', '2026-09-21'),
(2, 2, 5, 'A classic for a reason.', '2026-08-16'),
(2, 3, 4, 'Fun, a little slow at the start.', '2026-09-26'),
(3, 6, 4, 'Beautiful writing, slow middle.', '2026-07-11'),
(4, 2, 5, 'Worth rereading.', '2026-09-02'),
(4, 8, 3, 'Interesting, not my favorite.', '2026-06-13');

-- --------------------------------------------------------

--
-- Table structure for table `ShelfEntry`
--

CREATE TABLE `ShelfEntry` (
  `user_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `shelf_status` varchar(20) NOT NULL,
  `date_added` date NOT NULL,
  `date_finished` date DEFAULT NULL,
  `current_page` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ShelfEntry`
--

INSERT INTO `ShelfEntry` (`user_id`, `book_id`, `shelf_status`, `date_added`, `date_finished`, `current_page`) VALUES
(1, 1, 'Currently Reading', '2026-10-01', NULL, 180),
(1, 2, 'Read', '2026-10-21', '2026-10-21', 432),
(1, 3, 'Read', '2026-09-01', '2026-09-20', 310),
(1, 5, 'Currently Reading', '2026-10-05', NULL, 100),
(1, 7, 'Want to Read', '2026-10-10', NULL, 0),
(2, 2, 'Read', '2026-08-01', '2026-08-15', 432),
(2, 3, 'Read', '2026-09-05', '2026-09-25', 310),
(2, 4, 'Want to Read', '2026-10-11', NULL, 0),
(2, 9, 'Currently Reading', '2026-10-04', NULL, 150),
(3, 6, 'Read', '2026-07-01', '2026-07-10', 180),
(3, 10, 'Currently Reading', '2026-10-03', NULL, 400),
(3, 12, 'Want to Read', '2026-10-12', NULL, 0),
(4, 1, 'Want to Read', '2026-10-13', NULL, 0),
(4, 2, 'Read', '2026-08-20', '2026-09-01', 432),
(4, 8, 'Read', '2026-06-01', '2026-06-12', 214),
(4, 11, 'Currently Reading', '2026-10-09', NULL, 80);

-- --------------------------------------------------------

--
-- Table structure for table `User`
--

CREATE TABLE `User` (
  `user_id` int(11) NOT NULL,
  `first_name` varchar(60) DEFAULT NULL,
  `last_name` varchar(60) DEFAULT NULL,
  `email` varchar(120) NOT NULL,
  `created_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `User`
--

INSERT INTO `User` (`user_id`, `first_name`, `last_name`, `email`, `created_date`) VALUES
(1, 'Pranav', 'Elavarthi', 'pranav@example.com', '2026-01-15'),
(2, 'Dannon', 'Andrade', 'dannon@example.com', '2026-01-16'),
(3, 'Hriday', 'Sainathuni', 'hriday@example.com', '2026-01-17'),
(4, 'Shrihan', 'Vijay', 'shrihan@example.com', '2026-01-18');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `Author`
--
ALTER TABLE `Author`
  ADD PRIMARY KEY (`author_id`);

--
-- Indexes for table `Book`
--
ALTER TABLE `Book`
  ADD PRIMARY KEY (`book_id`),
  ADD UNIQUE KEY `isbn` (`isbn`);

--
-- Indexes for table `BookAuthor`
--
ALTER TABLE `BookAuthor`
  ADD PRIMARY KEY (`book_id`,`author_id`),
  ADD KEY `author_id` (`author_id`);

--
-- Indexes for table `BookGenre`
--
ALTER TABLE `BookGenre`
  ADD PRIMARY KEY (`book_id`,`genre_id`),
  ADD KEY `genre_id` (`genre_id`);

--
-- Indexes for table `Genre`
--
ALTER TABLE `Genre`
  ADD PRIMARY KEY (`genre_id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `ProgressLog`
--
ALTER TABLE `ProgressLog`
  ADD PRIMARY KEY (`user_id`,`book_id`,`entry_id`);

--
-- Indexes for table `ReadingGoal`
--
ALTER TABLE `ReadingGoal`
  ADD PRIMARY KEY (`goal_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `Review`
--
ALTER TABLE `Review`
  ADD PRIMARY KEY (`user_id`,`book_id`);

--
-- Indexes for table `ShelfEntry`
--
ALTER TABLE `ShelfEntry`
  ADD PRIMARY KEY (`user_id`,`book_id`),
  ADD KEY `book_id` (`book_id`);

--
-- Indexes for table `User`
--
ALTER TABLE `User`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `Author`
--
ALTER TABLE `Author`
  MODIFY `author_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `Book`
--
ALTER TABLE `Book`
  MODIFY `book_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `Genre`
--
ALTER TABLE `Genre`
  MODIFY `genre_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `ReadingGoal`
--
ALTER TABLE `ReadingGoal`
  MODIFY `goal_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `User`
--
ALTER TABLE `User`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `BookAuthor`
--
ALTER TABLE `BookAuthor`
  ADD CONSTRAINT `bookauthor_ibfk_1` FOREIGN KEY (`book_id`) REFERENCES `Book` (`book_id`),
  ADD CONSTRAINT `bookauthor_ibfk_2` FOREIGN KEY (`author_id`) REFERENCES `Author` (`author_id`);

--
-- Constraints for table `BookGenre`
--
ALTER TABLE `BookGenre`
  ADD CONSTRAINT `bookgenre_ibfk_1` FOREIGN KEY (`book_id`) REFERENCES `Book` (`book_id`),
  ADD CONSTRAINT `bookgenre_ibfk_2` FOREIGN KEY (`genre_id`) REFERENCES `Genre` (`genre_id`);

--
-- Constraints for table `ProgressLog`
--
ALTER TABLE `ProgressLog`
  ADD CONSTRAINT `progresslog_ibfk_1` FOREIGN KEY (`user_id`,`book_id`) REFERENCES `ShelfEntry` (`user_id`, `book_id`);

--
-- Constraints for table `ReadingGoal`
--
ALTER TABLE `ReadingGoal`
  ADD CONSTRAINT `readinggoal_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `User` (`user_id`);

--
-- Constraints for table `Review`
--
ALTER TABLE `Review`
  ADD CONSTRAINT `review_ibfk_1` FOREIGN KEY (`user_id`,`book_id`) REFERENCES `ShelfEntry` (`user_id`, `book_id`);

--
-- Constraints for table `ShelfEntry`
--
ALTER TABLE `ShelfEntry`
  ADD CONSTRAINT `shelfentry_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `User` (`user_id`),
  ADD CONSTRAINT `shelfentry_ibfk_2` FOREIGN KEY (`book_id`) REFERENCES `Book` (`book_id`);
--
-- Advanced SQL: CHECK constraint (present in the bookshelf database, omitted by the phpMyAdmin export)
--
ALTER TABLE `Review` ADD CONSTRAINT `chk_rating` CHECK (`rating` BETWEEN 1 AND 5);

-- Final app changes (retain all ten Milestone 2 tables).
ALTER TABLE `User` ADD COLUMN password_hash VARCHAR(255) NULL;
ALTER TABLE `Book` ADD UNIQUE KEY uq_external_catalog_id (external_catalog_id), ADD CONSTRAINT chk_page_count CHECK (page_count IS NULL OR page_count > 0);
ALTER TABLE `ShelfEntry` ADD CONSTRAINT chk_shelf_status CHECK (shelf_status IN ('Want to Read','Currently Reading','Read')), ADD CONSTRAINT chk_current_page CHECK (current_page >= 0);
ALTER TABLE `ProgressLog` ADD CONSTRAINT chk_log_page CHECK (page_number >= 0);
ALTER TABLE `ReadingGoal` ADD UNIQUE KEY uq_goal_user_year (user_id, year), ADD CONSTRAINT chk_target CHECK (target_books > 0);
COMMIT;

DELIMITER $$
CREATE PROCEDURE GetBooksOnShelf(IN p_user_id INT, IN p_status VARCHAR(20))
SQL SECURITY INVOKER
BEGIN
 SELECT b.book_id,b.title,b.cover_url,b.page_count,s.shelf_status,s.current_page,s.date_added,s.date_finished,
 (SELECT GROUP_CONCAT(a.name ORDER BY a.name SEPARATOR ', ') FROM BookAuthor ba JOIN Author a ON a.author_id=ba.author_id WHERE ba.book_id=b.book_id) AS authors,
 r.rating
 FROM ShelfEntry s JOIN Book b ON b.book_id=s.book_id
 LEFT JOIN Review r ON r.user_id=s.user_id AND r.book_id=s.book_id
 WHERE s.user_id=p_user_id AND s.shelf_status COLLATE utf8mb4_general_ci = p_status COLLATE utf8mb4_general_ci;
END$$
DELIMITER ;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
