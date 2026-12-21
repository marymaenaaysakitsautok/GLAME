-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: Import into a database created for GLAME
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_progress`
--

CREATE TABLE `activity_progress` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `activity_type` varchar(60) NOT NULL,
  `activity_name` varchar(180) NOT NULL,
  `score` int(11) NOT NULL DEFAULT 0,
  `total_questions` int(11) NOT NULL DEFAULT 0,
  `percentage` decimal(6,2) NOT NULL DEFAULT 0.00,
  `completed_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activity_progress`
--

-- --------------------------------------------------------

--
-- Table structure for table `badges`
--

CREATE TABLE `badges` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `badge_name` varchar(120) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `requirement_type` varchar(80) DEFAULT NULL,
  `requirement_value` int(11) NOT NULL DEFAULT 1,
  `icon` varchar(80) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `badges`
--

-- --------------------------------------------------------

--
-- Table structure for table `game_week_settings`
--

CREATE TABLE `game_week_settings` (
  `week_number` tinyint(3) UNSIGNED NOT NULL,
  `is_open` tinyint(1) NOT NULL DEFAULT 0,
  `updated_by` int(10) UNSIGNED DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `game_week_settings`
--

-- --------------------------------------------------------

--
-- Table structure for table `glame_activity_attempts`
--

CREATE TABLE `glame_activity_attempts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `session_id` tinyint(3) UNSIGNED NOT NULL,
  `task_number` tinyint(3) UNSIGNED NOT NULL,
  `item_number` smallint(5) UNSIGNED NOT NULL DEFAULT 1,
  `attempt_number` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `answer_text` longtext DEFAULT NULL,
  `is_correct` tinyint(1) NOT NULL DEFAULT 0,
  `points_awarded` decimal(4,2) NOT NULL DEFAULT 0.00,
  `feedback` text DEFAULT NULL,
  `attempted_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `glame_activity_attempts`
--

-- --------------------------------------------------------

--
-- Table structure for table `glame_bonus_quiz_answer_key`
--

CREATE TABLE `glame_bonus_quiz_answer_key` (
  `id` int(10) UNSIGNED NOT NULL,
  `session_id` tinyint(3) UNSIGNED NOT NULL,
  `question_number` tinyint(3) UNSIGNED NOT NULL,
  `correct_option` char(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `glame_bonus_quiz_answer_key`
--

-- --------------------------------------------------------

--
-- Table structure for table `glame_coins`
--

CREATE TABLE `glame_coins` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `session_id` tinyint(3) UNSIGNED DEFAULT NULL,
  `amount` int(11) NOT NULL,
  `reason` varchar(180) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `glame_coins`
--

-- --------------------------------------------------------

--
-- Table structure for table `glame_game_attempts`
--

CREATE TABLE `glame_game_attempts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `session_id` tinyint(3) UNSIGNED NOT NULL,
  `attempt_type` enum('pre','replay','practice') NOT NULL DEFAULT 'practice',
  `score` decimal(7,2) NOT NULL DEFAULT 0.00,
  `max_score` decimal(7,2) NOT NULL DEFAULT 100.00,
  `percentage` decimal(6,2) NOT NULL DEFAULT 0.00,
  `played_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `glame_game_attempts`
--

-- --------------------------------------------------------

--
-- Table structure for table `glame_investigation_submissions`
--

CREATE TABLE `glame_investigation_submissions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `teacher_id` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `user_id` int(10) UNSIGNED NOT NULL,
  `investigation_key` varchar(40) NOT NULL,
  `activity_name` varchar(180) NOT NULL,
  `answers_json` longtext DEFAULT NULL,
  `score` int(11) NOT NULL DEFAULT 0,
  `total_questions` int(11) NOT NULL DEFAULT 0,
  `percentage` decimal(6,2) NOT NULL DEFAULT 0.00,
  `submitted_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `glame_investigation_submissions`
--

-- --------------------------------------------------------

--
-- Table structure for table `glame_journals`
--

CREATE TABLE `glame_journals` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `session_id` tinyint(3) UNSIGNED NOT NULL,
  `problem` longtext DEFAULT NULL,
  `hypothesis` longtext DEFAULT NULL,
  `materials` longtext DEFAULT NULL,
  `procedure_text` longtext DEFAULT NULL,
  `variables_json` longtext DEFAULT NULL,
  `data_table_json` longtext DEFAULT NULL,
  `graph_settings_json` longtext DEFAULT NULL,
  `analysis_answers_json` longtext DEFAULT NULL,
  `conclusion` longtext DEFAULT NULL,
  `self_check_json` longtext DEFAULT NULL,
  `rubric_score` decimal(6,2) DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `glame_journals`
--

-- --------------------------------------------------------

--
-- Table structure for table `glame_leaderboard`
--

CREATE TABLE `glame_leaderboard` (
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `student_name` varchar(100) DEFAULT NULL,
  `total_game_score` decimal(29,2) DEFAULT NULL,
  `total_coins` decimal(32,0) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `glame_learning_objectives`
--

CREATE TABLE `glame_learning_objectives` (
  `id` int(10) UNSIGNED NOT NULL,
  `session_id` tinyint(3) UNSIGNED NOT NULL,
  `objective_code` varchar(12) NOT NULL,
  `objective_text` text NOT NULL,
  `sort_order` tinyint(3) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `glame_learning_objectives`
--

-- --------------------------------------------------------

--
-- Table structure for table `glame_measurement_logs`
--

CREATE TABLE `glame_measurement_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `session_id` tinyint(3) UNSIGNED NOT NULL,
  `tool_name` varchar(120) NOT NULL,
  `object_name` varchar(180) DEFAULT NULL,
  `reading_value` decimal(14,4) NOT NULL,
  `unit` varchar(20) NOT NULL,
  `trial_number` smallint(5) UNSIGNED NOT NULL DEFAULT 1,
  `is_simulated` tinyint(1) NOT NULL DEFAULT 0,
  `tolerance_value` decimal(10,4) DEFAULT NULL,
  `is_accepted` tinyint(1) DEFAULT NULL,
  `measured_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `glame_measurement_logs`
--

-- --------------------------------------------------------

--
-- Table structure for table `glame_measurement_tolerances`
--

CREATE TABLE `glame_measurement_tolerances` (
  `id` int(10) UNSIGNED NOT NULL,
  `instrument_name` varchar(120) NOT NULL,
  `smallest_division` varchar(100) DEFAULT NULL,
  `tolerance_value` decimal(10,4) DEFAULT NULL,
  `tolerance_unit` varchar(20) DEFAULT NULL,
  `accepted_units` varchar(180) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `glame_measurement_tolerances`
--

-- --------------------------------------------------------

--
-- Table structure for table `glame_objective_evidence_map`
--

CREATE TABLE `glame_objective_evidence_map` (
  `id` int(10) UNSIGNED NOT NULL,
  `objective_code` varchar(12) NOT NULL,
  `taught_and_practiced` text NOT NULL,
  `assessment_evidence` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `glame_objective_evidence_map`
--

A Task 1', 'Bonus Q1, Q5; E Q1'),
(2, '1b', 'L Card 3; G Unit Match Blast; A Task 1', 'Bonus Q2; A Task 1 score'),
(3, '1c', 'L Card 1; M Step C', 'Bonus Q3; M sentence; E Q2–Q4 and conclusion'),
(4, '2a', 'L Card 3; A Task 2', 'Bonus Q5; A Task 2 score'),
(5, '2b', 'L Card 2; M Rounds 1–3', 'M readings within ±0.1 cm; E arm-span table'),
(6, '2c', 'L Card 4; A Tasks 1 and 4', 'Bonus Q1, Q4; A Tasks 1 and 4 scores'),
(7, '2d', 'L Cards 1–2; G Ruler Rush; A Task 3', 'Bonus Q2–Q3; M Round 2'),
(8, '3a', 'L Card 3; A Task 4', 'Bonus Q4; A Task 4 score'),
(9, '3b', 'L Card 4; M balance and Tare modes', 'M readings within ±0.1 g; E table'),
(10, '3c', 'L Card 4; A Task 2', 'Bonus Q2; A Task 2 score'),
(11, '3d', 'M unit dropdown; E table', 'Auto-check for missing units; E rubric'),
(12, '4a', 'L Card 2; A Task 4', 'A Task 4 score; Bonus Q2'),
(13, '4b', 'L Card 3; G Fill It Up!; M Part A', 'M Part A within ±1 mL; Bonus Q2'),
(14, '4c', 'L Card 4; M Part C', 'Bonus Q4; M Part C'),
(15, '4d', 'L Card 5; A Task 3; M Part B', 'Bonus Q3; E stone table and Q1–Q2'),
(16, '5a', 'L Cards 1–4; A Tasks 2–3', 'Bonus Q4; A scores'),
(17, '5b', 'L Cards 2 and 4; M both stations', 'M within ±0.3 s and ±1 °C; E table'),
(18, '5c', 'Added Lesson Card 5 and Activity Task 5 (see Teacher Notes)', 'Added Activity Task 5; Quick Check item'),
(19, '5d', 'M log; E table', 'Unit validation; E rubric'),
(20, '6a', 'L Card 1; G Bullseye Lab; A Tasks 1 and 4', 'Bonus Q1–Q2; E labels'),
(21, '6b', 'L Card 2; A Task 2; M Faulty-tool mode', 'Bonus Q3; A Task 2 score'),
(22, '6c', 'L Card 3; M', 'Bonus Q5; E Q3'),
(23, '6d', 'L Card 4; A Task 3; M five trials', 'E means and ranges; E Q1'),
(24, '7a', 'L Card 2; M Data Table Builder', 'Bonus Q3; table validation; E table'),
(25, '7b', 'L Cards 3–4; A Tasks 2–4', 'Bonus Q1–Q2, Q5; E line graph'),
(26, '7c', 'G Graph Gurus; A Task 4', 'E Q1–Q3; game questions'),
(27, '7d', 'S6 Card 4; M Calculate', 'Bonus Q4; E average growth'),
(28, '8a', 'L Card 1; A Task 1', 'Bonus Q3; Experiment Problem and Hypothesis'),
(29, '8b', 'L Cards 2–4; A Tasks 2–4; M Pendulum Lab', 'Bonus Q2; M table with units'),
(30, '8c', 'L Card 4; S7 tools', 'Bonus Q5; E table and graph'),
(31, '8d', 'L Card 5', 'E Claim–Evidence–Reasoning rubric'),
(32, '8e', 'G Play Again growth meter', 'Growth meter; E self-check'),
(1, '1a', 'L Cards 2–3; A Task 1', 'Bonus Q1, Q5; E Q1'),
(2, '1b', 'L Card 3; G Unit Match Blast; A Task 1', 'Bonus Q2; A Task 1 score'),
(3, '1c', 'L Card 1; M Step C', 'Bonus Q3; M sentence; E Q2–Q4 and conclusion'),
(4, '2a', 'L Card 3; A Task 2', 'Bonus Q5; A Task 2 score'),
(5, '2b', 'L Card 2; M Rounds 1–3', 'M readings within ±0.1 cm; E arm-span table'),
(6, '2c', 'L Card 4; A Tasks 1 and 4', 'Bonus Q1, Q4; A Tasks 1 and 4 scores'),
(7, '2d', 'L Cards 1–2; G Ruler Rush; A Task 3', 'Bonus Q2–Q3; M Round 2'),
(8, '3a', 'L Card 3; A Task 4', 'Bonus Q4; A Task 4 score'),
(9, '3b', 'L Card 4; M balance and Tare modes', 'M readings within ±0.1 g; E table'),
(10, '3c', 'L Card 4; A Task 2', 'Bonus Q2; A Task 2 score'),
(11, '3d', 'M unit dropdown; E table', 'Auto-check for missing units; E rubric'),
(12, '4a', 'L Card 2; A Task 4', 'A Task 4 score; Bonus Q2'),
(13, '4b', 'L Card 3; G Fill It Up!; M Part A', 'M Part A within ±1 mL; Bonus Q2'),
(14, '4c', 'L Card 4; M Part C', 'Bonus Q4; M Part C'),
(15, '4d', 'L Card 5; A Task 3; M Part B', 'Bonus Q3; E stone table and Q1–Q2'),
(16, '5a', 'L Cards 1–4; A Tasks 2–3', 'Bonus Q4; A scores'),
(17, '5b', 'L Cards 2 and 4; M both stations', 'M within ±0.3 s and ±1 °C; E table'),
(18, '5c', 'Added Lesson Card 5 and Activity Task 5 (see Teacher Notes)', 'Added Activity Task 5; Quick Check item'),
(19, '5d', 'M log; E table', 'Unit validation; E rubric'),
(20, '6a', 'L Card 1; G Bullseye Lab; A Tasks 1 and 4', 'Bonus Q1–Q2; E labels'),
(21, '6b', 'L Card 2; A Task 2; M Faulty-tool mode', 'Bonus Q3; A Task 2 score'),
(22, '6c', 'L Card 3; M', 'Bonus Q5; E Q3'),
(23, '6d', 'L Card 4; A Task 3; M five trials', 'E means and ranges; E Q1'),
(24, '7a', 'L Card 2; M Data Table Builder', 'Bonus Q3; table validation; E table'),
(25, '7b', 'L Cards 3–4; A Tasks 2–4', 'Bonus Q1–Q2, Q5; E line graph'),
(26, '7c', 'G Graph Gurus; A Task 4', 'E Q1–Q3; game questions'),
(27, '7d', 'S6 Card 4; M Calculate', 'Bonus Q4; E average growth'),
(28, '8a', 'L Card 1; A Task 1', 'Bonus Q3; Experiment Problem and Hypothesis'),
(29, '8b', 'L Cards 2–4; A Tasks 2–4; M Pendulum Lab', 'Bonus Q2; M table with units'),
(30, '8c', 'L Card 4; S7 tools', 'Bonus Q5; E table and graph'),
(31, '8d', 'L Card 5', 'E Claim–Evidence–Reasoning rubric'),
(32, '8e', 'G Play Again growth meter', 'Growth meter; E self-check'),
(1, '1a', 'L Cards 2–3; A Task 1', 'Bonus Q1, Q5; E Q1'),
(2, '1b', 'L Card 3; G Unit Match Blast; A Task 1', 'Bonus Q2; A Task 1 score'),
(3, '1c', 'L Card 1; M Step C', 'Bonus Q3; M sentence; E Q2–Q4 and conclusion'),
(4, '2a', 'L Card 3; A Task 2', 'Bonus Q5; A Task 2 score'),
(5, '2b', 'L Card 2; M Rounds 1–3', 'M readings within ±0.1 cm; E arm-span table'),
(6, '2c', 'L Card 4; A Tasks 1 and 4', 'Bonus Q1, Q4; A Tasks 1 and 4 scores'),
(7, '2d', 'L Cards 1–2; G Ruler Rush; A Task 3', 'Bonus Q2–Q3; M Round 2'),
(8, '3a', 'L Card 3; A Task 4', 'Bonus Q4; A Task 4 score'),
(9, '3b', 'L Card 4; M balance and Tare modes', 'M readings within ±0.1 g; E table'),
(10, '3c', 'L Card 4; A Task 2', 'Bonus Q2; A Task 2 score'),
(11, '3d', 'M unit dropdown; E table', 'Auto-check for missing units; E rubric'),
(12, '4a', 'L Card 2; A Task 4', 'A Task 4 score; Bonus Q2'),
(13, '4b', 'L Card 3; G Fill It Up!; M Part A', 'M Part A within ±1 mL; Bonus Q2'),
(14, '4c', 'L Card 4; M Part C', 'Bonus Q4; M Part C'),
(15, '4d', 'L Card 5; A Task 3; M Part B', 'Bonus Q3; E stone table and Q1–Q2'),
(16, '5a', 'L Cards 1–4; A Tasks 2–3', 'Bonus Q4; A scores'),
(17, '5b', 'L Cards 2 and 4; M both stations', 'M within ±0.3 s and ±1 °C; E table'),
(18, '5c', 'Added Lesson Card 5 and Activity Task 5 (see Teacher Notes)', 'Added Activity Task 5; Quick Check item'),
(19, '5d', 'M log; E table', 'Unit validation; E rubric'),
(20, '6a', 'L Card 1; G Bullseye Lab; A Tasks 1 and 4', 'Bonus Q1–Q2; E labels'),
(21, '6b', 'L Card 2; A Task 2; M Faulty-tool mode', 'Bonus Q3; A Task 2 score'),
(22, '6c', 'L Card 3; M', 'Bonus Q5; E Q3'),
(23, '6d', 'L Card 4; A Task 3; M five trials', 'E means and ranges; E Q1'),
(24, '7a', 'L Card 2; M Data Table Builder', 'Bonus Q3; table validation; E table'),
(25, '7b', 'L Cards 3–4; A Tasks 2–4', 'Bonus Q1–Q2, Q5; E line graph'),
(26, '7c', 'G Graph Gurus; A Task 4', 'E Q1–Q3; game questions'),
(27, '7d', 'S6 Card 4; M Calculate', 'Bonus Q4; E average growth'),
(28, '8a', 'L Card 1; A Task 1', 'Bonus Q3; Experiment Problem and Hypothesis'),
(29, '8b', 'L Cards 2–4; A Tasks 2–4; M Pendulum Lab', 'Bonus Q2; M table with units'),
(30, '8c', 'L Card 4; S7 tools', 'Bonus Q5; E table and graph'),
(31, '8d', 'L Card 5', 'E Claim–Evidence–Reasoning rubric'),
(32, '8e', 'G Play Again growth meter', 'Growth meter; E self-check'),
(1, '1a', 'L Cards 2–3; A Task 1', 'Bonus Q1, Q5; E Q1'),
(2, '1b', 'L Card 3; G Unit Match Blast; A Task 1', 'Bonus Q2; A Task 1 score'),
(3, '1c', 'L Card 1; M Step C', 'Bonus Q3; M sentence; E Q2–Q4 and conclusion'),
(4, '2a', 'L Card 3; A Task 2', 'Bonus Q5; A Task 2 score'),
(5, '2b', 'L Card 2; M Rounds 1–3', 'M readings within ±0.1 cm; E arm-span table'),
(6, '2c', 'L Card 4; A Tasks 1 and 4', 'Bonus Q1, Q4; A Tasks 1 and 4 scores'),
(7, '2d', 'L Cards 1–2; G Ruler Rush; A Task 3', 'Bonus Q2–Q3; M Round 2'),
(8, '3a', 'L Card 3; A Task 4', 'Bonus Q4; A Task 4 score'),
(9, '3b', 'L Card 4; M balance and Tare modes', 'M readings within ±0.1 g; E table'),
(10, '3c', 'L Card 4; A Task 2', 'Bonus Q2; A Task 2 score'),
(11, '3d', 'M unit dropdown; E table', 'Auto-check for missing units; E rubric'),
(12, '4a', 'L Card 2; A Task 4', 'A Task 4 score; Bonus Q2'),
(13, '4b', 'L Card 3; G Fill It Up!; M Part A', 'M Part A within ±1 mL; Bonus Q2'),
(14, '4c', 'L Card 4; M Part C', 'Bonus Q4; M Part C'),
(15, '4d', 'L Card 5; A Task 3; M Part B', 'Bonus Q3; E stone table and Q1–Q2'),
(16, '5a', 'L Cards 1–4; A Tasks 2–3', 'Bonus Q4; A scores'),
(17, '5b', 'L Cards 2 and 4; M both stations', 'M within ±0.3 s and ±1 °C; E table'),
(18, '5c', 'Added Lesson Card 5 and Activity Task 5 (see Teacher Notes)', 'Added Activity Task 5; Quick Check item'),
(19, '5d', 'M log; E table', 'Unit validation; E rubric'),
(20, '6a', 'L Card 1; G Bullseye Lab; A Tasks 1 and 4', 'Bonus Q1–Q2; E labels'),
(21, '6b', 'L Card 2; A Task 2; M Faulty-tool mode', 'Bonus Q3; A Task 2 score'),
(22, '6c', 'L Card 3; M', 'Bonus Q5; E Q3'),
(23, '6d', 'L Card 4; A Task 3; M five trials', 'E means and ranges; E Q1'),
(24, '7a', 'L Card 2; M Data Table Builder', 'Bonus Q3; table validation; E table'),
(25, '7b', 'L Cards 3–4; A Tasks 2–4', 'Bonus Q1–Q2, Q5; E line graph'),
(26, '7c', 'G Graph Gurus; A Task 4', 'E Q1–Q3; game questions'),
(27, '7d', 'S6 Card 4; M Calculate', 'Bonus Q4; E average growth'),
(28, '8a', 'L Card 1; A Task 1', 'Bonus Q3; Experiment Problem and Hypothesis'),
(29, '8b', 'L Cards 2–4; A Tasks 2–4; M Pendulum Lab', 'Bonus Q2; M table with units'),
(30, '8c', 'L Card 4; S7 tools', 'Bonus Q5; E table and graph'),
(31, '8d', 'L Card 5', 'E Claim–Evidence–Reasoning rubric'),
(32, '8e', 'G Play Again growth meter', 'Growth meter; E self-check'),
(1, '1a', 'L Cards 2–3; A Task 1', 'Bonus Q1, Q5; E Q1'),
(2, '1b', 'L Card 3; G Unit Match Blast; A Task 1', 'Bonus Q2; A Task 1 score'),
(3, '1c', 'L Card 1; M Step C', 'Bonus Q3; M sentence; E Q2–Q4 and conclusion'),
(4, '2a', 'L Card 3; A Task 2', 'Bonus Q5; A Task 2 score'),
(5, '2b', 'L Card 2; M Rounds 1–3', 'M readings within ±0.1 cm; E arm-span table'),
(6, '2c', 'L Card 4; A Tasks 1 and 4', 'Bonus Q1, Q4; A Tasks 1 and 4 scores'),
(7, '2d', 'L Cards 1–2; G Ruler Rush; A Task 3', 'Bonus Q2–Q3; M Round 2'),
(8, '3a', 'L Card 3; A Task 4', 'Bonus Q4; A Task 4 score'),
(9, '3b', 'L Card 4; M balance and Tare modes', 'M readings within ±0.1 g; E table'),
(10, '3c', 'L Card 4; A Task 2', 'Bonus Q2; A Task 2 score'),
(11, '3d', 'M unit dropdown; E table', 'Auto-check for missing units; E rubric'),
(12, '4a', 'L Card 2; A Task 4', 'A Task 4 score; Bonus Q2'),
(13, '4b', 'L Card 3; G Fill It Up!; M Part A', 'M Part A within ±1 mL; Bonus Q2'),
(14, '4c', 'L Card 4; M Part C', 'Bonus Q4; M Part C'),
(15, '4d', 'L Card 5; A Task 3; M Part B', 'Bonus Q3; E stone table and Q1–Q2'),
(16, '5a', 'L Cards 1–4; A Tasks 2–3', 'Bonus Q4; A scores'),
(17, '5b', 'L Cards 2 and 4; M both stations', 'M within ±0.3 s and ±1 °C; E table'),
(18, '5c', 'Added Lesson Card 5 and Activity Task 5 (see Teacher Notes)', 'Added Activity Task 5; Quick Check item'),
(19, '5d', 'M log; E table', 'Unit validation; E rubric'),
(20, '6a', 'L Card 1; G Bullseye Lab; A Tasks 1 and 4', 'Bonus Q1–Q2; E labels'),
(21, '6b', 'L Card 2; A Task 2; M Faulty-tool mode', 'Bonus Q3; A Task 2 score'),
(22, '6c', 'L Card 3; M', 'Bonus Q5; E Q3'),
(23, '6d', 'L Card 4; A Task 3; M five trials', 'E means and ranges; E Q1'),
(24, '7a', 'L Card 2; M Data Table Builder', 'Bonus Q3; table validation; E table'),
(25, '7b', 'L Cards 3–4; A Tasks 2–4', 'Bonus Q1–Q2, Q5; E line graph'),
(26, '7c', 'G Graph Gurus; A Task 4', 'E Q1–Q3; game questions'),
(27, '7d', 'S6 Card 4; M Calculate', 'Bonus Q4; E average growth'),
(28, '8a', 'L Card 1; A Task 1', 'Bonus Q3; Experiment Problem and Hypothesis'),
(29, '8b', 'L Cards 2–4; A Tasks 2–4; M Pendulum Lab', 'Bonus Q2; M table with units'),
(30, '8c', 'L Card 4; S7 tools', 'Bonus Q5; E table and graph'),
(31, '8d', 'L Card 5', 'E Claim–Evidence–Reasoning rubric'),
(32, '8e', 'G Play Again growth meter', 'Growth meter; E self-check'),
(1, '1a', 'L Cards 2–3; A Task 1', 'Bonus Q1, Q5; E Q1'),
(2, '1b', 'L Card 3; G Unit Match Blast; A Task 1', 'Bonus Q2; A Task 1 score'),
(3, '1c', 'L Card 1; M Step C', 'Bonus Q3; M sentence; E Q2–Q4 and conclusion'),
(4, '2a', 'L Card 3; A Task 2', 'Bonus Q5; A Task 2 score'),
(5, '2b', 'L Card 2; M Rounds 1–3', 'M readings within ±0.1 cm; E arm-span table'),
(6, '2c', 'L Card 4; A Tasks 1 and 4', 'Bonus Q1, Q4; A Tasks 1 and 4 scores'),
(7, '2d', 'L Cards 1–2; G Ruler Rush; A Task 3', 'Bonus Q2–Q3; M Round 2'),
(8, '3a', 'L Card 3; A Task 4', 'Bonus Q4; A Task 4 score'),
(9, '3b', 'L Card 4; M balance and Tare modes', 'M readings within ±0.1 g; E table'),
(10, '3c', 'L Card 4; A Task 2', 'Bonus Q2; A Task 2 score'),
(11, '3d', 'M unit dropdown; E table', 'Auto-check for missing units; E rubric'),
(12, '4a', 'L Card 2; A Task 4', 'A Task 4 score; Bonus Q2'),
(13, '4b', 'L Card 3; G Fill It Up!; M Part A', 'M Part A within ±1 mL; Bonus Q2'),
(14, '4c', 'L Card 4; M Part C', 'Bonus Q4; M Part C'),
(15, '4d', 'L Card 5; A Task 3; M Part B', 'Bonus Q3; E stone table and Q1–Q2'),
(16, '5a', 'L Cards 1–4; A Tasks 2–3', 'Bonus Q4; A scores'),
(17, '5b', 'L Cards 2 and 4; M both stations', 'M within ±0.3 s and ±1 °C; E table'),
(18, '5c', 'Added Lesson Card 5 and Activity Task 5 (see Teacher Notes)', 'Added Activity Task 5; Quick Check item'),
(19, '5d', 'M log; E table', 'Unit validation; E rubric'),
(20, '6a', 'L Card 1; G Bullseye Lab; A Tasks 1 and 4', 'Bonus Q1–Q2; E labels'),
(21, '6b', 'L Card 2; A Task 2; M Faulty-tool mode', 'Bonus Q3; A Task 2 score'),
(22, '6c', 'L Card 3; M', 'Bonus Q5; E Q3'),
(23, '6d', 'L Card 4; A Task 3; M five trials', 'E means and ranges; E Q1'),
(24, '7a', 'L Card 2; M Data Table Builder', 'Bonus Q3; table validation; E table'),
(25, '7b', 'L Cards 3–4; A Tasks 2–4', 'Bonus Q1–Q2, Q5; E line graph'),
(26, '7c', 'G Graph Gurus; A Task 4', 'E Q1–Q3; game questions'),
(27, '7d', 'S6 Card 4; M Calculate', 'Bonus Q4; E average growth'),
(28, '8a', 'L Card 1; A Task 1', 'Bonus Q3; Experiment Problem and Hypothesis'),
(29, '8b', 'L Cards 2–4; A Tasks 2–4; M Pendulum Lab', 'Bonus Q2; M table with units'),
(30, '8c', 'L Card 4; S7 tools', 'Bonus Q5; E table and graph'),
(31, '8d', 'L Card 5', 'E Claim–Evidence–Reasoning rubric'),
(32, '8e', 'G Play Again growth meter', 'Growth meter; E self-check'),
(1, '1a', 'L Cards 2–3; A Task 1', 'Bonus Q1, Q5; E Q1'),
(2, '1b', 'L Card 3; G Unit Match Blast; A Task 1', 'Bonus Q2; A Task 1 score'),
(3, '1c', 'L Card 1; M Step C', 'Bonus Q3; M sentence; E Q2–Q4 and conclusion'),
(4, '2a', 'L Card 3; A Task 2', 'Bonus Q5; A Task 2 score'),
(5, '2b', 'L Card 2; M Rounds 1–3', 'M readings within ±0.1 cm; E arm-span table'),
(6, '2c', 'L Card 4; A Tasks 1 and 4', 'Bonus Q1, Q4; A Tasks 1 and 4 scores'),
(7, '2d', 'L Cards 1–2; G Ruler Rush; A Task 3', 'Bonus Q2–Q3; M Round 2'),
(8, '3a', 'L Card 3; A Task 4', 'Bonus Q4; A Task 4 score'),
(9, '3b', 'L Card 4; M balance and Tare modes', 'M readings within ±0.1 g; E table'),
(10, '3c', 'L Card 4; A Task 2', 'Bonus Q2; A Task 2 score'),
(11, '3d', 'M unit dropdown; E table', 'Auto-check for missing units; E rubric'),
(12, '4a', 'L Card 2; A Task 4', 'A Task 4 score; Bonus Q2'),
(13, '4b', 'L Card 3; G Fill It Up!; M Part A', 'M Part A within ±1 mL; Bonus Q2'),
(14, '4c', 'L Card 4; M Part C', 'Bonus Q4; M Part C'),
(15, '4d', 'L Card 5; A Task 3; M Part B', 'Bonus Q3; E stone table and Q1–Q2'),
(16, '5a', 'L Cards 1–4; A Tasks 2–3', 'Bonus Q4; A scores'),
(17, '5b', 'L Cards 2 and 4; M both stations', 'M within ±0.3 s and ±1 °C; E table'),
(18, '5c', 'Added Lesson Card 5 and Activity Task 5 (see Teacher Notes)', 'Added Activity Task 5; Quick Check item'),
(19, '5d', 'M log; E table', 'Unit validation; E rubric'),
(20, '6a', 'L Card 1; G Bullseye Lab; A Tasks 1 and 4', 'Bonus Q1–Q2; E labels'),
(21, '6b', 'L Card 2; A Task 2; M Faulty-tool mode', 'Bonus Q3; A Task 2 score'),
(22, '6c', 'L Card 3; M', 'Bonus Q5; E Q3'),
(23, '6d', 'L Card 4; A Task 3; M five trials', 'E means and ranges; E Q1'),
(24, '7a', 'L Card 2; M Data Table Builder', 'Bonus Q3; table validation; E table'),
(25, '7b', 'L Cards 3–4; A Tasks 2–4', 'Bonus Q1–Q2, Q5; E line graph'),
(26, '7c', 'G Graph Gurus; A Task 4', 'E Q1–Q3; game questions'),
(27, '7d', 'S6 Card 4; M Calculate', 'Bonus Q4; E average growth'),
(28, '8a', 'L Card 1; A Task 1', 'Bonus Q3; Experiment Problem and Hypothesis'),
(29, '8b', 'L Cards 2–4; A Tasks 2–4; M Pendulum Lab', 'Bonus Q2; M table with units'),
(30, '8c', 'L Card 4; S7 tools', 'Bonus Q5; E table and graph'),
(31, '8d', 'L Card 5', 'E Claim–Evidence–Reasoning rubric'),
(32, '8e', 'G Play Again growth meter', 'Growth meter; E self-check'),
(1, '1a', 'L Cards 2–3; A Task 1', 'Bonus Q1, Q5; E Q1'),
(2, '1b', 'L Card 3; G Unit Match Blast; A Task 1', 'Bonus Q2; A Task 1 score'),
(3, '1c', 'L Card 1; M Step C', 'Bonus Q3; M sentence; E Q2–Q4 and conclusion'),
(4, '2a', 'L Card 3; A Task 2', 'Bonus Q5; A Task 2 score'),
(5, '2b', 'L Card 2; M Rounds 1–3', 'M readings within ±0.1 cm; E arm-span table'),
(6, '2c', 'L Card 4; A Tasks 1 and 4', 'Bonus Q1, Q4; A Tasks 1 and 4 scores'),
(7, '2d', 'L Cards 1–2; G Ruler Rush; A Task 3', 'Bonus Q2–Q3; M Round 2'),
(8, '3a', 'L Card 3; A Task 4', 'Bonus Q4; A Task 4 score'),
(9, '3b', 'L Card 4; M balance and Tare modes', 'M readings within ±0.1 g; E table'),
(10, '3c', 'L Card 4; A Task 2', 'Bonus Q2; A Task 2 score'),
(11, '3d', 'M unit dropdown; E table', 'Auto-check for missing units; E rubric'),
(12, '4a', 'L Card 2; A Task 4', 'A Task 4 score; Bonus Q2'),
(13, '4b', 'L Card 3; G Fill It Up!; M Part A', 'M Part A within ±1 mL; Bonus Q2'),
(14, '4c', 'L Card 4; M Part C', 'Bonus Q4; M Part C'),
(15, '4d', 'L Card 5; A Task 3; M Part B', 'Bonus Q3; E stone table and Q1–Q2'),
(16, '5a', 'L Cards 1–4; A Tasks 2–3', 'Bonus Q4; A scores'),
(17, '5b', 'L Cards 2 and 4; M both stations', 'M within ±0.3 s and ±1 °C; E table'),
(18, '5c', 'Added Lesson Card 5 and Activity Task 5 (see Teacher Notes)', 'Added Activity Task 5; Quick Check item'),
(19, '5d', 'M log; E table', 'Unit validation; E rubric'),
(20, '6a', 'L Card 1; G Bullseye Lab; A Tasks 1 and 4', 'Bonus Q1–Q2; E labels'),
(21, '6b', 'L Card 2; A Task 2; M Faulty-tool mode', 'Bonus Q3; A Task 2 score'),
(22, '6c', 'L Card 3; M', 'Bonus Q5; E Q3'),
(23, '6d', 'L Card 4; A Task 3; M five trials', 'E means and ranges; E Q1'),
(24, '7a', 'L Card 2; M Data Table Builder', 'Bonus Q3; table validation; E table'),
(25, '7b', 'L Cards 3–4; A Tasks 2–4', 'Bonus Q1–Q2, Q5; E line graph'),
(26, '7c', 'G Graph Gurus; A Task 4', 'E Q1–Q3; game questions'),
(27, '7d', 'S6 Card 4; M Calculate', 'Bonus Q4; E average growth'),
(28, '8a', 'L Card 1; A Task 1', 'Bonus Q3; Experiment Problem and Hypothesis'),
(29, '8b', 'L Cards 2–4; A Tasks 2–4; M Pendulum Lab', 'Bonus Q2; M table with units'),
(30, '8c', 'L Card 4; S7 tools', 'Bonus Q5; E table and graph'),
(31, '8d', 'L Card 5', 'E Claim–Evidence–Reasoning rubric'),
(32, '8e', 'G Play Again growth meter', 'Growth meter; E self-check'),
(1, '1a', 'L Cards 2–3; A Task 1', 'Bonus Q1, Q5; E Q1'),
(2, '1b', 'L Card 3; G Unit Match Blast; A Task 1', 'Bonus Q2; A Task 1 score'),
(3, '1c', 'L Card 1; M Step C', 'Bonus Q3; M sentence; E Q2–Q4 and conclusion'),
(4, '2a', 'L Card 3; A Task 2', 'Bonus Q5; A Task 2 score'),
(5, '2b', 'L Card 2; M Rounds 1–3', 'M readings within ±0.1 cm; E arm-span table'),
(6, '2c', 'L Card 4; A Tasks 1 and 4', 'Bonus Q1, Q4; A Tasks 1 and 4 scores'),
(7, '2d', 'L Cards 1–2; G Ruler Rush; A Task 3', 'Bonus Q2–Q3; M Round 2'),
(8, '3a', 'L Card 3; A Task 4', 'Bonus Q4; A Task 4 score'),
(9, '3b', 'L Card 4; M balance and Tare modes', 'M readings within ±0.1 g; E table'),
(10, '3c', 'L Card 4; A Task 2', 'Bonus Q2; A Task 2 score'),
(11, '3d', 'M unit dropdown; E table', 'Auto-check for missing units; E rubric'),
(12, '4a', 'L Card 2; A Task 4', 'A Task 4 score; Bonus Q2'),
(13, '4b', 'L Card 3; G Fill It Up!; M Part A', 'M Part A within ±1 mL; Bonus Q2'),
(14, '4c', 'L Card 4; M Part C', 'Bonus Q4; M Part C'),
(15, '4d', 'L Card 5; A Task 3; M Part B', 'Bonus Q3; E stone table and Q1–Q2'),
(16, '5a', 'L Cards 1–4; A Tasks 2–3', 'Bonus Q4; A scores'),
(17, '5b', 'L Cards 2 and 4; M both stations', 'M within ±0.3 s and ±1 °C; E table'),
(18, '5c', 'Added Lesson Card 5 and Activity Task 5 (see Teacher Notes)', 'Added Activity Task 5; Quick Check item'),
(19, '5d', 'M log; E table', 'Unit validation; E rubric'),
(20, '6a', 'L Card 1; G Bullseye Lab; A Tasks 1 and 4', 'Bonus Q1–Q2; E labels');
A Task 2; M Faulty-tool mode', 'Bonus Q3; A Task 2 score'),
(22, '6c', 'L Card 3; M', 'Bonus Q5; E Q3'),
(23, '6d', 'L Card 4; A Task 3; M five trials', 'E means and ranges; E Q1'),
(24, '7a', 'L Card 2; M Data Table Builder', 'Bonus Q3; table validation; E table'),
(25, '7b', 'L Cards 3–4; A Tasks 2–4', 'Bonus Q1–Q2, Q5; E line graph'),
(26, '7c', 'G Graph Gurus; A Task 4', 'E Q1–Q3; game questions'),
(27, '7d', 'S6 Card 4; M Calculate', 'Bonus Q4; E average growth'),
(28, '8a', 'L Card 1; A Task 1', 'Bonus Q3; Experiment Problem and Hypothesis'),
(29, '8b', 'L Cards 2–4; A Tasks 2–4; M Pendulum Lab', 'Bonus Q2; M table with units'),
(30, '8c', 'L Card 4; S7 tools', 'Bonus Q5; E table and graph'),
(31, '8d', 'L Card 5', 'E Claim–Evidence–Reasoning rubric'),
(32, '8e', 'G Play Again growth meter', 'Growth meter; E self-check'),
(1, '1a', 'L Cards 2–3; A Task 1', 'Bonus Q1, Q5; E Q1'),
(2, '1b', 'L Card 3; G Unit Match Blast; A Task 1', 'Bonus Q2; A Task 1 score'),
(3, '1c', 'L Card 1; M Step C', 'Bonus Q3; M sentence; E Q2–Q4 and conclusion'),
(4, '2a', 'L Card 3; A Task 2', 'Bonus Q5; A Task 2 score'),
(5, '2b', 'L Card 2; M Rounds 1–3', 'M readings within ±0.1 cm; E arm-span table'),
(6, '2c', 'L Card 4; A Tasks 1 and 4', 'Bonus Q1, Q4; A Tasks 1 and 4 scores'),
(7, '2d', 'L Cards 1–2; G Ruler Rush; A Task 3', 'Bonus Q2–Q3; M Round 2'),
(8, '3a', 'L Card 3; A Task 4', 'Bonus Q4; A Task 4 score'),
(9, '3b', 'L Card 4; M balance and Tare modes', 'M readings within ±0.1 g; E table'),
(10, '3c', 'L Card 4; A Task 2', 'Bonus Q2; A Task 2 score'),
(11, '3d', 'M unit dropdown; E table', 'Auto-check for missing units; E rubric'),
(12, '4a', 'L Card 2; A Task 4', 'A Task 4 score; Bonus Q2'),
(13, '4b', 'L Card 3; G Fill It Up!; M Part A', 'M Part A within ±1 mL; Bonus Q2'),
(14, '4c', 'L Card 4; M Part C', 'Bonus Q4; M Part C'),
(15, '4d', 'L Card 5; A Task 3; M Part B', 'Bonus Q3; E stone table and Q1–Q2'),
(16, '5a', 'L Cards 1–4; A Tasks 2–3', 'Bonus Q4; A scores'),
(17, '5b', 'L Cards 2 and 4; M both stations', 'M within ±0.3 s and ±1 °C; E table'),
(18, '5c', 'Added Lesson Card 5 and Activity Task 5 (see Teacher Notes)', 'Added Activity Task 5; Quick Check item'),
(19, '5d', 'M log; E table', 'Unit validation; E rubric'),
(20, '6a', 'L Card 1; G Bullseye Lab; A Tasks 1 and 4', 'Bonus Q1–Q2; E labels'),
(21, '6b', 'L Card 2; A Task 2; M Faulty-tool mode', 'Bonus Q3; A Task 2 score'),
(22, '6c', 'L Card 3; M', 'Bonus Q5; E Q3'),
(23, '6d', 'L Card 4; A Task 3; M five trials', 'E means and ranges; E Q1'),
(24, '7a', 'L Card 2; M Data Table Builder', 'Bonus Q3; table validation; E table'),
(25, '7b', 'L Cards 3–4; A Tasks 2–4', 'Bonus Q1–Q2, Q5; E line graph'),
(26, '7c', 'G Graph Gurus; A Task 4', 'E Q1–Q3; game questions'),
(27, '7d', 'S6 Card 4; M Calculate', 'Bonus Q4; E average growth'),
(28, '8a', 'L Card 1; A Task 1', 'Bonus Q3; Experiment Problem and Hypothesis'),
(29, '8b', 'L Cards 2–4; A Tasks 2–4; M Pendulum Lab', 'Bonus Q2; M table with units'),
(30, '8c', 'L Card 4; S7 tools', 'Bonus Q5; E table and graph'),
(31, '8d', 'L Card 5', 'E Claim–Evidence–Reasoning rubric'),
(32, '8e', 'G Play Again growth meter', 'Growth meter; E self-check'),
(1, '1a', 'L Cards 2–3; A Task 1', 'Bonus Q1, Q5; E Q1'),
(2, '1b', 'L Card 3; G Unit Match Blast; A Task 1', 'Bonus Q2; A Task 1 score'),
(3, '1c', 'L Card 1; M Step C', 'Bonus Q3; M sentence; E Q2–Q4 and conclusion'),
(4, '2a', 'L Card 3; A Task 2', 'Bonus Q5; A Task 2 score'),
(5, '2b', 'L Card 2; M Rounds 1–3', 'M readings within ±0.1 cm; E arm-span table'),
(6, '2c', 'L Card 4; A Tasks 1 and 4', 'Bonus Q1, Q4; A Tasks 1 and 4 scores'),
(7, '2d', 'L Cards 1–2; G Ruler Rush; A Task 3', 'Bonus Q2–Q3; M Round 2'),
(8, '3a', 'L Card 3; A Task 4', 'Bonus Q4; A Task 4 score'),
(9, '3b', 'L Card 4; M balance and Tare modes', 'M readings within ±0.1 g; E table'),
(10, '3c', 'L Card 4; A Task 2', 'Bonus Q2; A Task 2 score'),
(11, '3d', 'M unit dropdown; E table', 'Auto-check for missing units; E rubric'),
(12, '4a', 'L Card 2; A Task 4', 'A Task 4 score; Bonus Q2'),
(13, '4b', 'L Card 3; G Fill It Up!; M Part A', 'M Part A within ±1 mL; Bonus Q2'),
(14, '4c', 'L Card 4; M Part C', 'Bonus Q4; M Part C'),
(15, '4d', 'L Card 5; A Task 3; M Part B', 'Bonus Q3; E stone table and Q1–Q2'),
(16, '5a', 'L Cards 1–4; A Tasks 2–3', 'Bonus Q4; A scores'),
(17, '5b', 'L Cards 2 and 4; M both stations', 'M within ±0.3 s and ±1 °C; E table'),
(18, '5c', 'Added Lesson Card 5 and Activity Task 5 (see Teacher Notes)', 'Added Activity Task 5; Quick Check item'),
(19, '5d', 'M log; E table', 'Unit validation; E rubric'),
(20, '6a', 'L Card 1; G Bullseye Lab; A Tasks 1 and 4', 'Bonus Q1–Q2; E labels'),
(21, '6b', 'L Card 2; A Task 2; M Faulty-tool mode', 'Bonus Q3; A Task 2 score'),
(22, '6c', 'L Card 3; M', 'Bonus Q5; E Q3'),
(23, '6d', 'L Card 4; A Task 3; M five trials', 'E means and ranges; E Q1'),
(24, '7a', 'L Card 2; M Data Table Builder', 'Bonus Q3; table validation; E table'),
(25, '7b', 'L Cards 3–4; A Tasks 2–4', 'Bonus Q1–Q2, Q5; E line graph'),
(26, '7c', 'G Graph Gurus; A Task 4', 'E Q1–Q3; game questions'),
(27, '7d', 'S6 Card 4; M Calculate', 'Bonus Q4; E average growth'),
(28, '8a', 'L Card 1; A Task 1', 'Bonus Q3; Experiment Problem and Hypothesis'),
(29, '8b', 'L Cards 2–4; A Tasks 2–4; M Pendulum Lab', 'Bonus Q2; M table with units'),
(30, '8c', 'L Card 4; S7 tools', 'Bonus Q5; E table and graph'),
(31, '8d', 'L Card 5', 'E Claim–Evidence–Reasoning rubric'),
(32, '8e', 'G Play Again growth meter', 'Growth meter; E self-check'),
(1, '1a', 'L Cards 2–3; A Task 1', 'Bonus Q1, Q5; E Q1'),
(2, '1b', 'L Card 3; G Unit Match Blast; A Task 1', 'Bonus Q2; A Task 1 score'),
(3, '1c', 'L Card 1; M Step C', 'Bonus Q3; M sentence; E Q2–Q4 and conclusion'),
(4, '2a', 'L Card 3; A Task 2', 'Bonus Q5; A Task 2 score'),
(5, '2b', 'L Card 2; M Rounds 1–3', 'M readings within ±0.1 cm; E arm-span table'),
(6, '2c', 'L Card 4; A Tasks 1 and 4', 'Bonus Q1, Q4; A Tasks 1 and 4 scores'),
(7, '2d', 'L Cards 1–2; G Ruler Rush; A Task 3', 'Bonus Q2–Q3; M Round 2'),
(8, '3a', 'L Card 3; A Task 4', 'Bonus Q4; A Task 4 score'),
(9, '3b', 'L Card 4; M balance and Tare modes', 'M readings within ±0.1 g; E table'),
(10, '3c', 'L Card 4; A Task 2', 'Bonus Q2; A Task 2 score'),
(11, '3d', 'M unit dropdown; E table', 'Auto-check for missing units; E rubric'),
(12, '4a', 'L Card 2; A Task 4', 'A Task 4 score; Bonus Q2'),
(13, '4b', 'L Card 3; G Fill It Up!; M Part A', 'M Part A within ±1 mL; Bonus Q2'),
(14, '4c', 'L Card 4; M Part C', 'Bonus Q4; M Part C'),
(15, '4d', 'L Card 5; A Task 3; M Part B', 'Bonus Q3; E stone table and Q1–Q2'),
(16, '5a', 'L Cards 1–4; A Tasks 2–3', 'Bonus Q4; A scores'),
(17, '5b', 'L Cards 2 and 4; M both stations', 'M within ±0.3 s and ±1 °C; E table'),
(18, '5c', 'Added Lesson Card 5 and Activity Task 5 (see Teacher Notes)', 'Added Activity Task 5; Quick Check item'),
(19, '5d', 'M log; E table', 'Unit validation; E rubric'),
(20, '6a', 'L Card 1; G Bullseye Lab; A Tasks 1 and 4', 'Bonus Q1–Q2; E labels'),
(21, '6b', 'L Card 2; A Task 2; M Faulty-tool mode', 'Bonus Q3; A Task 2 score'),
(22, '6c', 'L Card 3; M', 'Bonus Q5; E Q3'),
(23, '6d', 'L Card 4; A Task 3; M five trials', 'E means and ranges; E Q1'),
(24, '7a', 'L Card 2; M Data Table Builder', 'Bonus Q3; table validation; E table'),
(25, '7b', 'L Cards 3–4; A Tasks 2–4', 'Bonus Q1–Q2, Q5; E line graph'),
(26, '7c', 'G Graph Gurus; A Task 4', 'E Q1–Q3; game questions'),
(27, '7d', 'S6 Card 4; M Calculate', 'Bonus Q4; E average growth'),
(28, '8a', 'L Card 1; A Task 1', 'Bonus Q3; Experiment Problem and Hypothesis'),
(29, '8b', 'L Cards 2–4; A Tasks 2–4; M Pendulum Lab', 'Bonus Q2; M table with units'),
(30, '8c', 'L Card 4; S7 tools', 'Bonus Q5; E table and graph'),
(31, '8d', 'L Card 5', 'E Claim–Evidence–Reasoning rubric'),
(32, '8e', 'G Play Again growth meter', 'Growth meter; E self-check'),
(1, '1a', 'L Cards 2–3; A Task 1', 'Bonus Q1, Q5; E Q1'),
(2, '1b', 'L Card 3; G Unit Match Blast; A Task 1', 'Bonus Q2; A Task 1 score'),
(3, '1c', 'L Card 1; M Step C', 'Bonus Q3; M sentence; E Q2–Q4 and conclusion'),
(4, '2a', 'L Card 3; A Task 2', 'Bonus Q5; A Task 2 score'),
(5, '2b', 'L Card 2; M Rounds 1–3', 'M readings within ±0.1 cm; E arm-span table'),
(6, '2c', 'L Card 4; A Tasks 1 and 4', 'Bonus Q1, Q4; A Tasks 1 and 4 scores'),
(7, '2d', 'L Cards 1–2; G Ruler Rush; A Task 3', 'Bonus Q2–Q3; M Round 2'),
(8, '3a', 'L Card 3; A Task 4', 'Bonus Q4; A Task 4 score'),
(9, '3b', 'L Card 4; M balance and Tare modes', 'M readings within ±0.1 g; E table'),
(10, '3c', 'L Card 4; A Task 2', 'Bonus Q2; A Task 2 score'),
(11, '3d', 'M unit dropdown; E table', 'Auto-check for missing units; E rubric'),
(12, '4a', 'L Card 2; A Task 4', 'A Task 4 score; Bonus Q2'),
(13, '4b', 'L Card 3; G Fill It Up!; M Part A', 'M Part A within ±1 mL; Bonus Q2'),
(14, '4c', 'L Card 4; M Part C', 'Bonus Q4; M Part C'),
(15, '4d', 'L Card 5; A Task 3; M Part B', 'Bonus Q3; E stone table and Q1–Q2'),
(16, '5a', 'L Cards 1–4; A Tasks 2–3', 'Bonus Q4; A scores'),
(17, '5b', 'L Cards 2 and 4; M both stations', 'M within ±0.3 s and ±1 °C; E table'),
(18, '5c', 'Added Lesson Card 5 and Activity Task 5 (see Teacher Notes)', 'Added Activity Task 5; Quick Check item'),
(19, '5d', 'M log; E table', 'Unit validation; E rubric'),
(20, '6a', 'L Card 1; G Bullseye Lab; A Tasks 1 and 4', 'Bonus Q1–Q2; E labels'),
(21, '6b', 'L Card 2; A Task 2; M Faulty-tool mode', 'Bonus Q3; A Task 2 score'),
(22, '6c', 'L Card 3; M', 'Bonus Q5; E Q3'),
(23, '6d', 'L Card 4; A Task 3; M five trials', 'E means and ranges; E Q1'),
(24, '7a', 'L Card 2; M Data Table Builder', 'Bonus Q3; table validation; E table'),
(25, '7b', 'L Cards 3–4; A Tasks 2–4', 'Bonus Q1–Q2, Q5; E line graph'),
(26, '7c', 'G Graph Gurus; A Task 4', 'E Q1–Q3; game questions'),
(27, '7d', 'S6 Card 4; M Calculate', 'Bonus Q4; E average growth'),
(28, '8a', 'L Card 1; A Task 1', 'Bonus Q3; Experiment Problem and Hypothesis'),
(29, '8b', 'L Cards 2–4; A Tasks 2–4; M Pendulum Lab', 'Bonus Q2; M table with units'),
(30, '8c', 'L Card 4; S7 tools', 'Bonus Q5; E table and graph'),
(31, '8d', 'L Card 5', 'E Claim–Evidence–Reasoning rubric'),
(32, '8e', 'G Play Again growth meter', 'Growth meter; E self-check'),
(1, '1a', 'L Cards 2–3; A Task 1', 'Bonus Q1, Q5; E Q1'),
(2, '1b', 'L Card 3; G Unit Match Blast; A Task 1', 'Bonus Q2; A Task 1 score'),
(3, '1c', 'L Card 1; M Step C', 'Bonus Q3; M sentence; E Q2–Q4 and conclusion'),
(4, '2a', 'L Card 3; A Task 2', 'Bonus Q5; A Task 2 score'),
(5, '2b', 'L Card 2; M Rounds 1–3', 'M readings within ±0.1 cm; E arm-span table'),
(6, '2c', 'L Card 4; A Tasks 1 and 4', 'Bonus Q1, Q4; A Tasks 1 and 4 scores'),
(7, '2d', 'L Cards 1–2; G Ruler Rush; A Task 3', 'Bonus Q2–Q3; M Round 2'),
(8, '3a', 'L Card 3; A Task 4', 'Bonus Q4; A Task 4 score'),
(9, '3b', 'L Card 4; M balance and Tare modes', 'M readings within ±0.1 g; E table'),
(10, '3c', 'L Card 4; A Task 2', 'Bonus Q2; A Task 2 score'),
(11, '3d', 'M unit dropdown; E table', 'Auto-check for missing units; E rubric'),
(12, '4a', 'L Card 2; A Task 4', 'A Task 4 score; Bonus Q2'),
(13, '4b', 'L Card 3; G Fill It Up!; M Part A', 'M Part A within ±1 mL; Bonus Q2'),
(14, '4c', 'L Card 4; M Part C', 'Bonus Q4; M Part C'),
(15, '4d', 'L Card 5; A Task 3; M Part B', 'Bonus Q3; E stone table and Q1–Q2'),
(16, '5a', 'L Cards 1–4; A Tasks 2–3', 'Bonus Q4; A scores'),
(17, '5b', 'L Cards 2 and 4; M both stations', 'M within ±0.3 s and ±1 °C; E table'),
(18, '5c', 'Added Lesson Card 5 and Activity Task 5 (see Teacher Notes)', 'Added Activity Task 5; Quick Check item'),
(19, '5d', 'M log; E table', 'Unit validation; E rubric'),
(20, '6a', 'L Card 1; G Bullseye Lab; A Tasks 1 and 4', 'Bonus Q1–Q2; E labels'),
(21, '6b', 'L Card 2; A Task 2; M Faulty-tool mode', 'Bonus Q3; A Task 2 score'),
(22, '6c', 'L Card 3; M', 'Bonus Q5; E Q3'),
(23, '6d', 'L Card 4; A Task 3; M five trials', 'E means and ranges; E Q1'),
(24, '7a', 'L Card 2; M Data Table Builder', 'Bonus Q3; table validation; E table'),
(25, '7b', 'L Cards 3–4; A Tasks 2–4', 'Bonus Q1–Q2, Q5; E line graph'),
(26, '7c', 'G Graph Gurus; A Task 4', 'E Q1–Q3; game questions'),
(27, '7d', 'S6 Card 4; M Calculate', 'Bonus Q4; E average growth'),
(28, '8a', 'L Card 1; A Task 1', 'Bonus Q3; Experiment Problem and Hypothesis'),
(29, '8b', 'L Cards 2–4; A Tasks 2–4; M Pendulum Lab', 'Bonus Q2; M table with units'),
(30, '8c', 'L Card 4; S7 tools', 'Bonus Q5; E table and graph'),
(31, '8d', 'L Card 5', 'E Claim–Evidence–Reasoning rubric'),
(32, '8e', 'G Play Again growth meter', 'Growth meter; E self-check'),
(1, '1a', 'L Cards 2–3; A Task 1', 'Bonus Q1, Q5; E Q1'),
(2, '1b', 'L Card 3; G Unit Match Blast; A Task 1', 'Bonus Q2; A Task 1 score'),
(3, '1c', 'L Card 1; M Step C', 'Bonus Q3; M sentence; E Q2–Q4 and conclusion'),
(4, '2a', 'L Card 3; A Task 2', 'Bonus Q5; A Task 2 score'),
(5, '2b', 'L Card 2; M Rounds 1–3', 'M readings within ±0.1 cm; E arm-span table'),
(6, '2c', 'L Card 4; A Tasks 1 and 4', 'Bonus Q1, Q4; A Tasks 1 and 4 scores'),
(7, '2d', 'L Cards 1–2; G Ruler Rush; A Task 3', 'Bonus Q2–Q3; M Round 2'),
(8, '3a', 'L Card 3; A Task 4', 'Bonus Q4; A Task 4 score'),
(9, '3b', 'L Card 4; M balance and Tare modes', 'M readings within ±0.1 g; E table'),
(10, '3c', 'L Card 4; A Task 2', 'Bonus Q2; A Task 2 score'),
(11, '3d', 'M unit dropdown; E table', 'Auto-check for missing units; E rubric'),
(12, '4a', 'L Card 2; A Task 4', 'A Task 4 score; Bonus Q2'),
(13, '4b', 'L Card 3; G Fill It Up!; M Part A', 'M Part A within ±1 mL; Bonus Q2'),
(14, '4c', 'L Card 4; M Part C', 'Bonus Q4; M Part C'),
(15, '4d', 'L Card 5; A Task 3; M Part B', 'Bonus Q3; E stone table and Q1–Q2'),
(16, '5a', 'L Cards 1–4; A Tasks 2–3', 'Bonus Q4; A scores'),
(17, '5b', 'L Cards 2 and 4; M both stations', 'M within ±0.3 s and ±1 °C; E table'),
(18, '5c', 'Added Lesson Card 5 and Activity Task 5 (see Teacher Notes)', 'Added Activity Task 5; Quick Check item'),
(19, '5d', 'M log; E table', 'Unit validation; E rubric'),
(20, '6a', 'L Card 1; G Bullseye Lab; A Tasks 1 and 4', 'Bonus Q1–Q2; E labels'),
(21, '6b', 'L Card 2; A Task 2; M Faulty-tool mode', 'Bonus Q3; A Task 2 score'),
(22, '6c', 'L Card 3; M', 'Bonus Q5; E Q3'),
(23, '6d', 'L Card 4; A Task 3; M five trials', 'E means and ranges; E Q1'),
(24, '7a', 'L Card 2; M Data Table Builder', 'Bonus Q3; table validation; E table'),
(25, '7b', 'L Cards 3–4; A Tasks 2–4', 'Bonus Q1–Q2, Q5; E line graph'),
(26, '7c', 'G Graph Gurus; A Task 4', 'E Q1–Q3; game questions'),
(27, '7d', 'S6 Card 4; M Calculate', 'Bonus Q4; E average growth'),
(28, '8a', 'L Card 1; A Task 1', 'Bonus Q3; Experiment Problem and Hypothesis'),
(29, '8b', 'L Cards 2–4; A Tasks 2–4; M Pendulum Lab', 'Bonus Q2; M table with units'),
(30, '8c', 'L Card 4; S7 tools', 'Bonus Q5; E table and graph'),
(31, '8d', 'L Card 5', 'E Claim–Evidence–Reasoning rubric'),
(32, '8e', 'G Play Again growth meter', 'Growth meter; E self-check'),
(1, '1a', 'L Cards 2–3; A Task 1', 'Bonus Q1, Q5; E Q1'),
(2, '1b', 'L Card 3; G Unit Match Blast; A Task 1', 'Bonus Q2; A Task 1 score'),
(3, '1c', 'L Card 1; M Step C', 'Bonus Q3; M sentence; E Q2–Q4 and conclusion'),
(4, '2a', 'L Card 3; A Task 2', 'Bonus Q5; A Task 2 score'),
(5, '2b', 'L Card 2; M Rounds 1–3', 'M readings within ±0.1 cm; E arm-span table'),
(6, '2c', 'L Card 4; A Tasks 1 and 4', 'Bonus Q1, Q4; A Tasks 1 and 4 scores'),
(7, '2d', 'L Cards 1–2; G Ruler Rush; A Task 3', 'Bonus Q2–Q3; M Round 2'),
(8, '3a', 'L Card 3; A Task 4', 'Bonus Q4; A Task 4 score'),
(9, '3b', 'L Card 4; M balance and Tare modes', 'M readings within ±0.1 g; E table'),
(10, '3c', 'L Card 4; A Task 2', 'Bonus Q2; A Task 2 score'),
(11, '3d', 'M unit dropdown; E table', 'Auto-check for missing units; E rubric'),
(12, '4a', 'L Card 2; A Task 4', 'A Task 4 score; Bonus Q2'),
(13, '4b', 'L Card 3; G Fill It Up!; M Part A', 'M Part A within ±1 mL; Bonus Q2'),
(14, '4c', 'L Card 4; M Part C', 'Bonus Q4; M Part C'),
(15, '4d', 'L Card 5; A Task 3; M Part B', 'Bonus Q3; E stone table and Q1–Q2'),
(16, '5a', 'L Cards 1–4; A Tasks 2–3', 'Bonus Q4; A scores'),
(17, '5b', 'L Cards 2 and 4; M both stations', 'M within ±0.3 s and ±1 °C; E table'),
(18, '5c', 'Added Lesson Card 5 and Activity Task 5 (see Teacher Notes)', 'Added Activity Task 5; Quick Check item'),
(19, '5d', 'M log; E table', 'Unit validation; E rubric'),
(20, '6a', 'L Card 1; G Bullseye Lab; A Tasks 1 and 4', 'Bonus Q1–Q2; E labels'),
(21, '6b', 'L Card 2; A Task 2; M Faulty-tool mode', 'Bonus Q3; A Task 2 score'),
(22, '6c', 'L Card 3; M', 'Bonus Q5; E Q3'),
(23, '6d', 'L Card 4; A Task 3; M five trials', 'E means and ranges; E Q1'),
(24, '7a', 'L Card 2; M Data Table Builder', 'Bonus Q3; table validation; E table'),
(25, '7b', 'L Cards 3–4; A Tasks 2–4', 'Bonus Q1–Q2, Q5; E line graph'),
(26, '7c', 'G Graph Gurus; A Task 4', 'E Q1–Q3; game questions'),
(27, '7d', 'S6 Card 4; M Calculate', 'Bonus Q4; E average growth'),
(28, '8a', 'L Card 1; A Task 1', 'Bonus Q3; Experiment Problem and Hypothesis'),
(29, '8b', 'L Cards 2–4; A Tasks 2–4; M Pendulum Lab', 'Bonus Q2; M table with units'),
(30, '8c', 'L Card 4; S7 tools', 'Bonus Q5; E table and graph'),
(31, '8d', 'L Card 5', 'E Claim–Evidence–Reasoning rubric'),
(32, '8e', 'G Play Again growth meter', 'Growth meter; E self-check'),
(1, '1a', 'L Cards 2–3; A Task 1', 'Bonus Q1, Q5; E Q1'),
(2, '1b', 'L Card 3; G Unit Match Blast; A Task 1', 'Bonus Q2; A Task 1 score'),
(3, '1c', 'L Card 1; M Step C', 'Bonus Q3; M sentence; E Q2–Q4 and conclusion'),
(4, '2a', 'L Card 3; A Task 2', 'Bonus Q5; A Task 2 score'),
(5, '2b', 'L Card 2; M Rounds 1–3', 'M readings within ±0.1 cm; E arm-span table'),
(6, '2c', 'L Card 4; A Tasks 1 and 4', 'Bonus Q1, Q4; A Tasks 1 and 4 scores'),
(7, '2d', 'L Cards 1–2; G Ruler Rush; A Task 3', 'Bonus Q2–Q3; M Round 2'),
(8, '3a', 'L Card 3; A Task 4', 'Bonus Q4; A Task 4 score'),
(9, '3b', 'L Card 4; M balance and Tare modes', 'M readings within ±0.1 g; E table'),
(10, '3c', 'L Card 4; A Task 2', 'Bonus Q2; A Task 2 score'),
(11, '3d', 'M unit dropdown; E table', 'Auto-check for missing units; E rubric'),
(12, '4a', 'L Card 2; A Task 4', 'A Task 4 score; Bonus Q2'),
(13, '4b', 'L Card 3; G Fill It Up!; M Part A', 'M Part A within ±1 mL; Bonus Q2'),
(14, '4c', 'L Card 4; M Part C', 'Bonus Q4; M Part C'),
(15, '4d', 'L Card 5; A Task 3; M Part B', 'Bonus Q3; E stone table and Q1–Q2'),
(16, '5a', 'L Cards 1–4; A Tasks 2–3', 'Bonus Q4; A scores'),
(17, '5b', 'L Cards 2 and 4; M both stations', 'M within ±0.3 s and ±1 °C; E table'),
(18, '5c', 'Added Lesson Card 5 and Activity Task 5 (see Teacher Notes)', 'Added Activity Task 5; Quick Check item'),
(19, '5d', 'M log; E table', 'Unit validation; E rubric'),
(20, '6a', 'L Card 1; G Bullseye Lab; A Tasks 1 and 4', 'Bonus Q1–Q2; E labels'),
(21, '6b', 'L Card 2; A Task 2; M Faulty-tool mode', 'Bonus Q3; A Task 2 score'),
(22, '6c', 'L Card 3; M', 'Bonus Q5; E Q3'),
(23, '6d', 'L Card 4; A Task 3; M five trials', 'E means and ranges; E Q1'),
(24, '7a', 'L Card 2; M Data Table Builder', 'Bonus Q3; table validation; E table'),
(25, '7b', 'L Cards 3–4; A Tasks 2–4', 'Bonus Q1–Q2, Q5; E line graph'),
(26, '7c', 'G Graph Gurus; A Task 4', 'E Q1–Q3; game questions'),
(27, '7d', 'S6 Card 4; M Calculate', 'Bonus Q4; E average growth'),
(28, '8a', 'L Card 1; A Task 1', 'Bonus Q3; Experiment Problem and Hypothesis'),
(29, '8b', 'L Cards 2–4; A Tasks 2–4; M Pendulum Lab', 'Bonus Q2; M table with units'),
(30, '8c', 'L Card 4; S7 tools', 'Bonus Q5; E table and graph'),
(31, '8d', 'L Card 5', 'E Claim–Evidence–Reasoning rubric'),
(32, '8e', 'G Play Again growth meter', 'Growth meter; E self-check'),
(1, '1a', 'L Cards 2–3; A Task 1', 'Bonus Q1, Q5; E Q1'),
(2, '1b', 'L Card 3; G Unit Match Blast; A Task 1', 'Bonus Q2; A Task 1 score'),
(3, '1c', 'L Card 1; M Step C', 'Bonus Q3; M sentence; E Q2–Q4 and conclusion'),
(4, '2a', 'L Card 3; A Task 2', 'Bonus Q5; A Task 2 score'),
(5, '2b', 'L Card 2; M Rounds 1–3', 'M readings within ±0.1 cm; E arm-span table'),
(6, '2c', 'L Card 4; A Tasks 1 and 4', 'Bonus Q1, Q4; A Tasks 1 and 4 scores'),
(7, '2d', 'L Cards 1–2; G Ruler Rush; A Task 3', 'Bonus Q2–Q3; M Round 2'),
(8, '3a', 'L Card 3; A Task 4', 'Bonus Q4; A Task 4 score');
M balance and Tare modes', 'M readings within ±0.1 g; E table'),
(10, '3c', 'L Card 4; A Task 2', 'Bonus Q2; A Task 2 score'),
(11, '3d', 'M unit dropdown; E table', 'Auto-check for missing units; E rubric'),
(12, '4a', 'L Card 2; A Task 4', 'A Task 4 score; Bonus Q2'),
(13, '4b', 'L Card 3; G Fill It Up!; M Part A', 'M Part A within ±1 mL; Bonus Q2'),
(14, '4c', 'L Card 4; M Part C', 'Bonus Q4; M Part C'),
(15, '4d', 'L Card 5; A Task 3; M Part B', 'Bonus Q3; E stone table and Q1–Q2'),
(16, '5a', 'L Cards 1–4; A Tasks 2–3', 'Bonus Q4; A scores'),
(17, '5b', 'L Cards 2 and 4; M both stations', 'M within ±0.3 s and ±1 °C; E table'),
(18, '5c', 'Added Lesson Card 5 and Activity Task 5 (see Teacher Notes)', 'Added Activity Task 5; Quick Check item'),
(19, '5d', 'M log; E table', 'Unit validation; E rubric'),
(20, '6a', 'L Card 1; G Bullseye Lab; A Tasks 1 and 4', 'Bonus Q1–Q2; E labels'),
(21, '6b', 'L Card 2; A Task 2; M Faulty-tool mode', 'Bonus Q3; A Task 2 score'),
(22, '6c', 'L Card 3; M', 'Bonus Q5; E Q3'),
(23, '6d', 'L Card 4; A Task 3; M five trials', 'E means and ranges; E Q1'),
(24, '7a', 'L Card 2; M Data Table Builder', 'Bonus Q3; table validation; E table'),
(25, '7b', 'L Cards 3–4; A Tasks 2–4', 'Bonus Q1–Q2, Q5; E line graph'),
(26, '7c', 'G Graph Gurus; A Task 4', 'E Q1–Q3; game questions'),
(27, '7d', 'S6 Card 4; M Calculate', 'Bonus Q4; E average growth'),
(28, '8a', 'L Card 1; A Task 1', 'Bonus Q3; Experiment Problem and Hypothesis'),
(29, '8b', 'L Cards 2–4; A Tasks 2–4; M Pendulum Lab', 'Bonus Q2; M table with units'),
(30, '8c', 'L Card 4; S7 tools', 'Bonus Q5; E table and graph'),
(31, '8d', 'L Card 5', 'E Claim–Evidence–Reasoning rubric'),
(32, '8e', 'G Play Again growth meter', 'Growth meter; E self-check'),
(1, '1a', 'L Cards 2–3; A Task 1', 'Bonus Q1, Q5; E Q1'),
(2, '1b', 'L Card 3; G Unit Match Blast; A Task 1', 'Bonus Q2; A Task 1 score'),
(3, '1c', 'L Card 1; M Step C', 'Bonus Q3; M sentence; E Q2–Q4 and conclusion'),
(4, '2a', 'L Card 3; A Task 2', 'Bonus Q5; A Task 2 score'),
(5, '2b', 'L Card 2; M Rounds 1–3', 'M readings within ±0.1 cm; E arm-span table'),
(6, '2c', 'L Card 4; A Tasks 1 and 4', 'Bonus Q1, Q4; A Tasks 1 and 4 scores'),
(7, '2d', 'L Cards 1–2; G Ruler Rush; A Task 3', 'Bonus Q2–Q3; M Round 2'),
(8, '3a', 'L Card 3; A Task 4', 'Bonus Q4; A Task 4 score'),
(9, '3b', 'L Card 4; M balance and Tare modes', 'M readings within ±0.1 g; E table'),
(10, '3c', 'L Card 4; A Task 2', 'Bonus Q2; A Task 2 score'),
(11, '3d', 'M unit dropdown; E table', 'Auto-check for missing units; E rubric'),
(12, '4a', 'L Card 2; A Task 4', 'A Task 4 score; Bonus Q2'),
(13, '4b', 'L Card 3; G Fill It Up!; M Part A', 'M Part A within ±1 mL; Bonus Q2'),
(14, '4c', 'L Card 4; M Part C', 'Bonus Q4; M Part C'),
(15, '4d', 'L Card 5; A Task 3; M Part B', 'Bonus Q3; E stone table and Q1–Q2'),
(16, '5a', 'L Cards 1–4; A Tasks 2–3', 'Bonus Q4; A scores'),
(17, '5b', 'L Cards 2 and 4; M both stations', 'M within ±0.3 s and ±1 °C; E table'),
(18, '5c', 'Added Lesson Card 5 and Activity Task 5 (see Teacher Notes)', 'Added Activity Task 5; Quick Check item'),
(19, '5d', 'M log; E table', 'Unit validation; E rubric'),
(20, '6a', 'L Card 1; G Bullseye Lab; A Tasks 1 and 4', 'Bonus Q1–Q2; E labels'),
(21, '6b', 'L Card 2; A Task 2; M Faulty-tool mode', 'Bonus Q3; A Task 2 score'),
(22, '6c', 'L Card 3; M', 'Bonus Q5; E Q3'),
(23, '6d', 'L Card 4; A Task 3; M five trials', 'E means and ranges; E Q1'),
(24, '7a', 'L Card 2; M Data Table Builder', 'Bonus Q3; table validation; E table'),
(25, '7b', 'L Cards 3–4; A Tasks 2–4', 'Bonus Q1–Q2, Q5; E line graph'),
(26, '7c', 'G Graph Gurus; A Task 4', 'E Q1–Q3; game questions'),
(27, '7d', 'S6 Card 4; M Calculate', 'Bonus Q4; E average growth'),
(28, '8a', 'L Card 1; A Task 1', 'Bonus Q3; Experiment Problem and Hypothesis'),
(29, '8b', 'L Cards 2–4; A Tasks 2–4; M Pendulum Lab', 'Bonus Q2; M table with units'),
(30, '8c', 'L Card 4; S7 tools', 'Bonus Q5; E table and graph'),
(31, '8d', 'L Card 5', 'E Claim–Evidence–Reasoning rubric'),
(32, '8e', 'G Play Again growth meter', 'Growth meter; E self-check');

-- --------------------------------------------------------

--
-- Table structure for table `glame_quickcheck_attempts`
--

CREATE TABLE `glame_quickcheck_attempts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `session_id` tinyint(3) UNSIGNED NOT NULL,
  `answers_json` longtext DEFAULT NULL,
  `score` decimal(6,2) NOT NULL DEFAULT 0.00,
  `max_score` decimal(6,2) NOT NULL DEFAULT 2.00,
  `attempted_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `glame_quickcheck_attempts`
--

-- --------------------------------------------------------

--
-- Table structure for table `glame_rubric_criteria`
--

CREATE TABLE `glame_rubric_criteria` (
  `id` int(10) UNSIGNED NOT NULL,
  `rubric_type` enum('session_experiment','final_report') NOT NULL,
  `criterion` varchar(180) NOT NULL,
  `description` text NOT NULL,
  `max_points` decimal(5,2) NOT NULL,
  `sort_order` tinyint(3) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `glame_rubric_criteria`
--

-- --------------------------------------------------------

--
-- Table structure for table `glame_scoring_rules`
--

CREATE TABLE `glame_scoring_rules` (
  `id` int(10) UNSIGNED NOT NULL,
  `rule_code` varchar(60) NOT NULL,
  `description` text NOT NULL,
  `points_value` decimal(6,2) DEFAULT NULL,
  `extra_json` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `glame_scoring_rules`
--

if pre_score=0 show points only\"}'),
(1, 'activity_first_try', 'Correct on first try earns full point.', 1.00, NULL),
(2, 'activity_second_try', 'Correct on second try earns half point.', 0.50, NULL),
(3, 'activity_after_retries', 'No points after allowed retries are used.', 0.00, NULL),
(4, 'measure_correct_with_unit', 'Accepted reading with correct unit.', 1.00, NULL),
(5, 'measure_correct_without_unit', 'Correct value without unit is incomplete.', 0.50, NULL),
(6, 'experiment_sessions_1_7', 'Four rubric criteria, one point each.', 4.00, NULL),
(7, 'final_investigation_report', 'Final report rubric total.', 25.00, NULL),
(8, 'mastered_threshold', 'Mastered feedback threshold: 80 percent or higher.', 80.00, NULL),
(9, 'developing_threshold', 'Developing feedback threshold: 60 to 79 percent.', 60.00, NULL),
(10, 'game_growth', 'Post-game score minus pre-game score.', NULL, '{\"formula\":\"post_score - pre_score\",\"percent_change\":\"(post_score - pre_score) / pre_score * 100; if pre_score=0 show points only\"}'),
(1, 'activity_first_try', 'Correct on first try earns full point.', 1.00, NULL),
(2, 'activity_second_try', 'Correct on second try earns half point.', 0.50, NULL),
(3, 'activity_after_retries', 'No points after allowed retries are used.', 0.00, NULL),
(4, 'measure_correct_with_unit', 'Accepted reading with correct unit.', 1.00, NULL),
(5, 'measure_correct_without_unit', 'Correct value without unit is incomplete.', 0.50, NULL),
(6, 'experiment_sessions_1_7', 'Four rubric criteria, one point each.', 4.00, NULL),
(7, 'final_investigation_report', 'Final report rubric total.', 25.00, NULL),
(8, 'mastered_threshold', 'Mastered feedback threshold: 80 percent or higher.', 80.00, NULL),
(9, 'developing_threshold', 'Developing feedback threshold: 60 to 79 percent.', 60.00, NULL),
(10, 'game_growth', 'Post-game score minus pre-game score.', NULL, '{\"formula\":\"post_score - pre_score\",\"percent_change\":\"(post_score - pre_score) / pre_score * 100; if pre_score=0 show points only\"}'),
(1, 'activity_first_try', 'Correct on first try earns full point.', 1.00, NULL),
(2, 'activity_second_try', 'Correct on second try earns half point.', 0.50, NULL),
(3, 'activity_after_retries', 'No points after allowed retries are used.', 0.00, NULL),
(4, 'measure_correct_with_unit', 'Accepted reading with correct unit.', 1.00, NULL),
(5, 'measure_correct_without_unit', 'Correct value without unit is incomplete.', 0.50, NULL),
(6, 'experiment_sessions_1_7', 'Four rubric criteria, one point each.', 4.00, NULL),
(7, 'final_investigation_report', 'Final report rubric total.', 25.00, NULL),
(8, 'mastered_threshold', 'Mastered feedback threshold: 80 percent or higher.', 80.00, NULL),
(9, 'developing_threshold', 'Developing feedback threshold: 60 to 79 percent.', 60.00, NULL),
(10, 'game_growth', 'Post-game score minus pre-game score.', NULL, '{\"formula\":\"post_score - pre_score\",\"percent_change\":\"(post_score - pre_score) / pre_score * 100; if pre_score=0 show points only\"}'),
(1, 'activity_first_try', 'Correct on first try earns full point.', 1.00, NULL),
(2, 'activity_second_try', 'Correct on second try earns half point.', 0.50, NULL),
(3, 'activity_after_retries', 'No points after allowed retries are used.', 0.00, NULL),
(4, 'measure_correct_with_unit', 'Accepted reading with correct unit.', 1.00, NULL),
(5, 'measure_correct_without_unit', 'Correct value without unit is incomplete.', 0.50, NULL),
(6, 'experiment_sessions_1_7', 'Four rubric criteria, one point each.', 4.00, NULL),
(7, 'final_investigation_report', 'Final report rubric total.', 25.00, NULL),
(8, 'mastered_threshold', 'Mastered feedback threshold: 80 percent or higher.', 80.00, NULL),
(9, 'developing_threshold', 'Developing feedback threshold: 60 to 79 percent.', 60.00, NULL),
(10, 'game_growth', 'Post-game score minus pre-game score.', NULL, '{\"formula\":\"post_score - pre_score\",\"percent_change\":\"(post_score - pre_score) / pre_score * 100; if pre_score=0 show points only\"}'),
(1, 'activity_first_try', 'Correct on first try earns full point.', 1.00, NULL),
(2, 'activity_second_try', 'Correct on second try earns half point.', 0.50, NULL),
(3, 'activity_after_retries', 'No points after allowed retries are used.', 0.00, NULL),
(4, 'measure_correct_with_unit', 'Accepted reading with correct unit.', 1.00, NULL),
(5, 'measure_correct_without_unit', 'Correct value without unit is incomplete.', 0.50, NULL),
(6, 'experiment_sessions_1_7', 'Four rubric criteria, one point each.', 4.00, NULL),
(7, 'final_investigation_report', 'Final report rubric total.', 25.00, NULL),
(8, 'mastered_threshold', 'Mastered feedback threshold: 80 percent or higher.', 80.00, NULL),
(9, 'developing_threshold', 'Developing feedback threshold: 60 to 79 percent.', 60.00, NULL),
(10, 'game_growth', 'Post-game score minus pre-game score.', NULL, '{\"formula\":\"post_score - pre_score\",\"percent_change\":\"(post_score - pre_score) / pre_score * 100; if pre_score=0 show points only\"}'),
(1, 'activity_first_try', 'Correct on first try earns full point.', 1.00, NULL),
(2, 'activity_second_try', 'Correct on second try earns half point.', 0.50, NULL),
(3, 'activity_after_retries', 'No points after allowed retries are used.', 0.00, NULL),
(4, 'measure_correct_with_unit', 'Accepted reading with correct unit.', 1.00, NULL),
(5, 'measure_correct_without_unit', 'Correct value without unit is incomplete.', 0.50, NULL),
(6, 'experiment_sessions_1_7', 'Four rubric criteria, one point each.', 4.00, NULL),
(7, 'final_investigation_report', 'Final report rubric total.', 25.00, NULL),
(8, 'mastered_threshold', 'Mastered feedback threshold: 80 percent or higher.', 80.00, NULL),
(9, 'developing_threshold', 'Developing feedback threshold: 60 to 79 percent.', 60.00, NULL),
(10, 'game_growth', 'Post-game score minus pre-game score.', NULL, '{\"formula\":\"post_score - pre_score\",\"percent_change\":\"(post_score - pre_score) / pre_score * 100; if pre_score=0 show points only\"}'),
(1, 'activity_first_try', 'Correct on first try earns full point.', 1.00, NULL),
(2, 'activity_second_try', 'Correct on second try earns half point.', 0.50, NULL),
(3, 'activity_after_retries', 'No points after allowed retries are used.', 0.00, NULL),
(4, 'measure_correct_with_unit', 'Accepted reading with correct unit.', 1.00, NULL),
(5, 'measure_correct_without_unit', 'Correct value without unit is incomplete.', 0.50, NULL),
(6, 'experiment_sessions_1_7', 'Four rubric criteria, one point each.', 4.00, NULL),
(7, 'final_investigation_report', 'Final report rubric total.', 25.00, NULL),
(8, 'mastered_threshold', 'Mastered feedback threshold: 80 percent or higher.', 80.00, NULL),
(9, 'developing_threshold', 'Developing feedback threshold: 60 to 79 percent.', 60.00, NULL),
(10, 'game_growth', 'Post-game score minus pre-game score.', NULL, '{\"formula\":\"post_score - pre_score\",\"percent_change\":\"(post_score - pre_score) / pre_score * 100; if pre_score=0 show points only\"}'),
(1, 'activity_first_try', 'Correct on first try earns full point.', 1.00, NULL),
(2, 'activity_second_try', 'Correct on second try earns half point.', 0.50, NULL),
(3, 'activity_after_retries', 'No points after allowed retries are used.', 0.00, NULL),
(4, 'measure_correct_with_unit', 'Accepted reading with correct unit.', 1.00, NULL),
(5, 'measure_correct_without_unit', 'Correct value without unit is incomplete.', 0.50, NULL),
(6, 'experiment_sessions_1_7', 'Four rubric criteria, one point each.', 4.00, NULL),
(7, 'final_investigation_report', 'Final report rubric total.', 25.00, NULL),
(8, 'mastered_threshold', 'Mastered feedback threshold: 80 percent or higher.', 80.00, NULL),
(9, 'developing_threshold', 'Developing feedback threshold: 60 to 79 percent.', 60.00, NULL),
(10, 'game_growth', 'Post-game score minus pre-game score.', NULL, '{\"formula\":\"post_score - pre_score\",\"percent_change\":\"(post_score - pre_score) / pre_score * 100; if pre_score=0 show points only\"}'),
(1, 'activity_first_try', 'Correct on first try earns full point.', 1.00, NULL),
(2, 'activity_second_try', 'Correct on second try earns half point.', 0.50, NULL),
(3, 'activity_after_retries', 'No points after allowed retries are used.', 0.00, NULL),
(4, 'measure_correct_with_unit', 'Accepted reading with correct unit.', 1.00, NULL),
(5, 'measure_correct_without_unit', 'Correct value without unit is incomplete.', 0.50, NULL),
(6, 'experiment_sessions_1_7', 'Four rubric criteria, one point each.', 4.00, NULL),
(7, 'final_investigation_report', 'Final report rubric total.', 25.00, NULL),
(8, 'mastered_threshold', 'Mastered feedback threshold: 80 percent or higher.', 80.00, NULL),
(9, 'developing_threshold', 'Developing feedback threshold: 60 to 79 percent.', 60.00, NULL),
(10, 'game_growth', 'Post-game score minus pre-game score.', NULL, '{\"formula\":\"post_score - pre_score\",\"percent_change\":\"(post_score - pre_score) / pre_score * 100; if pre_score=0 show points only\"}'),
(1, 'activity_first_try', 'Correct on first try earns full point.', 1.00, NULL),
(2, 'activity_second_try', 'Correct on second try earns half point.', 0.50, NULL),
(3, 'activity_after_retries', 'No points after allowed retries are used.', 0.00, NULL),
(4, 'measure_correct_with_unit', 'Accepted reading with correct unit.', 1.00, NULL),
(5, 'measure_correct_without_unit', 'Correct value without unit is incomplete.', 0.50, NULL),
(6, 'experiment_sessions_1_7', 'Four rubric criteria, one point each.', 4.00, NULL),
(7, 'final_investigation_report', 'Final report rubric total.', 25.00, NULL),
(8, 'mastered_threshold', 'Mastered feedback threshold: 80 percent or higher.', 80.00, NULL),
(9, 'developing_threshold', 'Developing feedback threshold: 60 to 79 percent.', 60.00, NULL),
(10, 'game_growth', 'Post-game score minus pre-game score.', NULL, '{\"formula\":\"post_score - pre_score\",\"percent_change\":\"(post_score - pre_score) / pre_score * 100; if pre_score=0 show points only\"}'),
(1, 'activity_first_try', 'Correct on first try earns full point.', 1.00, NULL),
(2, 'activity_second_try', 'Correct on second try earns half point.', 0.50, NULL),
(3, 'activity_after_retries', 'No points after allowed retries are used.', 0.00, NULL),
(4, 'measure_correct_with_unit', 'Accepted reading with correct unit.', 1.00, NULL),
(5, 'measure_correct_without_unit', 'Correct value without unit is incomplete.', 0.50, NULL),
(6, 'experiment_sessions_1_7', 'Four rubric criteria, one point each.', 4.00, NULL),
(7, 'final_investigation_report', 'Final report rubric total.', 25.00, NULL),
(8, 'mastered_threshold', 'Mastered feedback threshold: 80 percent or higher.', 80.00, NULL),
(9, 'developing_threshold', 'Developing feedback threshold: 60 to 79 percent.', 60.00, NULL),
(10, 'game_growth', 'Post-game score minus pre-game score.', NULL, '{\"formula\":\"post_score - pre_score\",\"percent_change\":\"(post_score - pre_score) / pre_score * 100; if pre_score=0 show points only\"}'),
(1, 'activity_first_try', 'Correct on first try earns full point.', 1.00, NULL),
(2, 'activity_second_try', 'Correct on second try earns half point.', 0.50, NULL),
(3, 'activity_after_retries', 'No points after allowed retries are used.', 0.00, NULL),
(4, 'measure_correct_with_unit', 'Accepted reading with correct unit.', 1.00, NULL),
(5, 'measure_correct_without_unit', 'Correct value without unit is incomplete.', 0.50, NULL),
(6, 'experiment_sessions_1_7', 'Four rubric criteria, one point each.', 4.00, NULL),
(7, 'final_investigation_report', 'Final report rubric total.', 25.00, NULL),
(8, 'mastered_threshold', 'Mastered feedback threshold: 80 percent or higher.', 80.00, NULL),
(9, 'developing_threshold', 'Developing feedback threshold: 60 to 79 percent.', 60.00, NULL),
(10, 'game_growth', 'Post-game score minus pre-game score.', NULL, '{\"formula\":\"post_score - pre_score\",\"percent_change\":\"(post_score - pre_score) / pre_score * 100; if pre_score=0 show points only\"}'),
(1, 'activity_first_try', 'Correct on first try earns full point.', 1.00, NULL),
(2, 'activity_second_try', 'Correct on second try earns half point.', 0.50, NULL),
(3, 'activity_after_retries', 'No points after allowed retries are used.', 0.00, NULL),
(4, 'measure_correct_with_unit', 'Accepted reading with correct unit.', 1.00, NULL),
(5, 'measure_correct_without_unit', 'Correct value without unit is incomplete.', 0.50, NULL),
(6, 'experiment_sessions_1_7', 'Four rubric criteria, one point each.', 4.00, NULL),
(7, 'final_investigation_report', 'Final report rubric total.', 25.00, NULL),
(8, 'mastered_threshold', 'Mastered feedback threshold: 80 percent or higher.', 80.00, NULL),
(9, 'developing_threshold', 'Developing feedback threshold: 60 to 79 percent.', 60.00, NULL),
(10, 'game_growth', 'Post-game score minus pre-game score.', NULL, '{\"formula\":\"post_score - pre_score\",\"percent_change\":\"(post_score - pre_score) / pre_score * 100; if pre_score=0 show points only\"}'),
(1, 'activity_first_try', 'Correct on first try earns full point.', 1.00, NULL),
(2, 'activity_second_try', 'Correct on second try earns half point.', 0.50, NULL),
(3, 'activity_after_retries', 'No points after allowed retries are used.', 0.00, NULL),
(4, 'measure_correct_with_unit', 'Accepted reading with correct unit.', 1.00, NULL),
(5, 'measure_correct_without_unit', 'Correct value without unit is incomplete.', 0.50, NULL),
(6, 'experiment_sessions_1_7', 'Four rubric criteria, one point each.', 4.00, NULL),
(7, 'final_investigation_report', 'Final report rubric total.', 25.00, NULL),
(8, 'mastered_threshold', 'Mastered feedback threshold: 80 percent or higher.', 80.00, NULL),
(9, 'developing_threshold', 'Developing feedback threshold: 60 to 79 percent.', 60.00, NULL),
(10, 'game_growth', 'Post-game score minus pre-game score.', NULL, '{\"formula\":\"post_score - pre_score\",\"percent_change\":\"(post_score - pre_score) / pre_score * 100; if pre_score=0 show points only\"}'),
(1, 'activity_first_try', 'Correct on first try earns full point.', 1.00, NULL),
(2, 'activity_second_try', 'Correct on second try earns half point.', 0.50, NULL),
(3, 'activity_after_retries', 'No points after allowed retries are used.', 0.00, NULL),
(4, 'measure_correct_with_unit', 'Accepted reading with correct unit.', 1.00, NULL),
(5, 'measure_correct_without_unit', 'Correct value without unit is incomplete.', 0.50, NULL),
(6, 'experiment_sessions_1_7', 'Four rubric criteria, one point each.', 4.00, NULL),
(7, 'final_investigation_report', 'Final report rubric total.', 25.00, NULL),
(8, 'mastered_threshold', 'Mastered feedback threshold: 80 percent or higher.', 80.00, NULL),
(9, 'developing_threshold', 'Developing feedback threshold: 60 to 79 percent.', 60.00, NULL),
(10, 'game_growth', 'Post-game score minus pre-game score.', NULL, '{\"formula\":\"post_score - pre_score\",\"percent_change\":\"(post_score - pre_score) / pre_score * 100; if pre_score=0 show points only\"}'),
(1, 'activity_first_try', 'Correct on first try earns full point.', 1.00, NULL),
(2, 'activity_second_try', 'Correct on second try earns half point.', 0.50, NULL),
(3, 'activity_after_retries', 'No points after allowed retries are used.', 0.00, NULL),
(4, 'measure_correct_with_unit', 'Accepted reading with correct unit.', 1.00, NULL),
(5, 'measure_correct_without_unit', 'Correct value without unit is incomplete.', 0.50, NULL),
(6, 'experiment_sessions_1_7', 'Four rubric criteria, one point each.', 4.00, NULL),
(7, 'final_investigation_report', 'Final report rubric total.', 25.00, NULL),
(8, 'mastered_threshold', 'Mastered feedback threshold: 80 percent or higher.', 80.00, NULL),
(9, 'developing_threshold', 'Developing feedback threshold: 60 to 79 percent.', 60.00, NULL),
(10, 'game_growth', 'Post-game score minus pre-game score.', NULL, '{\"formula\":\"post_score - pre_score\",\"percent_change\":\"(post_score - pre_score) / pre_score * 100; if pre_score=0 show points only\"}'),
(1, 'activity_first_try', 'Correct on first try earns full point.', 1.00, NULL),
(2, 'activity_second_try', 'Correct on second try earns half point.', 0.50, NULL),
(3, 'activity_after_retries', 'No points after allowed retries are used.', 0.00, NULL),
(4, 'measure_correct_with_unit', 'Accepted reading with correct unit.', 1.00, NULL),
(5, 'measure_correct_without_unit', 'Correct value without unit is incomplete.', 0.50, NULL),
(6, 'experiment_sessions_1_7', 'Four rubric criteria, one point each.', 4.00, NULL),
(7, 'final_investigation_report', 'Final report rubric total.', 25.00, NULL),
(8, 'mastered_threshold', 'Mastered feedback threshold: 80 percent or higher.', 80.00, NULL),
(9, 'developing_threshold', 'Developing feedback threshold: 60 to 79 percent.', 60.00, NULL),
(10, 'game_growth', 'Post-game score minus pre-game score.', NULL, '{\"formula\":\"post_score - pre_score\",\"percent_change\":\"(post_score - pre_score) / pre_score * 100; if pre_score=0 show points only\"}'),
(1, 'activity_first_try', 'Correct on first try earns full point.', 1.00, NULL),
(2, 'activity_second_try', 'Correct on second try earns half point.', 0.50, NULL),
(3, 'activity_after_retries', 'No points after allowed retries are used.', 0.00, NULL),
(4, 'measure_correct_with_unit', 'Accepted reading with correct unit.', 1.00, NULL),
(5, 'measure_correct_without_unit', 'Correct value without unit is incomplete.', 0.50, NULL),
(6, 'experiment_sessions_1_7', 'Four rubric criteria, one point each.', 4.00, NULL),
(7, 'final_investigation_report', 'Final report rubric total.', 25.00, NULL),
(8, 'mastered_threshold', 'Mastered feedback threshold: 80 percent or higher.', 80.00, NULL),
(9, 'developing_threshold', 'Developing feedback threshold: 60 to 79 percent.', 60.00, NULL),
(10, 'game_growth', 'Post-game score minus pre-game score.', NULL, '{\"formula\":\"post_score - pre_score\",\"percent_change\":\"(post_score - pre_score) / pre_score * 100; if pre_score=0 show points only\"}'),
(1, 'activity_first_try', 'Correct on first try earns full point.', 1.00, NULL),
(2, 'activity_second_try', 'Correct on second try earns half point.', 0.50, NULL),
(3, 'activity_after_retries', 'No points after allowed retries are used.', 0.00, NULL),
(4, 'measure_correct_with_unit', 'Accepted reading with correct unit.', 1.00, NULL),
(5, 'measure_correct_without_unit', 'Correct value without unit is incomplete.', 0.50, NULL),
(6, 'experiment_sessions_1_7', 'Four rubric criteria, one point each.', 4.00, NULL),
(7, 'final_investigation_report', 'Final report rubric total.', 25.00, NULL),
(8, 'mastered_threshold', 'Mastered feedback threshold: 80 percent or higher.', 80.00, NULL),
(9, 'developing_threshold', 'Developing feedback threshold: 60 to 79 percent.', 60.00, NULL),
(10, 'game_growth', 'Post-game score minus pre-game score.', NULL, '{\"formula\":\"post_score - pre_score\",\"percent_change\":\"(post_score - pre_score) / pre_score * 100; if pre_score=0 show points only\"}'),
(1, 'activity_first_try', 'Correct on first try earns full point.', 1.00, NULL),
(2, 'activity_second_try', 'Correct on second try earns half point.', 0.50, NULL),
(3, 'activity_after_retries', 'No points after allowed retries are used.', 0.00, NULL),
(4, 'measure_correct_with_unit', 'Accepted reading with correct unit.', 1.00, NULL),
(5, 'measure_correct_without_unit', 'Correct value without unit is incomplete.', 0.50, NULL);
if pre_score=0 show points only\"}');

-- --------------------------------------------------------

--
-- Table structure for table `glame_sessions`
--

CREATE TABLE `glame_sessions` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `competency_chunk` varchar(255) NOT NULL,
  `game_title` varchar(180) NOT NULL,
  `learning_objectives` longtext NOT NULL,
  `duration_label` varchar(100) NOT NULL DEFAULT '1 session per week',
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `glame_sessions`
--

-- --------------------------------------------------------

--
-- Table structure for table `glame_session_steps`
--

CREATE TABLE `glame_session_steps` (
  `id` int(10) UNSIGNED NOT NULL,
  `session_id` tinyint(3) UNSIGNED NOT NULL,
  `step_code` enum('G','L','A','M','E') NOT NULL,
  `step_name` varchar(30) NOT NULL,
  `screen_title` varchar(200) NOT NULL,
  `content_text` longtext NOT NULL,
  `sort_order` tinyint(3) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `glame_session_steps`
--

the app saves the pupil\'s starting score. After the EXPERIMENT step, a \"Play Again\" button lets the pupil replay it so the app can show a Before-and-After score comparison (growth meter).\nPaglalagay (Tagalog): Ang larong ito ay UNANG lalaruin bilang warm-up at pre-test. Hindi kailangan ng paunang kaalaman; sine-save ng app ang panimulang puntos ng mag-aaral. Pagkatapos ng EXPERIMENT, maaaring i-click ang \"Play Again\" para makita ang paghahambing ng puntos bago at pagkatapos (growth meter).\nLayout: a 4×4 grid of face-down cards; a timer at the top, 3 heart lives, and the score on the right. Pupils flip two cards to match a quantity card with its unit or tool card. A match pops and removes the pair. A wrong flip costs a heart. Levels 1–3 add more cards and less time. Winning shows a badge: \"Unit Explorer.\"\nBonus Quiz Round (5 questions, multiple choice, 10 seconds each)\nInstructions: Choose the letter of the correct answer. You have 10 seconds for each question.\nPanuto (Tagalog): Piliin ang titik ng tamang sagot. May 10 segundo ka sa bawat tanong.\n1. What is the SI unit of length?  (a) gram   (b) liter   (c) meter   (d) second\n2. Which tool measures mass?  (a) balance   (b) thermometer   (c) stopwatch   (d) ruler\n3. Why do scientists use standard units?  (a) It looks neat   (b) Because rulers are cheap   (c) So everyone gets comparable results   (d) It is faster\n4. 1 kilometer equals how many meters?  (a) 10,000   (b) 1,000   (c) 100   (d) 10\n5. Which is NOT a physical quantity?  (a) mass   (b) time   (c) temperature   (d) beauty\nFeatures: leaderboard (class and personal best), reward coins, and a replay button.', 1),
(2, 1, 'L', 'LESSONS', 'Lesson 1 – Why Do We Measure?', 'Screen: \"Lesson 1 – Why Do We Measure?\" (swipeable lesson cards)\nInstructions: Swipe through the cards. Read or listen to each card, tap the highlighted words to see their meanings, then answer the 2-question Quick Check at the end.\nPanuto (Tagalog): I-swipe ang mga card. Basahin o pakinggan ang bawat card, pindutin ang mga naka-highlight na salita para makita ang kahulugan, at sagutin ang 2-tanong na Quick Check sa dulo.\nLayout: top bar with the session title, a 5-step progress tracker (G – Games, L – Lessons, A – Activities, M – Measure, E – Experiment), and a coin counter. The center is a large card with an illustration; the bottom has Back, Next, and a speaker (read-aloud) button. A friendly guide character explains each card in short speech bubbles.\nLesson cards\nCard 1 – Story animation: two pupils measure the same desk using handspans and get different answers (7 vs 9 handspans). Question on screen: \"Who is correct?\"\nCard 2 – Definition: a physical quantity is a property of matter or an event that can be measured. Examples tap-to-reveal: length, mass, volume, time, temperature.\nCard 3 – Table of common measurement units: length – meter (m); mass – kilogram (kg); time – second (s); temperature – kelvin (K) or degree Celsius (°C) for everyday use; liquid volume – liter (L) and milliliter (mL); solid volume – cubic meter (m³) or cubic centimeter (cm³). Note: liter and degree Celsius are accepted for use with SI but are not SI base units. Tap a row to hear the unit name and see a real-life picture.\nCard 4 – Metric prefixes ladder: kilo (1,000), centi (1/100), milli (1/1,000) with a sliding bar showing km – m – cm – mm.\nKey meanings / Mahahalagang kahulugan\n\nFeatures: glossary pop-ups on highlighted words, Cebuano/Filipino/English language toggle, text size buttons, and a 2-question \"Quick Check\" pop-up (multiple choice) at the end. The Quick Check score is saved but does not block any other step.', 2),
(3, 1, 'A', 'ACTIVITIES', 'Match & Sort', 'Screen: \"Match & Sort\" (3 mini-tasks, 5 items each)\nInstructions: Do the three mini-tasks. Drag each card to its correct place, or swipe it left or right. Read the feedback after each answer. You may retry up to 2 times.\nPanuto (Tagalog): Gawin ang tatlong maliliit na gawain. I-drag ang bawat card sa tamang lugar, o i-swipe ito pakaliwa o pakanan. Basahin ang feedback pagkatapos ng bawat sagot. Maaari kang sumubok muli hanggang 2 beses.\nTask 1 – Drag-and-drop matching: drag each physical quantity (length, mass, time, temperature, volume) to its SI unit and then to its measuring tool (meterstick, balance, stopwatch, thermometer, graduated cylinder). Correct matches lock in with a green glow and a sound; wrong ones bounce back.\nTask 2 – Sort: \"Physical quantity or not?\" Cards such as height, kindness, mass of a mango, color, time to boil water, and beauty of a voice (opinion) are swiped left (not measurable) or right (measurable).\nTask 3 – Choose the better unit: pictures (a pencil, a road, a pinch of salt, a bottle of water) with choices such as mm / m / km or mg / g / kg.\nFeatures: instant feedback with a short explanation, retry up to 2 times, a non-drag (tap-to-select) alternative, score summary screen, and coins awarded per correct answer.', 3),
(4, 1, 'M', 'MEASURE', 'Measure It – Handspan vs. Ruler', 'Screen: \"Measure It – Handspan vs. Ruler\"\nInstructions: Measure the desk first with the handspan, then with the ruler. Type the length with its unit (cm). Then write one sentence that explains why scientists use standard units.\nPanuto (Tagalog): Sukatin muna ang mesa gamit ang dangkal, pagkatapos ay gamit ang ruler. I-type ang haba kasama ang yunit (cm). Pagkatapos, sumulat ng isang pangungusap na nagpapaliwanag kung bakit gumagamit ng karaniwang yunit ang mga siyentipiko.\nLayout: a virtual classroom desk fills the screen. A draggable hand icon (handspan) sits on the left; a ruler icon sits on the right. Below is a data box with three answer fields.\nStep A: The pupil drags the handspan along the desk and counts. The app then shows three virtual classmates with different handspan sizes who get 6, 8, and 10 handspans for the same desk.\nStep B: The pupil switches to the ruler (meterstick), places it from edge to edge, and types the length in cm. The app shows all three classmates now get the same value (e.g., 60 cm). Values from the virtual desk are labeled \"simulated.\"\nStep C: A comparison banner appears: \"Non-standard units change; standard units stay the same.\" The pupil types one sentence explaining why scientists use standard units.\nFeatures: snap-to-edge ruler, hint button, automatic check of the number and the unit (answers without units are marked incomplete), and a star rating for the attempt.', 4),
(5, 1, 'E', 'EXPERIMENT', 'Science Journal – The Case of the Different Rulers', 'Screen: \"Science Journal – The Case of the Different Rulers\"\nInstructions: Read the story and study the table. Answer the four guided questions. Complete the sentence starter to write your conclusion. Tick the checklist before you save.\nPanuto (Tagalog): Basahin ang kuwento at pag-aralan ang talahanayan. Sagutin ang apat na gabay na tanong. Kumpletuhin ang panimulang pangungusap para sa iyong konklusyon. Lagyan ng tsek ang checklist bago i-save.\nLayout: a notebook-style page. Left side: a short story and picture. Right side: fill-in boxes and a data table.\nStory: Ana, Ben, and Carlo measured the same notebook using a paper clip, a pencil, and a ruler. The prefilled table shows their results: Ana 9 paper clips; Ben 2 pencils; Carlo 22.5 cm.\nGuided questions (typed or chosen from a dropdown): (1) What quantity was measured? (2) Why are the three answers different? (3) Which measurement can everyone in the class understand? (4) What should the group do next time?\nThe pupil then writes a conclusion using a sentence starter: \"We should use ______ units because ______.\" The entry saves to the pupil\'s digital Science Journal, which the teacher can view.\nFeatures: voice-to-text option, word bank, and a checklist (\"I named the quantity / I used a standard unit / I explained my reason\").', 5),
(6, 2, 'G', 'GAMES', 'Ruler Rush', 'Screen: \"Ruler Rush\" (timed reading game)\nInstructions: Look at the ruler under each object. Tap the correct reading before the object leaves the screen. Keep a streak to earn a combo bonus.\nPanuto (Tagalog): Tingnan ang ruler sa ilalim ng bawat bagay. Piliin ang tamang basa bago lumabas ang bagay sa screen. Magpatuloy sa tamang sagot para makakuha ng combo bonus.\nPlacement: This game is played FIRST, as a warm-up and pre-test. No prior knowledge is needed; the app saves the pupil\'s starting score. After the EXPERIMENT step, a \"Play Again\" button lets the pupil replay it so the app can show a Before-and-After score comparison (growth meter).\nPaglalagay (Tagalog): Ang larong ito ay UNANG lalaruin bilang warm-up at pre-test. Hindi kailangan ng paunang kaalaman; sine-save ng app ang panimulang puntos ng mag-aaral. Pagkatapos ng EXPERIMENT, maaaring i-click ang \"Play Again\" para makita ang paghahambing ng puntos bago at pagkatapos (growth meter).\nLayout: objects slide across a conveyor belt with a ruler under each. The pupil taps the correct reading from 4 options before the object leaves the screen. Streaks give a combo multiplier. Level 1 – whole cm; Level 2 – half cm; Level 3 – mm readings; Level 4 – conversions. Badge: \"Length Pro.\"\nBonus Quiz Round (5 questions, multiple choice, 10 seconds each)\nInstructions: Choose the letter of the correct answer. You have 10 seconds for each question.\nPanuto (Tagalog): Piliin ang titik ng tamang sagot. May 10 segundo ka sa bawat tanong.\n1. 3 meters = ___ cm.  (a) 3,000   (b) 300   (c) 30   (d) 0.03\n2. Where should your eye be when reading a ruler?  (a) to the left of the mark   (b) from far away   (c) from below   (d) directly above the mark\n3. An object starts at the 2.0 cm mark and ends at 9.5 cm. What is its length?  (a) 2.0 cm   (b) 7.5 cm   (c) 9.5 cm   (d) 11.5 cm\n4. 45 mm = ___ cm.  (a) 450   (b) 45   (c) 4.5   (d) 0.45\n5. Which tool is best for measuring the length of a classroom?  (a) tape measure   (b) 15-cm ruler   (c) balance   (d) thermometer\nFeatures: leaderboard, reward coins, and a replay button.', 1),
(7, 2, 'L', 'LESSONS', 'Lesson 2 – Measuring Length', 'Screen: \"Lesson 2 – Measuring Length\"\nInstructions: Swipe through the cards. Read or listen to each card, tap the highlighted words to see their meanings, then answer the 2-question Quick Check at the end.\nPanuto (Tagalog): I-swipe ang mga card. Basahin o pakinggan ang bawat card, pindutin ang mga naka-highlight na salita para makita ang kahulugan, at sagutin ang 2-tanong na Quick Check sa dulo.\nLayout: swipeable cards with a zoomable, interactive ruler graphic in the center and the guide character on the side.\nLesson cards\nCard 1 – Parts of a ruler: tap the zero mark, the centimeter marks, and the millimeter marks to see labels. A zoom slider enlarges the scale up to 4×.\nCard 2 – How to read a ruler correctly: (a) line up the object\'s edge with 0 (or note a different starting mark and subtract); (b) keep the ruler flat against the object; (c) place your eye directly above the mark; (d) read to the smallest division, then add an estimated digit. An animated eye icon shows the right and wrong viewing angles.\nCard 3 – Tools for different jobs: ruler (small objects), meterstick (desk, door), tape measure (waist, room), odometer/trundle wheel (long distances).\nCard 4 – Unit ladder: km → m → cm → mm. Tapping each step shows ×10, ×100, ×1,000 or ÷10, ÷100, ÷1,000 with worked examples (e.g., 250 cm = 2.5 m; 4.8 cm = 48 mm).\nKey meanings / Mahahalagang kahulugan\n\nFeatures: read-aloud, glossary, replay animation, and a 2-question Quick Check (score is saved; it does not block other steps).', 2),
(8, 2, 'A', 'ACTIVITIES', 'Length Challenges', 'Screen: \"Length Challenges\"\nInstructions: Finish the four tasks. Move the number cards on the ladder, choose the best estimate, find the mistake in each picture, and solve the word problems. Always write the unit.\nPanuto (Tagalog): Tapusin ang apat na gawain. Ilipat ang mga number card sa ladder, piliin ang pinakamahusay na tantiya, hanapin ang mali sa bawat larawan, at lutasin ang mga word problem. Laging isulat ang yunit.\nTask 1 – Conversion ladder: drag number cards up and down a km–m–cm–mm ladder to convert (e.g., 3.5 m = ___ cm; 7,500 mm = ___ m). The ladder arrows light up to show the multiplication or division.\nTask 2 – Estimate and Check: three pictured objects (book, door, classroom) – the pupil chooses the best estimate from three values, then the app reveals the real length and a percent-difference meter.\nTask 3 – Fix the Reading: screenshots of wrongly used rulers (not at zero, tilted, viewed from the side). The pupil taps the mistake and chooses the correction.\nTask 4 – Word problems (4 items): e.g., \"A ribbon is 1.25 m long. How many centimeters is that?\" with a number pad and units dropdown.\nFeatures: step-by-step solution reveal, retries, a non-drag alternative, and coins per correct answer.', 3),
(9, 2, 'M', 'MEASURE', 'Virtual Ruler Lab', 'Screen: \"Virtual Ruler Lab\"\nInstructions: Drag the ruler so that 0 meets the left edge of the object. Read the right edge and type the length with its unit. Use the zoom lens to read carefully. Estimate first, then measure.\nPanuto (Tagalog): I-drag ang ruler para ang 0 ay tumapat sa kaliwang dulo ng bagay. Basahin ang kanang dulo at i-type ang haba kasama ang yunit. Gamitin ang zoom lens para mabasa nang mabuti. Tantiyahin muna bago sukatin.\nLayout: a lab table shows an object (pencil, eraser, leaf, coin, key). A draggable and rotatable ruler is at the bottom; a zoom lens button is at the top right; an answer box with a unit dropdown (mm / cm / m) sits at the bottom left.\nThe pupil drags the ruler so that its 0 mark meets the object\'s left edge, then reads the right edge and types the measurement (e.g., 12.4 cm). Virtual objects are labeled \"simulated.\"\nRound 1: three objects with a clean zero start. Round 2: a trap object placed at the 2 cm mark, so the pupil must subtract. Round 3: a curved object (a string) measured by laying it along the ruler.\nThe app accepts answers within ±0.1 cm, shows \"Almost! Check your eye level\" for near misses, and explains the correct reading with a highlighted zoomed view.\nFeatures: snap-to-edge toggle, 3 hints per round, \"Estimate first\" box (compare your estimate vs. the real measurement), and a measurement log that saves every result to the pupil\'s data page.', 4),
(10, 2, 'E', 'EXPERIMENT', 'Science Journal – Thumb–Index Finger Span vs. Ruler', 'Experiment: Measure the same side of one book first with the distance between the thumb and index finger, then with an actual ruler. Record the thumb–index finger result in spans and the ruler result in centimeters. Answer the guide questions: Which method was used first? Were the results the same, and why? Which method gives a more consistent and accurate measurement? Conclude: The ruler gives a more accurate measurement because it uses a standard unit. The same book side must be used for both measurements. Include the learner response and teacher observation checklist.', 5),
(11, 3, 'G', 'GAMES', 'Balance the Scale', 'Screen: \"Balance the Scale\" (puzzle game)\nInstructions: Drag weights to the right pan until the balance is level. Use the fewest weights you can. You have 3 attempts for each level.\nPanuto (Tagalog): I-drag ang mga pabigat sa kanang pan hanggang pantay na ang timbangan. Gamitin ang pinakakaunting pabigat. May 3 pagsubok ka sa bawat antas.\nPlacement: This game is played FIRST, as a warm-up and pre-test. No prior knowledge is needed; the app saves the pupil\'s starting score. After the EXPERIMENT step, a \"Play Again\" button lets the pupil replay it so the app can show a Before-and-After score comparison (growth meter).\nPaglalagay (Tagalog): Ang larong ito ay UNANG lalaruin bilang warm-up at pre-test. Hindi kailangan ng paunang kaalaman; sine-save ng app ang panimulang puntos ng mag-aaral. Pagkatapos ng EXPERIMENT, maaaring i-click ang \"Play Again\" para makita ang paghahambing ng puntos bago at pagkatapos (growth meter).\nLayout: a two-pan balance appears. A mystery object is on the left; the pupil drags weights (1 g, 2 g, 5 g, 10 g, 50 g, 100 g) to the right pan to balance it using the fewest weights. A timer, a score, and 3 attempts per level are shown. Levels increase in difficulty and include unit conversions (kg to g). Badge: \"Mass Master.\"\nBonus Quiz Round (5 questions, multiple choice, 10 seconds each)\nInstructions: Choose the letter of the correct answer. You have 10 seconds for each question.\nPanuto (Tagalog): Piliin ang titik ng tamang sagot. May 10 segundo ka sa bawat tanong.\n1. What is the SI unit of mass?  (a) kilogram   (b) gram   (c) newton   (d) liter\n2. 2.5 kg = ___ g.  (a) 25   (b) 250   (c) 2,500   (d) 25,000\n3. Which stays the same on the Moon?  (a) mass   (b) weight   (c) both   (d) neither\n4. What should you do first before measuring with a balance?  (a) put the object on the pan   (b) add all the riders   (c) shake the balance   (d) adjust the balance to zero\n5. Beam readings are 200 g, 30 g, and 4.5 g. What is the total mass?  (a) 2,345 g   (b) 234.5 g   (c) 204.5 g   (d) 23.45 g\nFeatures: leaderboard, reward coins, and a replay button.', 1),
(12, 3, 'L', 'LESSONS', 'Lesson 3 – Mass', 'Screen: \"Lesson 3 – Mass\"\nInstructions: Swipe through the cards. Read or listen to each card, tap the highlighted words to see their meanings, then answer the 2-question Quick Check at the end.\nPanuto (Tagalog): I-swipe ang mga card. Basahin o pakinggan ang bawat card, pindutin ang mga naka-highlight na salita para makita ang kahulugan, at sagutin ang 2-tanong na Quick Check sa dulo.\nLayout: swipeable cards with a 3D balance model in the center that the pupil can rotate.\nLesson cards\nCard 1 – What is mass? The amount of matter in an object. Unit: kilogram (kg); smaller units: gram (g) and milligram (mg). Examples tap-to-reveal: coin ≈ 5 g, mango ≈ 250 g, pupil ≈ 40 kg.\nCard 2 – Mass vs. weight: mass is the amount of matter and stays the same anywhere; weight is the pull of gravity and changes (animation of the same pupil on Earth and on the Moon).\nCard 3 – Tools: beam/triple beam balance, platform balance, digital scale. Parts of a triple beam balance are labeled (pan, riders, beams, pointer, zero adjustment).\nCard 4 – How to use a balance: set to zero, place the object, slide the riders from largest to smallest, read when the pointer is at zero, add the rider values. Also, 1 kg = 1,000 g and 1 g = 1,000 mg conversions with examples.\nKey meanings / Mahahalagang kahulugan\n\nFeatures: read-aloud, glossary, and a Quick Check (2 questions; score is saved and does not block other steps).', 2);
4,000 mg = ___ g; 0.75 kg = ___ g).\nTask 3 – Mass or Weight? Statements such as \"A rock has 2 kg of matter\" vs. \"A rock is pulled down by gravity\" are sorted into two bins.\nTask 4 – Read the balance: three screenshots of different balances; the pupil types the reading.\nFeatures: instant feedback, hints, retry, a non-drag alternative, and coin rewards.', 3),
(14, 3, 'M', 'MEASURE', 'Virtual Triple Beam Balance', 'Screen: \"Virtual Triple Beam Balance\"\nInstructions: Place the object on the pan. Check that the pointer starts at zero. Slide the riders until the pointer rests at zero, then add the three readings and type the mass with its unit.\nPanuto (Tagalog): Ilagay ang bagay sa pan. Tiyaking nasa zero ang pointer sa simula. I-slide ang mga rider hanggang tumapat sa zero ang pointer, pagkatapos ay pagsamahin ang tatlong basa at i-type ang masa kasama ang yunit.\nLayout: a balance occupies the center. Objects (apple, coin, pencil case, stone) are on a shelf at the left; riders can be dragged along the three beams; an answer box with a unit dropdown (mg / g / kg) is at the bottom right.\nThe pupil drags an object onto the pan, checks that the pointer starts at zero (a \"Zero adjust\" knob is provided), then slides the riders until the pointer rests at zero.\nThe pupil adds the readings from the three beams (e.g., 100 g + 40 g + 3.6 g = 143.6 g) and types the mass with its unit. Virtual objects are labeled \"simulated.\"\nMode 2 – Digital scale with Tare: place an empty cup, press Tare, add sand, and read the mass of the sand only.\nFeatures: guided mode (arrows show what to do) and challenge mode (no help), a ±0.1 g tolerance, and automatic saving of results to the measurement log.', 4),
(15, 3, 'E', 'EXPERIMENT', 'Science Journal – Bigger Means Heavier?', 'Screen: \"Science Journal – Bigger Means Heavier?\"\nInstructions: Measure the mass of each object and record it in the table with its unit. Tap Organize. Answer the questions and complete the conclusion sentence.\nPanuto (Tagalog): Sukatin ang masa ng bawat bagay at itala ito sa talahanayan kasama ang yunit. Pindutin ang Organize. Sagutin ang mga tanong at kumpletuhin ang pangungusap ng konklusyon.\nLayout: Problem: Does a larger object always have a larger mass? Four objects with pictures of different sizes are displayed: cotton ball, marble, sponge, wooden block.\nThe pupil measures the mass of each using the virtual balance and enters the result in the data table (Object, Size (small/medium/large), Mass (g)).\nThe app automatically sorts the table from smallest to largest mass when the pupil taps \"Organize.\"\nQuestions: (1) Which is the biggest object? (2) Which has the biggest mass? (3) What can you say about size and mass?\nConclusion box: \"Size ______ always tell the mass because ______.\" The entry is saved to the journal.\nFeatures: tooltips for units, auto-check for missing units, and a rubric checklist.', 5),
(16, 4, 'G', 'GAMES', 'Fill It Up!', 'Screen: \"Fill It Up!\" (precision pouring game)\nInstructions: Read the customer\'s order. Hold the Pour button to fill the cylinder, then release at the exact amount. The closer you are, the more stars you earn.\nPanuto (Tagalog): Basahin ang order ng customer. Pindutin nang matagal ang Pour button para punuin ang silindro, at bitawan sa eksaktong dami. Mas malapit ka, mas maraming bituin ang makukuha mo.\nPlacement: This game is played FIRST, as a warm-up and pre-test. No prior knowledge is needed; the app saves the pupil\'s starting score. After the EXPERIMENT step, a \"Play Again\" button lets the pupil replay it so the app can show a Before-and-After score comparison (growth meter).\nPaglalagay (Tagalog): Ang larong ito ay UNANG lalaruin bilang warm-up at pre-test. Hindi kailangan ng paunang kaalaman; sine-save ng app ang panimulang puntos ng mag-aaral. Pagkatapos ng EXPERIMENT, maaaring i-click ang \"Play Again\" para makita ang paghahambing ng puntos bago at pagkatapos (growth meter).\nLayout: customers\' orders appear (e.g., \"I need 35 mL of juice\"). The pupil holds and releases the Pour button to fill the cylinder precisely; the closer the reading, the more stars earned. Later levels include meniscus-reading and displacement orders. Timer and score on the top bar. Badge: \"Volume Wizard.\"\nBonus Quiz Round (5 questions, multiple choice, 10 seconds each)\nInstructions: Choose the letter of the correct answer. You have 10 seconds for each question.\nPanuto (Tagalog): Piliin ang titik ng tamang sagot. May 10 segundo ka sa bawat tanong.\n1. 1 L = ___ mL.  (a) 10,000   (b) 1,000   (c) 100   (d) 10\n2. Where do you read the water level in a graduated cylinder?  (a) top of the curve   (b) the top of the cylinder   (c) the side of the cylinder   (d) bottom of the meniscus, at eye level\n3. The initial water level is 30 mL and the final is 48 mL. What is the volume of the stone?  (a) 18 mL   (b) 30 mL   (c) 48 mL   (d) 78 mL\n4. What is the volume of a box that is 4 cm × 3 cm × 2 cm?  (a) 9 cm³   (b) 12 cm³   (c) 14 cm³   (d) 24 cm³\n5. 1 mL equals ___.  (a) 1 cm³   (b) 1 m³   (c) 1 L   (d) 10 cm³\nFeatures: leaderboard, reward coins, and a replay button.', 1),
(17, 4, 'L', 'LESSONS', 'Lesson 4 – Volume', 'Screen: \"Lesson 4 – Volume\"\nInstructions: Swipe through the cards. Read or listen to each card, tap the highlighted words to see their meanings, then answer the 2-question Quick Check at the end.\nPanuto (Tagalog): I-swipe ang mga card. Basahin o pakinggan ang bawat card, pindutin ang mga naka-highlight na salita para makita ang kahulugan, at sagutin ang 2-tanong na Quick Check sa dulo.\nLayout: swipeable cards with an animated water-filled graduated cylinder at the side.\nLesson cards\nCard 1 – What is volume? The amount of space an object occupies. Units: liter (L), milliliter (mL), cubic centimeter (cm³), cubic meter (m³). Relationship: 1 mL = 1 cm³; 1 L = 1,000 mL.\nCard 2 – Tools: graduated cylinder, measuring cup, beaker, syringe. Their scales are compared by zooming.\nCard 3 – Reading the meniscus: an animation shows water curving in the tube; the pupil learns to read the bottom of the curve at eye level.\nCard 4 – Volume of regular solids: V = length × width × height (example: 5 cm × 4 cm × 2 cm = 40 cm³).\nCard 5 – Volume of irregular solids by water displacement: V = final volume − initial volume (animation of a stone dropped in water).\nKey meanings / Mahahalagang kahulugan\n\nFeatures: read-aloud, glossary, and a Quick Check (2 questions; score is saved and does not block other steps).', 2),
(18, 4, 'A', 'ACTIVITIES', 'Volume Challenges', 'Screen: \"Volume Challenges\"\nInstructions: Finish the four tasks. Read each cylinder carefully at the bottom of the meniscus, convert the units, subtract the initial level from the final level, and choose the right tool and unit.\nPanuto (Tagalog): Tapusin ang apat na gawain. Basahin nang mabuti ang bawat silindro sa pinakababa ng meniskus, i-convert ang mga yunit, ibawas ang unang lebel sa huling lebel, at piliin ang tamang kasangkapan at yunit.\nTask 1 – Read the Cylinder: 5 pictures with different scales (1 mL, 2 mL, and 5 mL divisions); the pupil types the reading from the scale shown.\nTask 2 – Convert: 2 L = ___ mL; 350 mL = ___ L; 12 cm³ = ___ mL.\nTask 3 – Displacement Solver: three pictures showing initial and final water levels; the pupil computes the volume of the object.\nTask 4 – Choose the Right Tool: a teaspoon of medicine, a pail of water, a cube of sugar – choose the tool and the unit.\nFeatures: step-by-step solutions on request, retries, and coin rewards.', 3),
(19, 4, 'M', 'MEASURE', 'Virtual Graduated Cylinder Lab', 'Screen: \"Virtual Graduated Cylinder Lab\"\nInstructions: Part A: pour the liquid to the target volume and read the bottom of the meniscus. Part B: record the initial and final levels, then subtract. Part C: measure the length, width, and height and multiply.\nPanuto (Tagalog): Bahagi A: ibuhos ang likido hanggang sa target na bolyum at basahin ang pinakababa ng meniskus. Bahagi B: itala ang unang at huling lebel, pagkatapos ay ibawas. Bahagi C: sukatin ang haba, lapad, at taas at i-multiply.\nLayout: a 100-mL graduated cylinder is at the center, a water tap and a \"Pour\" button are on the left, objects (stone, marble, key, cube) are on a tray at the right, and a data box is at the bottom.\nPart A (Liquids): the pupil holds the Pour button to fill the cylinder to a target (e.g., 45 mL) while the zoom lens shows the meniscus. The app checks the reading.\nPart B (Irregular solids): the pupil records the initial volume, drags the stone in, records the final volume, and computes the volume = final − initial.\nPart C (Regular solid): the pupil measures the sides of a block with a virtual ruler and calculates V = l × w × h. Virtual values are labeled \"simulated.\"\nFeatures: guided and challenge modes, tolerance of ±1 mL, wrong-eye-level warning, and auto-logging of results.', 4),
(20, 4, 'E', 'EXPERIMENT', 'Science Journal – Which Stone Takes Up More Space?', 'Screen: \"Science Journal – Which Stone Takes Up More Space?\"\nInstructions: Measure the volume of each stone using water displacement. Record the initial volume, the final volume, and the volume of the stone with units. Tap Organize, answer the questions, and write your conclusion.\nPanuto (Tagalog): Sukatin ang bolyum ng bawat bato gamit ang water displacement. Itala ang unang bolyum, huling bolyum, at bolyum ng bato kasama ang yunit. Pindutin ang Organize, sagutin ang mga tanong, at isulat ang iyong konklusyon.\nLayout: Problem: Which of the three stones has the greatest volume? Three stone cards (A, B, C).\nThe pupil uses the virtual cylinder for each stone and enters the Initial volume, Final volume, and Volume of stone in a table.\nThe app arranges the stones from the greatest to the least volume when \"Organize\" is tapped, and the pupil sees a bar graph preview.\nQuestions: (1) Which stone has the greatest volume? (2) Why do we subtract the initial volume? (3) How could we make the measurement more accurate?\nThe pupil writes a conclusion with a sentence starter, and the entry saves to the journal.\nFeatures: unit validation, journal saving, and a rubric checklist.', 5),
(21, 5, 'G', 'GAMES', 'Time Trial & Thermo Challenge', 'Screen: \"Time Trial & Thermo Challenge\"\nInstructions: Part 1: press Stop as close as you can to the target time. Part 2: read the thermometer and tap the correct temperature within 10 seconds. You have three lives.\nPanuto (Tagalog): Bahagi 1: pindutin ang Stop nang pinakamalapit sa target na oras. Bahagi 2: basahin ang termometro at piliin ang tamang temperatura sa loob ng 10 segundo. Mayroon kang tatlong buhay.\nPlacement: This game is played FIRST, as a warm-up and pre-test. No prior knowledge is needed; the app saves the pupil\'s starting score. After the EXPERIMENT step, a \"Play Again\" button lets the pupil replay it so the app can show a Before-and-After score comparison (growth meter).\nPaglalagay (Tagalog): Ang larong ito ay UNANG lalaruin bilang warm-up at pre-test. Hindi kailangan ng paunang kaalaman; sine-save ng app ang panimulang puntos ng mag-aaral. Pagkatapos ng EXPERIMENT, maaaring i-click ang \"Play Again\" para makita ang paghahambing ng puntos bago at pagkatapos (growth meter).\nLayout: Part 1 – Time Trial: a runner animation; the pupil must stop the stopwatch as close to a target (e.g., 5.00 s) as possible; the closer, the higher the score. Part 2 – Thermo Challenge: a thermometer is shown with random readings and the pupil taps the right value from 4 choices within 10 seconds. Three lives and a streak bonus. Badge: \"Time & Temp Ace.\"\nBonus Quiz Round (5 questions, multiple choice, 10 seconds each)\nInstructions: Choose the letter of the correct answer. You have 10 seconds for each question.\nPanuto (Tagalog): Piliin ang titik ng tamang sagot. May 10 segundo ka sa bawat tanong.\n1. What is the SI unit of time?  (a) minute   (b) hour   (c) day   (d) second\n2. Water boils at ___ °C (at standard atmospheric pressure).  (a) 212   (b) 100   (c) 50   (d) 0\n3. 3 minutes = ___ seconds.  (a) 360   (b) 300   (c) 180   (d) 30\n4. How should you read a thermometer?  (a) when the liquid stops moving, at eye level   (b) while the liquid is still moving   (c) with the bulb touching the bottom of the container   (d) by guessing\n5. Why do we repeat time measurements?  (a) to be bored   (b) to use more paper   (c) because the stopwatch is broken   (d) to reduce human reaction-time errors\nFeatures: leaderboard, reward coins, and a replay button.', 1),
(22, 5, 'L', 'LESSONS', 'Lesson 5 – Time and Temperature', 'Screen: \"Lesson 5 – Time and Temperature\"\nInstructions: Swipe through the cards. Read or listen to each card, tap the highlighted words to see their meanings, then answer the 2-question Quick Check at the end.\nPanuto (Tagalog): I-swipe ang mga card. Basahin o pakinggan ang bawat card, pindutin ang mga naka-highlight na salita para makita ang kahulugan, at sagutin ang 2-tanong na Quick Check sa dulo.\nLayout: swipeable cards with an analog stopwatch and a thermometer graphic on the side.\nLesson cards\nCard 1 – Time: SI unit is the second (s). Other units: minute, hour. 1 min = 60 s; 1 h = 3,600 s. Tools: clock, stopwatch, timer.\nCard 2 – How to use a stopwatch: Start, Stop, Lap, Reset; reading minutes:seconds.hundredths (e.g., 01:12.45). Tip: start and stop at the exact moment the event begins and ends, and use repeated timing for short events.\nCard 3 – Temperature: how hot or cold something is. Units: degree Celsius (°C) and kelvin (K). Water freezes at 0 °C and boils at 100 °C (at standard atmospheric pressure).\nCard 4 – How to read a thermometer: bulb in the substance (not touching the container), wait for the liquid to stop moving, read at eye level, note each division (1 °C or 2 °C).\nKey meanings / Mahahalagang kahulugan\n\nFeatures: read-aloud, glossary, and a Quick Check (2 questions; score is saved and does not block other steps).', 2),
(23, 5, 'A', 'ACTIVITIES', 'Time & Temp Tasks', 'Screen: \"Time & Temp Tasks\"\nInstructions: Do the four tasks. Convert the units of time, read each stopwatch and thermometer carefully, and match each card to the closest temperature. Write the unit in every answer.\nPanuto (Tagalog): Gawin ang apat na gawain. I-convert ang mga yunit ng oras, basahin nang mabuti ang bawat stopwatch at termometro, at itugma ang bawat card sa pinakamalapit na temperatura. Isulat ang yunit sa bawat sagot.\nTask 1 – Convert time: 2 min = ___ s; 150 s = ___ min ___ s; 1.5 h = ___ min.\nTask 2 – Read the stopwatch: three pictures of digital and analog stopwatches; type the reading from the scale shown.\nTask 3 – Read the thermometer: five pictured thermometers with different scales.\nTask 4 – Match the temperature: drag cards (ice cube, body, boiling water, room) to the closest temperature (0 °C, 37 °C, 100 °C, 25 °C).\nFeatures: instant feedback, retry, a non-drag alternative, and coin rewards.', 3),
(24, 5, 'M', 'MEASURE', 'Virtual Stopwatch & Thermometer Lab', 'Screen: \"Virtual Stopwatch & Thermometer Lab\"\nInstructions: Stopwatch: tap Start when the object is released and Stop after 10 swings; do 3 trials. Thermometer: put the thermometer in each beaker, wait until the liquid stops moving, zoom in, and type the temperature in °C.\nPanuto (Tagalog): Stopwatch: pindutin ang Start kapag pinakawalan ang bagay at Stop pagkatapos ng 10 indayog; gawin ang 3 pagsubok. Termometro: ilubog ang termometro sa bawat beaker, hintaying tumigil ang likido, mag-zoom in, at i-type ang temperatura sa °C.\nLayout: split screen. The left half is the stopwatch station; the right half is the thermometer station.\nStopwatch station: a pendulum or a rolling ball animation plays. The pupil taps Start when the object is released and Stop after 10 swings (or when the ball reaches the end). The pupil types the time in seconds. Three trials are required and the app shows each result.\nThermometer station: three beakers (ice water, room-temperature water, hot water) appear. The pupil drags the thermometer into each beaker, waits for the red liquid to stabilize, zooms in, and types the temperature in °C. All values are labeled \"simulated.\"\nFeatures: ±0.3 s tolerance for human reaction time, ±1 °C for the thermometer, \"wait until stable\" indicator, and automatic logging of all results.', 4),
(25, 5, 'E', 'EXPERIMENT', 'Science Journal – How Fast Does Hot Water Cool?', 'Screen: \"Science Journal – How Fast Does Hot Water Cool?\"\nInstructions: Read the thermometer each time the animation pauses and record the value in the table. Make the line graph and label both axes. Answer the questions and write your conclusion.\nPanuto (Tagalog): Basahin ang termometro tuwing hihinto ang animation at itala ang halaga sa talahanayan. Gumawa ng line graph at lagyan ng label ang dalawang aksis. Sagutin ang mga tanong at isulat ang iyong konklusyon.\nLayout: Problem: How does the temperature of hot water change as time passes? An animated beaker of hot water with a thermometer runs on a fast-forward timer.\nAt 0, 2, 4, 6, 8, and 10 minutes, the animation pauses and the pupil reads the thermometer and enters the value in the table (Time (min), Temperature (°C)). Values are labeled \"simulated.\"\nThe pupil taps \"Make a graph\" and the app plots the points on a line graph. The pupil labels the axes (time on the x-axis, temperature on the y-axis).\nQuestions: (1) What happened to the temperature as time passed? (2) When did it cool fastest? (3) Predict the temperature at 12 minutes.\nConclusion box with a sentence starter; entry saves to the journal.\nFeatures: unit validation, journal saving, and a rubric checklist.', 5);
the app saves the pupil\'s starting score. After the EXPERIMENT step, a \"Play Again\" button lets the pupil replay it so the app can show a Before-and-After score comparison (growth meter).\nPaglalagay (Tagalog): Ang larong ito ay UNANG lalaruin bilang warm-up at pre-test. Hindi kailangan ng paunang kaalaman; sine-save ng app ang panimulang puntos ng mag-aaral. Pagkatapos ng EXPERIMENT, maaaring i-click ang \"Play Again\" para makita ang paghahambing ng puntos bago at pagkatapos (growth meter).\nLayout: a dartboard shows the target. The pupil answers a question about accuracy, precision, error, or the mean. A correct answer fires a dart that lands in the bullseye; a wrong answer lands outside. 10 questions per round; combos add bonus points. Badge: \"Error Buster.\"\nBonus Quiz Round (5 questions, multiple choice, 10 seconds each)\nInstructions: Choose the letter of the correct answer. You have 10 seconds for each question.\nPanuto (Tagalog): Piliin ang titik ng tamang sagot. May 10 segundo ka sa bawat tanong.\n1. Measurements that are very close to the true value are ___.  (a) precise   (b) wrong   (c) random   (d) accurate\n2. Repeated measurements that agree closely with one another are ___.  (a) inaccurate   (b) precise   (c) false   (d) estimated\n3. Reading a scale from the side causes ___.  (a) zero error   (b) no error   (c) mass error   (d) parallax error\n4. The trials are 10.2, 10.0, and 9.8. What is the mean?  (a) 9.8   (b) 10.0   (c) 10.2   (d) 30.0\n5. Which helps reduce error?  (a) measuring once   (b) guessing   (c) repeating trials   (d) changing tools each time\nFeatures: leaderboard, reward coins, and a replay button.', 1),
(27, 6, 'L', 'LESSONS', 'Lesson 6 – How Good Is My Measurement?', 'Screen: \"Lesson 6 – How Good Is My Measurement?\"\nInstructions: Swipe through the cards. Read or listen to each card, tap the highlighted words to see their meanings, then answer the 2-question Quick Check at the end.\nPanuto (Tagalog): I-swipe ang mga card. Basahin o pakinggan ang bawat card, pindutin ang mga naka-highlight na salita para makita ang kahulugan, at sagutin ang 2-tanong na Quick Check sa dulo.\nLayout: swipeable cards with an interactive dartboard on the side.\nLesson cards\nCard 1 – Accuracy: how close a measurement is to the true or accepted value. Precision: how close repeated measurements are to each other. A dartboard animation shows four cases (accurate and precise; precise but not accurate; accurate but not precise; neither).\nCard 2 – Sources of error: parallax (wrong eye position), zero error (ruler not starting at zero, balance not zeroed), wrong tool or unit, and reaction time. Each has a short animation.\nCard 3 – Reducing error: measure at eye level, check zero, use the right tool, repeat the measurement at least 3 times.\nCard 4 – Mean (average): add all the trials and divide by the number of trials. Worked example: 15.1, 14.9, 15.0 → mean = 15.0 cm. Range = highest − lowest.\nKey meanings / Mahahalagang kahulugan\n\nFeatures: read-aloud, glossary, and a Quick Check (2 questions; score is saved and does not block other steps).', 2),
(28, 6, 'A', 'ACTIVITIES', 'Accuracy & Error Tasks', 'Screen: \"Accuracy & Error Tasks\"\nInstructions: Do the four tasks. Sort the dartboards, spot each error and name its type, compute the mean and range, and choose which student is more accurate and which is more precise.\nPanuto (Tagalog): Gawin ang apat na gawain. Pagbukud-bukurin ang mga dartboard, hanapin ang bawat error at pangalanan ang uri nito, kalkulahin ang mean at saklaw, at piliin kung sino ang mas tumpak at sino ang mas tiyak.\nTask 1 – Dartboard Sort: drag 6 dartboard pictures into the correct bins (accurate, precise, both, neither).\nTask 2 – Error Spotter: 5 pictures of measurement mistakes; the pupil taps the error and selects its type (parallax, zero error, wrong tool, reading error).\nTask 3 – Compute the Mean: three sets of trials; the pupil enters the mean and the range using a number pad.\nTask 4 – Which is better? Two students\' data are compared with the true value given; the pupil chooses the more accurate and the more precise student.\nFeatures: instant feedback, solution reveal, a non-drag alternative, and coin rewards.', 3),
(29, 6, 'M', 'MEASURE', 'Repeat & Average Lab', 'Screen: \"Repeat & Average Lab\"\nInstructions: Measure the pencil 5 times and type each result in the trial table. Tap Compute to see the mean and the range. In Faulty-tool mode, find the error, choose its type, and correct the data.\nPanuto (Tagalog): Sukatin ang lapis nang 5 beses at i-type ang bawat resulta sa talahanayan ng pagsubok. Pindutin ang Compute para makita ang mean at saklaw. Sa Faulty-tool mode, hanapin ang error, piliin ang uri nito, at itama ang datos.\nLayout: a virtual pencil of known true length (15.0 cm, hidden) lies on the table with a ruler. A trial table with 5 rows is at the right, and a \"Compute\" button is at the bottom.\nThe pupil reads the same virtual pencil 5 times and enters each result. The app may include small reading variation for practice, but it must not imply that the object\'s true length changes. Values are labeled \"simulated.\"\nThe pupil then taps Compute; the app displays the mean and the range, and shows how close the mean is to the true value.\nFaulty-tool mode: a ruler with a worn end (starts at 0.5 cm), a balance that reads 2 g without any load, and a tilted-view picture are provided. The pupil identifies the error and corrects the data.\nFeatures: hints, an error-type dropdown, and auto-logging.', 4),
(30, 6, 'E', 'EXPERIMENT', 'Science Journal – Whose Measurement Can We Trust?', 'Hands-on physical experiment: Use an actual ruler to measure the same pencil three times. Record Trial 1, Trial 2, and Trial 3 in centimeters. Calculate the mean by adding the three measurements and dividing by three. Calculate the range by subtracting the lowest reading from the highest reading. Compare the mean with the teacher-verified accepted length. Guide questions: Were the three measurements exactly the same? Is the mean close to the accepted length? What could have caused differences? How can the next measurement be improved? Conclusion: My measurements were ______ because ______. I can reduce measurement errors by ______. Record actual learner results; do not replace them with sample values.', 5),
(31, 7, 'G', 'GAMES', 'Graph Gurus', 'Screen: \"Graph Gurus\" (build-and-race game)\nInstructions: Answer each question about tables and graphs. Every correct answer moves your car forward. Finish the track before the timer runs out.\nPanuto (Tagalog): Sagutin ang bawat tanong tungkol sa talahanayan at grap. Bawat tamang sagot ay magpapausad sa iyong kotse. Tapusin ang track bago maubos ang oras.\nPlacement: This game is played FIRST, as a warm-up and pre-test. No prior knowledge is needed; the app saves the pupil\'s starting score. After the EXPERIMENT step, a \"Play Again\" button lets the pupil replay it so the app can show a Before-and-After score comparison (growth meter).\nPaglalagay (Tagalog): Ang larong ito ay UNANG lalaruin bilang warm-up at pre-test. Hindi kailangan ng paunang kaalaman; sine-save ng app ang panimulang puntos ng mag-aaral. Pagkatapos ng EXPERIMENT, maaaring i-click ang \"Play Again\" para makita ang paghahambing ng puntos bago at pagkatapos (growth meter).\nLayout: a track with a car; each correct answer on data/graph questions moves the car forward. Question types: read a value from a graph, pick the best graph, find the missing label, find the mean. Three levels with a faster timer. Badge: \"Data Detective.\"\nBonus Quiz Round (5 questions, multiple choice, 10 seconds each)\nInstructions: Choose the letter of the correct answer. You have 10 seconds for each question.\nPanuto (Tagalog): Piliin ang titik ng tamang sagot. May 10 segundo ka sa bawat tanong.\n1. Which graph best shows change over time?  (a) pie graph   (b) bar graph   (c) line graph   (d) picture graph\n2. The independent variable is placed on the ___.  (a) x-axis   (b) y-axis   (c) title   (d) legend\n3. What must every column heading in a data table include?  (a) a color   (b) a drawing   (c) nothing   (d) the name and the unit\n4. The data are 4, 6, and 8. What is the mean?  (a) 5   (b) 6   (c) 7   (d) 18\n5. What is missing in a graph that has no title?  (a) the data   (b) the points   (c) a label for the whole graph   (d) the grid\nFeatures: leaderboard, reward coins, and a replay button.', 1),
(32, 7, 'L', 'LESSONS', 'Lesson 7 – Organizing Data', 'Screen: \"Lesson 7 – Organizing Data\"\nInstructions: Swipe through the cards. Read or listen to each card, tap the highlighted words to see their meanings, then answer the 2-question Quick Check at the end.\nPanuto (Tagalog): I-swipe ang mga card. Basahin o pakinggan ang bawat card, pindutin ang mga naka-highlight na salita para makita ang kahulugan, at sagutin ang 2-tanong na Quick Check sa dulo.\nLayout: swipeable cards, each with an example table or graph that can be tapped to see labeled parts.\nLesson cards\nCard 1 – Why organize data? Raw data is hard to read; tables and graphs show patterns.\nCard 2 – Parts of a data table: title, column headings with units (e.g., Mass (g)), rows for trials, and an average column. Good vs. poor tables are compared side by side.\nCard 3 – Choosing the graph: bar graph (compare categories), line graph (change over time), pie graph (parts of a whole).\nCard 4 – Parts of a graph: title, x-axis (independent variable), y-axis (dependent variable), labels with units, equal scale, and plotted points. An animation builds a graph step by step.\nKey meanings / Mahahalagang kahulugan\n\nFeatures: read-aloud, glossary, and a Quick Check (2 questions; score is saved and does not block other steps).', 2),
(33, 7, 'A', 'ACTIVITIES', 'Graph It!', 'Screen: \"Graph It!\"\nInstructions: Do the four tasks. Choose the best graph for each situation, build the bar graph and the line graph, and fix the graph with mistakes. Every graph needs a title, axis labels, and units.\nPanuto (Tagalog): Gawin ang apat na gawain. Piliin ang pinakaangkop na grap para sa bawat sitwasyon, buuin ang bar graph at line graph, at ayusin ang grap na may mga mali. Bawat grap ay kailangang may pamagat, label ng aksis, at yunit.\nTask 1 – Choose the Graph: 5 situations (e.g., number of pupils per grade; temperature during the day; parts of a school day); the pupil selects bar, line, or pie.\nTask 2 – Build a Bar Graph: the pupil drags the bars to the correct heights using a given table of plant heights, then adds a title and axis labels.\nTask 3 – Build a Line Graph: the pupil taps the grid to plot points from a table (time vs. distance) and connects them.\nTask 4 – Fix the Graph: a graph with missing labels, an uneven scale, and no title is shown; the pupil taps and corrects each error.\nFeatures: snap-to-grid, instant feedback, hint button, a non-drag alternative, and coin rewards.', 3),
(34, 7, 'M', 'MEASURE', 'Data Table Builder', 'Screen: \"Data Table Builder\"\nInstructions: Choose measurements from your saved logs and put them in the table. Type a title, column headings, and units. Add an Average column and tap Calculate. Fix any warning before you continue.\nPanuto (Tagalog): Pumili ng mga sukat mula sa iyong mga naka-save na tala at ilagay ang mga ito sa talahanayan. Mag-type ng pamagat, mga heading ng kolum, at mga yunit. Magdagdag ng kolum na Average at pindutin ang Calculate. Ayusin ang anumang babala bago magpatuloy.\nLayout: a spreadsheet-like screen with an Add Row, Add Column, and Units button at the top. Rows are filled by the pupil using his or her saved results from the Measure logs of Sessions 2–5 (length, mass, volume, time, temperature).\nThe pupil selects the measurements to include and drags them into the table; he or she types the column headings and units.\nThe pupil adds an Average column; the app computes the average when \"Calculate\" is tapped.\nValidation: the app flags missing units, missing titles, and inconsistent units (e.g., cm mixed with m) and suggests a fix.\nFeatures: auto-save, undo/redo, and a preview button that shows the table the way it will appear in the Science Journal.', 4),
(35, 7, 'E', 'EXPERIMENT', 'Science Journal – Measuring and Comparing Plant Heights', 'Hands-on physical experiment: Measure five actual seedlings or small plants using a ruler. Place each plant on a flat surface and position the ruler vertically beside it. Measure from the base of the stem to its highest point and record the actual height in centimeters. Organize Plant A through Plant E in a data table and create a bar graph titled Comparison of Plant Heights. X-axis: Plant labels. Y-axis: Height (cm). Guide questions: Which plant is tallest? Which is shortest? Why is a data table useful? What can the bar graph show more clearly? How were the measurements checked? Conclusion: The data show that Plant ______ has the greatest height at ______ cm. The table and bar graph help me compare the plants because ______. Use actual plant measurements.', 5),
(36, 8, 'G', 'GAMES', 'Measure Master – Final Challenge', 'Screen: \"Measure Master – Final Challenge\" (boss-level game)\nInstructions: Travel to each island and defeat its Measurement Monster by answering questions and doing a short measuring task. Collect all 5 badges, then face the final boss.\nPanuto (Tagalog): Pumunta sa bawat isla at talunin ang Measurement Monster nito sa pamamagitan ng pagsagot sa mga tanong at paggawa ng maikling pagsukat. Kolektahin ang lahat ng 5 badge, pagkatapos ay harapin ang huling boss.\nPlacement: This game is played FIRST, as a warm-up and pre-test. No prior knowledge is needed; the app saves the pupil\'s starting score. After the EXPERIMENT step, a \"Play Again\" button lets the pupil replay it so the app can show a Before-and-After score comparison (growth meter).\nPaglalagay (Tagalog): Ang larong ito ay UNANG lalaruin bilang warm-up at pre-test. Hindi kailangan ng paunang kaalaman; sine-save ng app ang panimulang puntos ng mag-aaral. Pagkatapos ng EXPERIMENT, maaaring i-click ang \"Play Again\" para makita ang paghahambing ng puntos bago at pagkatapos (growth meter).\nLayout: a map with 5 islands (Length, Mass, Volume, Time & Temperature, Data). At each island, the pupil defeats a \"Measurement Monster\" by answering questions and doing a short measuring task. A final boss combines all topics. The pupil earns stars, collects all 5 badges, and receives a digital \"Measure Master\" certificate and a class leaderboard rank.\nBonus Quiz Round (5 questions, multiple choice, 10 seconds each)\nInstructions: Choose the letter of the correct answer. You have 10 seconds for each question.\nPanuto (Tagalog): Piliin ang titik ng tamang sagot. May 10 segundo ka sa bawat tanong.\n1. The variable that you change on purpose is the ___.  (a) dependent variable   (b) independent variable   (c) controlled variable   (d) constant\n2. Which tool and unit pair is correct?  (a) balance – mL   (b) ruler – kg   (c) stopwatch – s   (d) thermometer – cm\n3. Which statement is a testable hypothesis?  (a) If the string is longer, the swing takes more time   (b) Pendulums are pretty   (c) Time is gold   (d) I like pendulums\n4. After 3 trials (2.0 s, 2.2 s, 2.1 s), what is the mean?  (a) 6.3 s   (b) 2.2 s   (c) 2.1 s   (d) 2.0 s\n5. What is the best way to organize measurements taken over time?  (a) a table and a line graph   (b) a drawing   (c) one number   (d) no record\nFeatures: star rewards, 5 badges, a digital certificate, a class leaderboard, and a replay button.', 1),
(37, 8, 'L', 'LESSONS', 'Lesson 8 – Be a Young Scientist', 'Screen: \"Lesson 8 – Be a Young Scientist\"\nInstructions: Swipe through the flowchart. Read or listen to each card, tap the highlighted words to see their meanings, and answer the 3-question Quick Check at the end.\nPanuto (Tagalog): I-swipe ang flowchart. Basahin o pakinggan ang bawat card, pindutin ang mga naka-highlight na salita para makita ang kahulugan, at sagutin ang 3-tanong na Quick Check sa dulo.\nLayout: a flowchart lesson in which each step lights up as the pupil swipes: Ask a problem → Make a hypothesis → Identify variables → Plan the procedure → Measure and record → Organize and analyze → Conclude and share.\nLesson cards\nCard 1 – Problem and hypothesis (\"If ____, then ____\" with examples).\nCard 2 – Variables: independent (what we change), dependent (what we measure), and controlled (what we keep the same). Tap-to-sort example with a pendulum.\nCard 3 – Using standard units and the right tools (review of Sessions 1–5) with a mini table of quantity, unit, and tool.\nCard 4 – Recording and organizing data, repeating trials, computing the mean, and graphing (review of Sessions 6–7).\nCard 5 – Writing a conclusion using the Claim–Evidence–Reasoning frame.\nKey meanings / Mahahalagang kahulugan\n\nFeatures: read-aloud, glossary, and a Quick Check (3 questions; score is saved and does not block other steps).', 2),
(38, 8, 'A', 'ACTIVITIES', 'Plan Your Investigation', 'Screen: \"Plan Your Investigation\"\nInstructions: Complete the four planning tasks. Write the problem and hypothesis, sort the variables, choose the correct tools and units, and put the procedure steps in order. Earn the \"Plan complete\" stamp.\nPanuto (Tagalog): Tapusin ang apat na gawain sa pagpaplano. Isulat ang suliranin at hypothesis, pagbukud-bukurin ang mga baryabol, piliin ang tamang kasangkapan at yunit, at ayusin ang mga hakbang ng pamamaraan. Kunin ang \"Plan complete\" na selyo.\nLayout: a form with dropdowns, drag-and-drop boxes, and checklists.\nTask 1 – Write the problem and hypothesis using a sentence builder (\"If the length of the pendulum increases, then ______\").\nTask 2 – Sort the variables: drag \"length of string,\" \"time of 10 swings,\" and \"mass of bob/release angle\" into independent, dependent, and controlled.\nTask 3 – Materials checklist: choose the needed tools and units (ruler – cm, stopwatch – s, etc.), ignoring the wrong tools.\nTask 4 – Put the procedure steps in order using drag-and-drop (set the length, release, time 10 swings, record, repeat, compute the mean).\nFeatures: instant feedback, hints, a non-drag alternative, and a \"Plan complete\" stamp that opens the MEASURE step for this investigation.', 3);
-- --------------------------------------------------------

--
-- Table structure for table `glame_step_progress`
--

CREATE TABLE `glame_step_progress` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `session_id` tinyint(3) UNSIGNED NOT NULL,
  `step_code` enum('G','L','A','M','E') NOT NULL,
  `status` enum('not_started','in_progress','done') NOT NULL DEFAULT 'not_started',
  `best_score` decimal(7,2) DEFAULT NULL,
  `last_score` decimal(7,2) DEFAULT NULL,
  `attempts` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `completed_at` datetime DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `glame_step_progress`
--

-- --------------------------------------------------------

--
-- Table structure for table `glame_student_data_tables`
--

CREATE TABLE `glame_student_data_tables` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `session_id` tinyint(3) UNSIGNED NOT NULL DEFAULT 7,
  `table_title` varchar(180) NOT NULL,
  `column1_heading` varchar(120) NOT NULL,
  `column2_heading` varchar(120) NOT NULL,
  `unit` varchar(20) NOT NULL,
  `rows_json` longtext NOT NULL,
  `average_value` decimal(14,4) DEFAULT NULL,
  `source_sessions_json` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `glame_student_settings`
--

CREATE TABLE `glame_student_settings` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `language` enum('en','fil') NOT NULL DEFAULT 'en',
  `text_size` enum('100','125','150') NOT NULL DEFAULT '100',
  `read_aloud` tinyint(1) NOT NULL DEFAULT 1,
  `reduced_motion` tinyint(1) NOT NULL DEFAULT 0,
  `relaxed_timer` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `glame_teacher_game_weeks`
--

CREATE TABLE `glame_teacher_game_weeks` (
  `teacher_id` int(10) UNSIGNED NOT NULL,
  `week_number` tinyint(3) UNSIGNED NOT NULL,
  `is_open` tinyint(1) NOT NULL DEFAULT 0,
  `updated_by` int(10) UNSIGNED DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `glame_teacher_game_weeks`
--

-- --------------------------------------------------------

--
-- Table structure for table `glame_teacher_investigations`
--

CREATE TABLE `glame_teacher_investigations` (
  `teacher_id` int(10) UNSIGNED NOT NULL,
  `investigation_key` varchar(40) NOT NULL,
  `is_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `glame_teacher_investigations`
