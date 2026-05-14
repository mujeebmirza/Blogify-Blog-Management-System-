-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 28, 2026 at 09:30 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `blog_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `category_name`, `description`, `created_at`) VALUES
(1, 'Technology', 'Latest tech news, gadgets, software, and innovations', '2026-04-28 18:19:22'),
(2, 'Lifestyle', 'Daily living tips, personal growth, and wellness', '2026-04-28 18:19:22'),
(3, 'Travel', 'Destinations, travel guides, and adventure stories', '2026-04-28 18:19:22'),
(4, 'Food', 'Recipes, cooking tips, and restaurant reviews', '2026-04-28 18:19:22'),
(6, 'Health', 'Fitness, nutrition, and mental wellbeing', '2026-04-28 18:19:22'),
(7, 'Education', 'Learning resources, study tips, and online courses', '2026-04-28 18:19:22'),
(8, 'Entertainment', 'Movies, music, games, and pop culture', '2026-04-28 18:19:22'),
(9, 'Science', 'Scientific discoveries, research, and space', '2026-04-28 18:19:22'),
(10, 'Sports', 'Sports news, fitness routines, and athletics', '2026-04-28 18:19:22'),
(11, 'Finance', 'Personal finance, investing, and money management', '2026-04-28 18:19:22'),
(12, 'Photography', 'Camera tips, editing, and photo inspiration', '2026-04-28 18:19:22'),
(13, 'Business', 'Entrepreneurship, marketing, and career advice', '2026-04-28 18:19:58');

-- --------------------------------------------------------

--
-- Table structure for table `comments`
--

CREATE TABLE `comments` (
  `comment_id` int(11) NOT NULL,
  `post_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `parent_comment_id` int(11) DEFAULT NULL,
  `content` text NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `comments`
--

INSERT INTO `comments` (`comment_id`, `post_id`, `user_id`, `parent_comment_id`, `content`, `status`, `created_at`) VALUES
(1, 2, 2, NULL, 'thanks', 'approved', '2026-04-28 18:38:10'),
(3, 2, 3, NULL, 'Excellent', 'approved', '2026-04-28 18:39:37');

-- --------------------------------------------------------

--
-- Table structure for table `posts`
--