--

-- --------------------------------------------------------

--
-- Table structure for table `glame_teacher_sessions`
--

CREATE TABLE `glame_teacher_sessions` (
  `teacher_id` int(10) UNSIGNED NOT NULL,
  `session_number` tinyint(3) UNSIGNED NOT NULL,
  `is_unlocked` tinyint(1) NOT NULL DEFAULT 0,
  `updated_by` int(10) UNSIGNED DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `glame_teacher_sessions`
--

-- --------------------------------------------------------

--
-- Table structure for table `lessons`
--

CREATE TABLE `lessons` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `content` longtext DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `difficulty` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `teacher_id` int(11) DEFAULT NULL,
  `published` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lessons`
--

-- --------------------------------------------------------

--
-- Table structure for table `lesson_progress`
--

CREATE TABLE `lesson_progress` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `lesson_id` int(10) UNSIGNED NOT NULL,
  `completed` tinyint(1) NOT NULL DEFAULT 0,
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `password_reset_tokens`
--

-- --------------------------------------------------------

--
-- Table structure for table `student_badges`
--

CREATE TABLE `student_badges` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `student_id` int(10) UNSIGNED DEFAULT NULL,
  `badge_id` int(10) UNSIGNED NOT NULL,
  `unlocked_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student_badges`
--

-- --------------------------------------------------------

--
-- Table structure for table `student_progress`
--

CREATE TABLE `student_progress` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `overall_progress` decimal(5,2) NOT NULL DEFAULT 0.00,
  `length_progress` decimal(5,2) NOT NULL DEFAULT 0.00,
  `mass_progress` decimal(5,2) NOT NULL DEFAULT 0.00,
  `volume_progress` decimal(5,2) NOT NULL DEFAULT 0.00,
  `temperature_progress` decimal(5,2) NOT NULL DEFAULT 0.00,
  `time_progress` decimal(5,2) NOT NULL DEFAULT 0.00,
  `angle_progress` decimal(5,2) NOT NULL DEFAULT 0.00,
  `standard_units_progress` decimal(5,2) NOT NULL DEFAULT 0.00,
  `measuring_tools_progress` decimal(5,2) NOT NULL DEFAULT 0.00,
  `accurate_measurement_progress` decimal(5,2) NOT NULL DEFAULT 0.00,
  `data_organization_progress` decimal(5,2) NOT NULL DEFAULT 0.00,
  `games_completed` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `games_total` int(10) UNSIGNED NOT NULL DEFAULT 8,
  `quiz_high_score` decimal(6,2) NOT NULL DEFAULT 0.00,
  `quiz_total` int(10) UNSIGNED NOT NULL DEFAULT 10,
  `investigation_completed` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `investigations_completed` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `total_points` int(11) NOT NULL DEFAULT 0,
  `recent_activity` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student_progress`
--

-- --------------------------------------------------------

--
-- Table structure for table `teacher_activities`
--

CREATE TABLE `teacher_activities` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `teacher_id` int(10) UNSIGNED NOT NULL,
  `session_id` tinyint(3) UNSIGNED DEFAULT NULL,
  `title` varchar(180) NOT NULL,
  `description` text DEFAULT NULL,
  `category` varchar(100) NOT NULL DEFAULT 'General',
  `difficulty` varchar(50) NOT NULL DEFAULT 'Easy',
  `icon` varchar(50) NOT NULL DEFAULT 'book-open',
  `questions_json` longtext NOT NULL,
  `time_limit_minutes` int(10) UNSIGNED NOT NULL DEFAULT 30,
  `is_published` tinyint(1) NOT NULL DEFAULT 0,
  `is_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `teacher_activities`
--

-- --------------------------------------------------------

--
-- Table structure for table `teacher_classroom_codes`
--

CREATE TABLE `teacher_classroom_codes` (
  `teacher_id` int(10) UNSIGNED NOT NULL,
  `code` varchar(24) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `teacher_classroom_codes`
--

-- --------------------------------------------------------

--
-- Table structure for table `teacher_invitation_codes`
--

CREATE TABLE `teacher_invitation_codes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code_hash` char(64) NOT NULL,
  `school_name` varchar(180) DEFAULT NULL,
  `created_by` int(10) UNSIGNED NOT NULL,
  `redeemed_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `expires_at` datetime DEFAULT NULL,
  `used_at` datetime DEFAULT NULL,
  `revoked_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `teacher_invitation_codes`
--

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(190) DEFAULT NULL,
  `username` varchar(190) NOT NULL,
  `school_name` varchar(180) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('student','teacher','admin') NOT NULL DEFAULT 'student',
  `teacher_id` int(10) UNSIGNED DEFAULT NULL,
  `grade_level` varchar(40) DEFAULT NULL,
  `section` varchar(80) DEFAULT NULL,
  `account_status` enum('active','disabled') NOT NULL DEFAULT 'active',
  `phone` varchar(20) DEFAULT NULL,
  `birthdate` date DEFAULT NULL,
  `gender` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `profile_pic` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `teacher_pin_hash` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_progress`
--
ALTER TABLE `activity_progress`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_activity_user` (`user_id`),
  ADD KEY `idx_activity_type` (`activity_type`),
  ADD KEY `idx_activity_completed` (`completed_at`);

--
-- Indexes for table `badges`
--
ALTER TABLE `badges`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_badges_name` (`name`);

--
-- Indexes for table `game_week_settings`
--
ALTER TABLE `game_week_settings`
  ADD PRIMARY KEY (`week_number`);

--
-- Indexes for table `glame_activity_attempts`
--
ALTER TABLE `glame_activity_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_activity_attempt_user` (`user_id`,`session_id`),
  ADD KEY `fk_activity_attempt_session` (`session_id`);

--
-- Indexes for table `glame_coins`
--
ALTER TABLE `glame_coins`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_coins_user` (`user_id`),
  ADD KEY `fk_coins_session` (`session_id`);

--
-- Indexes for table `glame_game_attempts`
--
ALTER TABLE `glame_game_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_game_attempt_user_session` (`user_id`,`session_id`,`attempt_type`),
  ADD KEY `fk_game_attempt_session` (`session_id`);

--
-- Indexes for table `glame_investigation_submissions`
--
ALTER TABLE `glame_investigation_submissions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_teacher_submissions` (`teacher_id`,`submitted_at`),
  ADD KEY `idx_user_submissions` (`user_id`,`submitted_at`);

--
-- Indexes for table `glame_journals`
--
ALTER TABLE `glame_journals`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_journal_user_session` (`user_id`,`session_id`),
  ADD KEY `fk_journal_session` (`session_id`);

--
-- Indexes for table `glame_measurement_logs`
--
ALTER TABLE `glame_measurement_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_measure_user_session` (`user_id`,`session_id`),
  ADD KEY `idx_measure_time` (`measured_at`),
  ADD KEY `fk_measure_session` (`session_id`);

--
-- Indexes for table `glame_quickcheck_attempts`
--
ALTER TABLE `glame_quickcheck_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_quickcheck_user_session` (`user_id`,`session_id`),
  ADD KEY `fk_quickcheck_session` (`session_id`);

--
-- Indexes for table `glame_sessions`
--
ALTER TABLE `glame_sessions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `glame_session_steps`
--
ALTER TABLE `glame_session_steps`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `glame_step_progress`
--
ALTER TABLE `glame_step_progress`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_user_session_step` (`user_id`,`session_id`,`step_code`),
  ADD KEY `fk_step_progress_session` (`session_id`);

--
-- Indexes for table `glame_student_data_tables`
--
ALTER TABLE `glame_student_data_tables`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_data_table_user_session` (`user_id`,`session_id`),
  ADD KEY `idx_data_table_created` (`created_at`);

--
-- Indexes for table `glame_student_settings`
--
ALTER TABLE `glame_student_settings`
  ADD PRIMARY KEY (`user_id`);

--
-- Indexes for table `glame_teacher_game_weeks`
--
ALTER TABLE `glame_teacher_game_weeks`
  ADD PRIMARY KEY (`teacher_id`,`week_number`);

--
-- Indexes for table `glame_teacher_investigations`
--
ALTER TABLE `glame_teacher_investigations`
  ADD PRIMARY KEY (`teacher_id`,`investigation_key`);

--
-- Indexes for table `glame_teacher_sessions`
--
ALTER TABLE `glame_teacher_sessions`
  ADD PRIMARY KEY (`teacher_id`,`session_number`),
  ADD KEY `idx_glame_session_status` (`teacher_id`,`is_unlocked`);

--
-- Indexes for table `lesson_progress`
--
ALTER TABLE `lesson_progress`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_lesson_progress_user_lesson` (`user_id`,`lesson_id`),
  ADD KEY `idx_lesson_progress_lesson` (`lesson_id`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_token_hash` (`token_hash`),
  ADD KEY `idx_user_id` (`user_id`);

--
-- Indexes for table `student_badges`
--
ALTER TABLE `student_badges`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_student_badge_user` (`user_id`,`badge_id`),
  ADD UNIQUE KEY `uq_student_badge_student` (`student_id`,`badge_id`),
  ADD KEY `idx_student_badges_badge` (`badge_id`);

--
-- Indexes for table `student_progress`
--
ALTER TABLE `student_progress`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_student_progress_user` (`user_id`);

--
-- Indexes for table `teacher_activities`
--
ALTER TABLE `teacher_activities`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_teacher_activities_teacher` (`teacher_id`),
  ADD KEY `idx_teacher_activities_visibility` (`teacher_id`,`is_published`,`is_enabled`);

--
-- Indexes for table `teacher_classroom_codes`
--
ALTER TABLE `teacher_classroom_codes`
  ADD PRIMARY KEY (`teacher_id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_email` (`email`),
  ADD UNIQUE KEY `uq_users_username` (`username`),
  ADD KEY `idx_users_role` (`role`),
  ADD KEY `idx_users_teacher_role` (`teacher_id`,`role`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_progress`
--
ALTER TABLE `activity_progress`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- AUTO_INCREMENT for table `glame_activity_attempts`
--
ALTER TABLE `glame_activity_attempts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `glame_coins`
--
ALTER TABLE `glame_coins`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `glame_game_attempts`
--
ALTER TABLE `glame_game_attempts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `glame_investigation_submissions`
--
ALTER TABLE `glame_investigation_submissions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `glame_journals`
--
ALTER TABLE `glame_journals`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `glame_measurement_logs`
--
ALTER TABLE `glame_measurement_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `glame_quickcheck_attempts`
--
ALTER TABLE `glame_quickcheck_attempts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `glame_step_progress`
--
ALTER TABLE `glame_step_progress`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `glame_student_data_tables`
--
ALTER TABLE `glame_student_data_tables`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `lesson_progress`
--
ALTER TABLE `lesson_progress`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `student_badges`
--
ALTER TABLE `student_badges`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `student_progress`
--
ALTER TABLE `student_progress`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `teacher_activities`
--
ALTER TABLE `teacher_activities`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9009;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD CONSTRAINT `fk_password_reset_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_teacher_owner` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