CREATE TABLE `posts` (
  `post_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `content` text NOT NULL,
  `slug` varchar(200) NOT NULL,
  `status` enum('draft','published','archived') DEFAULT 'draft',
  `featured_image` varchar(255) DEFAULT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `posts`
--

INSERT INTO `posts` (`post_id`, `user_id`, `category_id`, `title`, `content`, `slug`, `status`, `featured_image`, `image_url`, `published_at`, `created_at`, `updated_at`) VALUES
(2, 2, 1, 'AI in Ecommerce Analytics: The Rise of Predictive Analytics and Personalization', 'Growth in ecommerce has moved past reporting only what has happened. The most successful progressive teams now require systems that can identify future steps and how to implement them. Traditional ecommerce analytics and reporting remain important, but they do not address the dynamic demand and rising acquisition costs businesses face today.\r\n\r\nA McKinsey & Company study shows that although organizations are gathering much more data than ever, most struggle to implement the strategies needed for instant decision-making. Also, Gartner predicts that by 2027, 50% of business decisions will be augmented or automated by AI, highlighting a very popular shift toward predictive and prescriptive analytics models.\r\n\r\nData analytics for ecommerce is always improving, giving businesses more opportunities to fully optimize their strategies. Predictive customer analytics and AI-based solutions allow teams to predict possible demand while personalizing experiences on an as-and-when basis. Rather than standard fixed dashboards, decision-makers within brands receive proactive insights that directly influence pricing, inventory, and marketing decisions.\r\n\r\nThe question you may now face is not whether to invest in ecommerce data analytics, but how to use the right combination of tools to help your brand move from foresight to insight to action.', 'ai-in-ecommerce-analytics-the-rise-of-predictive-analytics-and-personalization-1777400747', 'published', NULL, 'https://cdn.prod.website-files.com/5e455d4bcdc92a0482407106/69e6757050103b9c87a54cef_AI-ecommerce-3.webp', '2026-04-28 15:25:47', '2026-04-28 18:25:47', '2026-04-28 18:25:47'),
(4, 2, 10, 'Babar leads in-form Peshawar Zalmi into PSL 11 final', 'Captain Babar Azam struck a scintillating century before Peshawar Zalmi’s bowlers delivered a dominant performance to thrash Islamabad United by 70 runs and book a place in the Pakistan Super League (PSL) 11 final at National Bank Stadium on Tuesday.\r\n\r\nPut in to bat in the PSL 11 Qualifier, Peshawar Zalmi piled up 221/7 in their 20 overs, driven by Babar’s commanding 103 off 59 balls — his fourth century in Pakistan Super League history.\r\n\r\nZalmi made a brisk start as Babar and Mohammad Haris added 72 runs, with Haris smashing 35 off 16 deliveries. Babar then combined with Kusal Mendis for an 84-run stand to keep the momentum intact.\r\n\r\nMendis contributed 41 off 26 balls before falling to Faheem Ashraf, while a brief middle-order wobble saw Zalmi slip to 164/4.\r\n\r\nBabar anchored the innings throughout, reaching his century in the 18th over with a flurry of boundaries. Late runs from Aaron Hardie (20 off 10) lifted Zalmi past the 220 mark.\r\n\r\nFor Islamabad United, captain Shadab Khan was the pick of the bowlers with 3/42, while Richard Gleeson claimed two wickets.\r\n\r\nChasing 222 in this Pakistan Super League 2025 clash, Islamabad United were bowled out for 151 in 18.4 overs despite a promising start.\r\n\r\nOpeners Devon Conway (20) and Sameer Minhas put on 58 runs before wickets fell in quick succession. Minhas top-scored with 44 off 23 balls, but regular breakthroughs derailed the chase.\r\n\r\nAaron Hardie led the bowling attack with 3/24, while Sufiyan Muqeem and Mohammad Basit took two wickets each. The collapse saw United slump from 100/4 to 126/8, effectively ending their hopes.\r\n\r\nImad Wasim’s late 22 provided brief resistance, but Zalmi wrapped up the innings comfortably.\r\n\r\nIslamabad United will now face the winner of Eliminator 1 between Multan Sultans and Hyderabad Kingsmen for a place in the final.', 'babar-leads-in-form-peshawar-zalmi-into-psl-11-final-1777401854', 'published', NULL, 'https://static.arynews.tv/zip-archives/wp-content/uploads/2026/04/1-86.jpg?imageMogr2/format/jpg', '2026-04-28 15:44:46', '2026-04-28 18:44:14', '2026-04-28 18:44:46'),
(5, 4, 3, 'HOW WILL TRAVEL BE BETTER AFTER THE PANDEMIC?', 'What will travel look like in our post-pandemic world? The smartest thing I’ve heard so far comes from Elizabeth Becker, author of Overbooked and our own early report on how hard the pandemic will hit the travel industry. “The travel complex will have to grab a seat at the table where government policies are made,” she says. “Travel concerns and travel advocates need to be heard on everything from transportation and public health to the climate emergency, conservation, and foreign policy.”\r\n\r\nWhen we travel we’re understandably excited about the things we can experience. What’s harder to see is the web of stakeholders that makes travel possible. While key segments of the $2.6 trillion U.S. travel industry, such as the transportation sector, receive most government attention, community concerns often struggle to be heard. Becker’s call to reinstate an administration-level travel and tourism body could create a more sustainable path for \r\n\r\nRoad trips are increasing in popularity:\r\nAmerican tourism as we emerge from the pandemic. (Pictured above, an image of a classic road trip, which has grown in popularity as air travel has declined.)\r\n\r\nOther bright ideas will guide our return to travel, writer Steve Brock reports. Our journeys could become more inclusive, says Black Travel Alliance’s Martinique Lewis. “The world will see more diversity in travel post COVID-19 because for the first time we were all forced to acknowledge there is a problem that needs to be solved,” she says.\r\n\r\nWe will travel less often but with more “consciousness”:\r\nWe also will seek quality over quantity in our journeys, says Eulanda Osagiede, of Hey Dip Your Toes In: “Privilege comes in many forms, and the act of recognizing our travel-related ones have called us to think about traveling more intentionally and less often.”\r\n\r\nIn a recent panel discussion on travel (see me in action here!), G Adventures founder and authorBruce Poon Tip says not only will we travel again, we’ll do it better. “I still believe travel can be the biggest distributor of wealth distribution the world has ever seen,” he says. “This pause gives us the gift of time to consider how we can travel more consciously.”\r\n\r\nAs we have reported, even just planningyour next trip is good for your health. So don’t stop thinking about tomorrow. Dream of your next journey and add to the ways travel will improve in the future! \r\n\r\nBy George Stone \r\n(NATIONAL GEOGRAPHIC)', 'how-will-travel-be-better-after-the-pandemic--1777402519', 'published', NULL, 'https://myplanetfirst.com/wp-content/uploads/2020/10/Captura-de-pantalla-2021-02-24-a-las-11.18.03-1.png', '2026-04-28 15:55:26', '2026-04-28 18:55:19', '2026-04-28 18:55:26'),
(6, 4, 4, 'Garlic Butter Crispy Chicken on Creamy Beans', 'OH MY GOODNESS you guys, this is so good.\r\n\r\nCrispy golden chicken, brushed with garlic butter (!!), and served up on a plate of creamy tomatoey beans that are laced with caramelized shallot and fresh basil?! Come on! Come on.\r\n\r\nIt feels very *special occasion* but don’t be fooled. Look at my life. Look at my table. We are the farthest thing from fancy. And yet here we are! Eating restaurant-level food on a Tuesday and LOVING IT!\r\n\r\nGarlic Butter Crispy Chicken with Creamy Beans over a dinner table\r\nI got this idea from a video I saw from Desert Island Dishes – the crispy chicken / creamy beans concept is so genius. I just made a few changes using ingredients and methods that are pantry staples in our house. For example, I’m a big fan of air frying crispy chicken for weeknight dinners because = easy!\r\n\r\nPlease note that the garlic butter crispy chicken itself could be a meal. My daughters (and me) can usually be found standing over the cutting board munching down those strips of delightfully crispy chicken.\r\n\r\nAnd then when you plop it on top of the creamy, shallot-y beans and throw all that gorgeous basil on there?! Get out. It is restaurant-level gorgeous and way too good.\r\n\r\nI also love this dinner because Bjork and I get to have something that feels grown-up and exciting while our girls can opt for plain crispy chicken and ketchup with a small tasting dish of the creamy beans on the side.\r\n\r\nIs this real life? I’m not trying to be weird but I love this meal so much', 'garlic-butter-crispy-chicken-on-creamy-beans-1777402663', 'published', NULL, 'https://pinchofyum.com/tachyon/Crispy-Chicken-with-Creamy-Beans-7.jpg?resize=1600%2C2156&zoom=1', '2026-04-28 15:57:43', '2026-04-28 18:57:43', '2026-04-28 18:57:43');

-- --------------------------------------------------------

--
-- Table structure for table `post_likes`
--

CREATE TABLE `post_likes` (
  `post_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `profile_picture` varchar(255) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `role` enum('admin','author','reader') DEFAULT 'reader',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `profile_picture`, `bio`, `role`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'admin@gmail.com', '$2y$10$YWs8akQT82Ivr0h8DUiUE.ypkDa83O1Rkt9hLljd0bvLOfKRj7RPy', NULL, NULL, 'admin', '2026-04-28 17:57:20', '2026-04-28 17:57:20'),
(2, 'ahmed', 'ahmed@gmail.com', '$2y$10$HZm3tE1U6Ui9bnrhkUKCF.s.YLGETUWz9IZcH7chTWb8740AnBLN2', NULL, NULL, 'author', '2026-04-28 18:12:18', '2026-04-28 18:12:18'),
(3, 'ali', 'ali@gmail.com', '$2y$10$1D2zkN2hMvEahdyaxI6xYeqJeYjW1QarUVnMiz07JfEh8UDGKW6aq', NULL, NULL, 'reader', '2026-04-28 18:38:29', '2026-04-28 18:38:29'),
(4, 'hassan', 'hassan@gmail.com', '$2y$10$QjjgcsulClvBDt5Ed1.RreVkcbEEa8xUjhK3rpoj18g61Mfro19FG', NULL, NULL, 'author', '2026-04-28 18:52:03', '2026-04-28 18:52:03'),
(5, 'haider', 'haider@gmail.com', '$2y$10$R8I4PwT.fAyCUGcjp.CwAewvfRd8nvsP72OyKCcXgqO4/1rYRCtBG', NULL, NULL, 'reader', '2026-04-28 18:58:19', '2026-04-28 18:58:19');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `category_name` (`category_name`);

--
-- Indexes for table `comments`
--
ALTER TABLE `comments`
  ADD PRIMARY KEY (`comment_id`),
  ADD KEY `fk_comments_user` (`user_id`),
  ADD KEY `fk_comments_parent` (`parent_comment_id`),
  ADD KEY `idx_comments_post` (`post_id`),
  ADD KEY `idx_comments_status` (`status`);

--
-- Indexes for table `posts`
--
ALTER TABLE `posts`
  ADD PRIMARY KEY (`post_id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `idx_posts_user` (`user_id`),
  ADD KEY `idx_posts_category` (`category_id`),
  ADD KEY `idx_posts_status` (`status`),
  ADD KEY `idx_posts_published` (`published_at`);

--
-- Indexes for table `post_likes`
--
ALTER TABLE `post_likes`
  ADD PRIMARY KEY (`post_id`,`user_id`),
  ADD KEY `idx_post_likes_post` (`post_id`),
  ADD KEY `idx_post_likes_user` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `comments`
--
ALTER TABLE `comments`
  MODIFY `comment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `posts`
--
ALTER TABLE `posts`
  MODIFY `post_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `comments`
--
ALTER TABLE `comments`
  ADD CONSTRAINT `fk_comments_parent` FOREIGN KEY (`parent_comment_id`) REFERENCES `comments` (`comment_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_comments_post` FOREIGN KEY (`post_id`) REFERENCES `posts` (`post_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_comments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `posts`
--
ALTER TABLE `posts`
  ADD CONSTRAINT `fk_posts_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_posts_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `post_likes`
--
ALTER TABLE `post_likes`
  ADD CONSTRAINT `fk_post_likes_post` FOREIGN KEY (`post_id`) REFERENCES `posts` (`post_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_post_likes_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
