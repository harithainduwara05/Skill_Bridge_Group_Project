-- MySQL dump 10.13  Distrib 8.0.46, for Win64 (x86_64)
--
-- Host: localhost    Database: skillbridge_db
-- ------------------------------------------------------
-- Server version	8.0.45

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `admin`
--

DROP TABLE IF EXISTS `admin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `admin` (
  `Name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `Email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `profile_image` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `contactNumber` varchar(15) COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`Email`),
  CONSTRAINT `admin_ibfk_1` FOREIGN KEY (`Email`) REFERENCES `user` (`Email`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admin`
--

LOCK TABLES `admin` WRITE;
/*!40000 ALTER TABLE `admin` DISABLE KEYS */;
INSERT INTO `admin` VALUES ('Sarath Kumara','admin.sarath@skillbridge.lk','admin_default.png','0779876543'),('AdminHI','skillbridge62@gmail.com','admin_1787125323_6a855e4b16fe8.jpeg','0771234560');
/*!40000 ALTER TABLE `admin` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `certificates`
--

DROP TABLE IF EXISTS `certificates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `certificates` (
  `certificate_id` int NOT NULL AUTO_INCREMENT,
  `Email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `certificate_name` varchar(150) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `issuer` varchar(150) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `certificate_file` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `issue_date` date DEFAULT NULL,
  `expiration_date` date DEFAULT NULL,
  `credential_id` varchar(150) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `credential_url` varchar(500) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`certificate_id`),
  KEY `Email` (`Email`),
  CONSTRAINT `certificates_ibfk_1` FOREIGN KEY (`Email`) REFERENCES `student` (`Email`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `certificates`
--

LOCK TABLES `certificates` WRITE;
/*!40000 ALTER TABLE `certificates` DISABLE KEYS */;
INSERT INTO `certificates` VALUES (1,'2024is078@stu.ucsc.cmb.ac.lk','Google AI Essentials','Google','Assets/Images/Student/Certificate/Google AI Essentials Specialization.pdf','2026-10-02',NULL,'02E3X2DDF5G9','https://www.coursera.org/account/accomplishments/specialization/02E3X2DDF5G9','2026-11-02 09:30:00');
/*!40000 ALTER TABLE `certificates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `company`
--

DROP TABLE IF EXISTS `company`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `company` (
  `Email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `Name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `companytype` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `contactPersonName` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `contactNumber` varchar(17) COLLATE utf8mb4_general_ci NOT NULL,
  `website` varchar(200) COLLATE utf8mb4_general_ci NOT NULL,
  `location` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `Status` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Unverified',
  `profile_img` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`Email`),
  CONSTRAINT `company_ibfk_1` FOREIGN KEY (`Email`) REFERENCES `user` (`Email`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `company`
--

LOCK TABLES `company` WRITE;
/*!40000 ALTER TABLE `company` DISABLE KEYS */;
INSERT INTO `company` VALUES ('careers@virtusa.com','Virtusa Sri Lanka','IT Consulting & Services','Rohan Silva','0112498000','www.virtusa.com','Orion City, Colombo 09','Verify','virtusa_logo.png'),('hr@company.com','HR Solutions Pvt Ltd','IT & Software Services','Nadeeka Munasingha','0772343234','www.hrsolutions.lk','Colombo 07, Sri Lanka','Verify','company_1788438171_6a99669b20531.jpeg'),('recruitment@wso2.com','WSO2 Lanka (Pvt) Ltd','Software & Middleware','Ayesh Perera','0112145345','www.wso2.com','Bauddhaloka Mawatha, Colombo 04','Verify','wso2_logo.png'),('talent@ifs.com','IFS R&D International','Enterprise Software','Chamari Senanayake','0112364400','www.ifs.com','Orion City, Colombo 09','Verify','ifs_logo.png');
/*!40000 ALTER TABLE `company` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `complain`
--

DROP TABLE IF EXISTS `complain`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `complain` (
  `id` int NOT NULL AUTO_INCREMENT,
  `email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `title` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `category` varchar(50) COLLATE utf8mb4_general_ci DEFAULT 'Technical',
  `discription` text COLLATE utf8mb4_general_ci NOT NULL,
  `priority` enum('LOW','MEDIUM','HIGH','URGENT') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'MEDIUM',
  `status` enum('PENDING','IN_REVIEW','DISMISSED','RESOLVED') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'PENDING',
  `resolution_notes` text COLLATE utf8mb4_general_ci,
  `create_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `update_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `email` (`email`),
  CONSTRAINT `complain_ibfk_1` FOREIGN KEY (`email`) REFERENCES `user` (`Email`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `complain`
--

LOCK TABLES `complain` WRITE;
/*!40000 ALTER TABLE `complain` DISABLE KEYS */;
INSERT INTO `complain` VALUES (1,'2024is058@stu.ucsc.cmb.ac.lk','Issue with certificate upload','Technical','Uploaded certificate PDF file size exceeds 5MB and produces an error without clear instructions.','MEDIUM','DISMISSED','Resolved by Administrator via Quick Action.','2026-08-22 04:45:00','2026-09-26 18:45:43'),(2,'hr@company.com','Internship deadline display timezone bug','Technical','The internship post deadline date displays in UTC instead of Sri Lanka Standard Time (+05:30).','HIGH','DISMISSED','Resolved by Administrator via Quick Action.','2026-08-25 04:00:00','2026-09-26 18:45:34'),(3,'2024is001@stu.ucsc.cmb.ac.lk','Profile image avatar caching','Technical','Updated profile picture did not immediately reflect on dashboard until browser cache was cleared.','HIGH','RESOLVED','Resolved by Administrator via Quick Action.','2026-08-28 11:15:00','2026-09-26 18:46:35'),(4,'careers@virtusa.com','Applicant notification delay','Organization','Instant notification email for incoming student applications was delayed by 30 minutes during peak hours.','HIGH','IN_REVIEW','Resolved by Administrator via Quick Action.','2026-08-29 05:40:00','2026-09-26 19:29:26'),(5,'2024is015@stu.ucsc.cmb.ac.lk','Team chat attachment limits','Technical','Students are unable to send design preview attachments larger than 2MB in student project chat.','MEDIUM','DISMISSED','Resolved by Administrator via Quick Action.','2026-09-01 08:50:00','2026-09-26 18:45:36'),(6,'2024is032@stu.ucsc.cmb.ac.lk','Unable to upload internship application document','Technical','When attempting to submit a CV for the Cloud Engineering internship, the upload component fails after 30 seconds with network timeout.','HIGH','RESOLVED','Dismissed by Administrator as non-actionable.','2026-09-18 04:50:00','2026-09-26 18:46:14'),(7,'foss@sliit.lk','Inaccurate project duration specified by mentor','Organization','The project duration listed on the platform was 3 months, but partner company modified milestone schedule to 6 months without prior discussion.','MEDIUM','DISMISSED','Resolved by Administrator via Quick Action.','2026-09-19 08:45:00','2026-09-26 16:12:39'),(8,'2024is044@stu.ucsc.cmb.ac.lk','Discrepancy in student evaluation score','Academic','Academic evaluation report submitted by external supervisor shows missing rubric breakdown for sprint 3.','LOW','DISMISSED',NULL,'2026-09-15 02:30:00','2026-09-26 18:45:40'),(9,'2024is078@stu.ucsc.cmb.ac.lk','Password reset verification email not received','Technical','Password reset link sent to official university student inbox does not arrive within the 15-minute token expiry window.','HIGH','IN_REVIEW','Resolved by Administrator via Quick Action.','2026-09-22 06:00:00','2026-09-26 18:46:08'),(10,'recruitment@wso2.com','Company profile picture upload failing','Technical','Company brand logo in PNG format fails with validation error even though dimensions are 400x400.','LOW','DISMISSED','Resolved by Administrator via Quick Action.','2026-09-23 04:10:00','2026-09-26 18:45:46'),(11,'talent@ifs.com','Applicant absent for scheduled technical interview','User Conduct','Applicant confirmed slot for interview on Friday 3:00 PM but failed to join the video session without notice.','MEDIUM','DISMISSED','Resolved by Administrator via Quick Action.','2026-09-24 10:30:00','2026-09-25 16:27:09'),(12,'harithainduwara05@gmail.com','Project milestone review overdue by supervisor','Project & Milestones','Final deliverable for AI Research Project was submitted 14 days ago and supervisor review is pending past SLA deadline.','HIGH','DISMISSED','Duplicate submission resolved in ticket CMP-0005','2026-09-25 03:00:00','2026-09-26 19:22:29');
/*!40000 ALTER TABLE `complain` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contact_messages`
--

DROP TABLE IF EXISTS `contact_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `contact_messages` (
  `id` int NOT NULL AUTO_INCREMENT,
  `full_name` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `subject` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `message` text COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contact_messages`
--

LOCK TABLES `contact_messages` WRITE;
/*!40000 ALTER TABLE `contact_messages` DISABLE KEYS */;
INSERT INTO `contact_messages` VALUES (1,'Kavinda Jayasundara','kavinda.j@gmail.com','Partnership Inquiry for University Hackathon','Hello SkillBridge team, We would like to collaborate with SkillBridge for our upcoming annual university hackathon. Please get in touch with us.','2026-08-21 03:42:00'),(2,'Ayesha Ranatunga','ayesha.r@outlook.com','Question about student verification process','Hi team, how long does it take for a newly registered student institutional email to be verified by campus admin?','2026-08-24 10:10:00'),(3,'Supun Madushanka','supun.m@techcorp.lk','Employer Onboarding assistance needed','We are interested in listing multiple software engineering internship slots on your portal. Kindly send the employer handbook and terms.','2026-08-27 12:35:00'),(4,'Chamika Dissanaike','chamika.d@gmail.com','Feedback on SkillBridge platform UI','The dark mode and responsive layout on the dashboard are fantastic! Great job on the user experience.','2026-09-02 06:00:00'),(5,'Haritha Induwara','harithainduwara05@gmail.com','Registration Problem','sdfsjdfsgd','2026-09-25 05:44:37');
/*!40000 ALTER TABLE `contact_messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `degrees`
--

DROP TABLE IF EXISTS `degrees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `degrees` (
  `degree_id` int NOT NULL AUTO_INCREMENT,
  `domain` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `degree_name` varchar(150) COLLATE utf8mb4_general_ci NOT NULL,
  `total_years` tinyint NOT NULL DEFAULT '4',
  PRIMARY KEY (`degree_id`),
  UNIQUE KEY `uq_degree_domain` (`domain`,`degree_name`),
  KEY `idx_degrees_domain` (`domain`),
  CONSTRAINT `fk_degrees_faculty` FOREIGN KEY (`domain`) REFERENCES `university_faculties` (`domain`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `degrees`
--

LOCK TABLES `degrees` WRITE;
/*!40000 ALTER TABLE `degrees` DISABLE KEYS */;
INSERT INTO `degrees` VALUES (1,'stu.ucsc.cmb.ac.lk','B.Sc. in Computer Science',3),(2,'stu.ucsc.cmb.ac.lk','B.Sc. in Software Engineering',4),(3,'stu.ucsc.cmb.ac.lk','B.Sc. in Information Systems',3),(4,'sliit.lk','B.Sc. in Information Systems',4),(5,'itfac.mrt.ac.lk','B.Sc. in Information Technology',4);
/*!40000 ALTER TABLE `degrees` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `feedback_improvements`
--

DROP TABLE IF EXISTS `feedback_improvements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `feedback_improvements` (
  `feedback_id` int NOT NULL,
  `area` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`feedback_id`,`area`),
  CONSTRAINT `fk_fi_feedback` FOREIGN KEY (`feedback_id`) REFERENCES `project_feedback` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `feedback_improvements`
--

LOCK TABLES `feedback_improvements` WRITE;
/*!40000 ALTER TABLE `feedback_improvements` DISABLE KEYS */;
INSERT INTO `feedback_improvements` VALUES (1,'Automated testing'),(2,'Communication'),(2,'Progress updates'),(3,'Documentation');
/*!40000 ALTER TABLE `feedback_improvements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `internship_applications`
--

DROP TABLE IF EXISTS `internship_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `internship_applications` (
  `application_id` int NOT NULL AUTO_INCREMENT,
  `Email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `internship_id` int NOT NULL,
  `application_title` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `cover_note` text COLLATE utf8mb4_general_ci,
  `relevant_experience` text COLLATE utf8mb4_general_ci,
  `selection_rationale` text COLLATE utf8mb4_general_ci,
  `resume_file` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status` varchar(50) COLLATE utf8mb4_general_ci DEFAULT 'Pending',
  `applied_date` date DEFAULT (curdate()),
  `disqualification_reason` text COLLATE utf8mb4_general_ci,
  PRIMARY KEY (`application_id`),
  KEY `Email` (`Email`),
  KEY `internship_id` (`internship_id`),
  CONSTRAINT `internship_applications_ibfk_1` FOREIGN KEY (`Email`) REFERENCES `student` (`Email`) ON DELETE CASCADE,
  CONSTRAINT `internship_applications_ibfk_2` FOREIGN KEY (`internship_id`) REFERENCES `internships` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `internship_applications`
--

LOCK TABLES `internship_applications` WRITE;
/*!40000 ALTER TABLE `internship_applications` DISABLE KEYS */;
INSERT INTO `internship_applications` VALUES (1,'2024is058@stu.ucsc.cmb.ac.lk',1,NULL,NULL,NULL,NULL,NULL,'Shortlisted','2026-08-25',NULL),(2,'2024is058@stu.ucsc.cmb.ac.lk',3,NULL,NULL,NULL,NULL,NULL,'Under Review','2026-08-28',NULL),(3,'2024is001@stu.ucsc.cmb.ac.lk',2,NULL,NULL,NULL,NULL,NULL,'Accepted','2026-08-22',NULL),(4,'2024is001@stu.ucsc.cmb.ac.lk',6,NULL,NULL,NULL,NULL,NULL,'Shortlisted','2026-08-26',NULL),(5,'2024is015@stu.ucsc.cmb.ac.lk',1,NULL,NULL,NULL,NULL,NULL,'Accepted','2026-08-20',NULL),(6,'2024is032@stu.ucsc.cmb.ac.lk',4,NULL,NULL,NULL,NULL,NULL,'Pending','2026-09-01',NULL),(7,'2024is044@stu.ucsc.cmb.ac.lk',5,NULL,NULL,NULL,NULL,NULL,'Under Review','2026-08-30',NULL);
/*!40000 ALTER TABLE `internship_applications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `internship_industries`
--

DROP TABLE IF EXISTS `internship_industries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `internship_industries` (
  `industry_id` smallint unsigned NOT NULL AUTO_INCREMENT,
  `industry_name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`industry_id`),
  UNIQUE KEY `uq_internship_industry_name` (`industry_name`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `internship_industries`
--

LOCK TABLES `internship_industries` WRITE;
/*!40000 ALTER TABLE `internship_industries` DISABLE KEYS */;
INSERT INTO `internship_industries` VALUES (5,'Enterprise Software'),(3,'IT Consulting'),(1,'IT Services'),(6,'IT Solutions'),(4,'Software & Middleware'),(2,'Software Development');
/*!40000 ALTER TABLE `internship_industries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `internship_interviews`
--

DROP TABLE IF EXISTS `internship_interviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `internship_interviews` (
  `interview_id` int NOT NULL AUTO_INCREMENT,
  `application_id` int NOT NULL,
  `interview_date` date DEFAULT NULL,
  `interview_time` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `interview_type` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `interview_link` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `interview_notes` text COLLATE utf8mb4_general_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `hire_start_date` date DEFAULT NULL,
  `hire_stipend` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `hire_note` text COLLATE utf8mb4_general_ci,
  `disqualification_category` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `disqualification_feedback` text COLLATE utf8mb4_general_ci,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`interview_id`),
  UNIQUE KEY `uq_interview_application` (`application_id`),
  KEY `idx_internship_interviews_application` (`application_id`),
  CONSTRAINT `fk_internship_interviews_application` FOREIGN KEY (`application_id`) REFERENCES `internship_applications` (`application_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `internship_interviews`
--

LOCK TABLES `internship_interviews` WRITE;
/*!40000 ALTER TABLE `internship_interviews` DISABLE KEYS */;
INSERT INTO `internship_interviews` VALUES (1,3,'2026-10-24','10:30 AM - 11:30 AM','Technical Interview (Google Meet)','https://meet.google.com/xyz-abcd-qrs','Focus on Node.js, PostgreSQL, and Docker containerization.','2026-08-23 09:00:00',NULL,NULL,NULL,NULL,NULL,'2026-12-06 17:47:14'),(2,5,'2026-10-25','02:00 PM - 02:45 PM','Video Interview (Google Meet / Zoom)','https://meet.google.com/uvw-efgh-ijk','Portfolio walkthrough: Figma design tokens and design systems.','2026-08-21 11:15:00',NULL,NULL,NULL,NULL,NULL,'2026-12-06 17:47:14');
/*!40000 ALTER TABLE `internship_interviews` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `internship_moderation_logs`
--

DROP TABLE IF EXISTS `internship_moderation_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `internship_moderation_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `internship_id` int NOT NULL,
  `admin_email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `admin_reason` text COLLATE utf8mb4_general_ci NOT NULL,
  `reactivation_status` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status` enum('Suspended','Active','Terminated') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Suspended',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `resolved_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_iml_internship` (`internship_id`),
  KEY `idx_iml_admin` (`admin_email`),
  CONSTRAINT `fk_iml_admin` FOREIGN KEY (`admin_email`) REFERENCES `admin` (`Email`) ON DELETE CASCADE,
  CONSTRAINT `fk_iml_internship` FOREIGN KEY (`internship_id`) REFERENCES `internships` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `internship_moderation_logs`
--

LOCK TABLES `internship_moderation_logs` WRITE;
/*!40000 ALTER TABLE `internship_moderation_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `internship_moderation_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `internship_tech_tag_map`
--

DROP TABLE IF EXISTS `internship_tech_tag_map`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `internship_tech_tag_map` (
  `internship_id` int NOT NULL,
  `tag_id` int unsigned NOT NULL,
  PRIMARY KEY (`internship_id`,`tag_id`),
  KEY `idx_internship_tag_map_tag` (`tag_id`),
  CONSTRAINT `fk_internship_tag_map_internship` FOREIGN KEY (`internship_id`) REFERENCES `internships` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_internship_tag_map_tag` FOREIGN KEY (`tag_id`) REFERENCES `internship_tech_tags` (`tag_id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `internship_tech_tag_map`
--

LOCK TABLES `internship_tech_tag_map` WRITE;
/*!40000 ALTER TABLE `internship_tech_tag_map` DISABLE KEYS */;
INSERT INTO `internship_tech_tag_map` VALUES (1,1),(1,2),(1,3),(2,4),(2,5),(2,6),(3,7),(3,8),(3,9),(3,10),(4,11),(4,12),(4,13),(5,14),(5,15),(5,16),(5,17),(6,18),(6,19),(6,20),(6,21);
/*!40000 ALTER TABLE `internship_tech_tag_map` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `internship_tech_tags`
--

DROP TABLE IF EXISTS `internship_tech_tags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `internship_tech_tags` (
  `tag_id` int unsigned NOT NULL AUTO_INCREMENT,
  `tag_name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`tag_id`),
  UNIQUE KEY `uq_internship_tag_name` (`tag_name`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `internship_tech_tags`
--

LOCK TABLES `internship_tech_tags` WRITE;
/*!40000 ALTER TABLE `internship_tech_tags` DISABLE KEYS */;
INSERT INTO `internship_tech_tags` VALUES (16,'.NET Core'),(2,'Adobe XD'),(14,'Angular'),(10,'AWS'),(11,'Ballerina'),(15,'C#'),(3,'CSS'),(19,'Dart'),(6,'Docker'),(1,'Figma'),(20,'Firebase'),(18,'Flutter'),(7,'Java'),(13,'Kubernetes'),(12,'Microservices'),(4,'Node.js'),(17,'Oracle'),(5,'PostgreSQL'),(9,'React'),(21,'REST APIs'),(8,'Spring Boot');
/*!40000 ALTER TABLE `internship_tech_tags` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `internships`
--

DROP TABLE IF EXISTS `internships`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `internships` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `company_email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `industry_id` smallint unsigned DEFAULT NULL,
  `logo_text` varchar(10) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `logo_style` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `duration_value` smallint unsigned DEFAULT NULL,
  `duration_unit` enum('day','week','month','year') COLLATE utf8mb4_general_ci DEFAULT 'month',
  `deadline_date` date DEFAULT NULL,
  `description` text COLLATE utf8mb4_general_ci,
  `cover_image` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `academic_year` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `experience_level` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `vacancies` int DEFAULT NULL,
  `internship_type` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `work_mode` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `location` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `paid_status` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `stipend` decimal(10,2) DEFAULT NULL,
  `responsibilities` text COLLATE utf8mb4_general_ci,
  `benefits` text COLLATE utf8mb4_general_ci,
  `supporting_document` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` varchar(50) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Active',
  PRIMARY KEY (`id`),
  KEY `fk_internships_company_email` (`company_email`),
  KEY `fk_internships_industry` (`industry_id`),
  CONSTRAINT `fk_internships_company_email` FOREIGN KEY (`company_email`) REFERENCES `company` (`Email`) ON UPDATE CASCADE,
  CONSTRAINT `fk_internships_industry` FOREIGN KEY (`industry_id`) REFERENCES `internship_industries` (`industry_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `internships`
--

LOCK TABLES `internships` WRITE;
/*!40000 ALTER TABLE `internships` DISABLE KEYS */;
INSERT INTO `internships` VALUES (1,'UI/UX Designer Intern','hr@company.com',1,'TF','background: #e0e7ff; color: #4338ca;',6,'month','2026-11-15',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-08-20 04:00:00','Active'),(2,'Backend Developer Intern','hr@company.com',2,'GR','background: #dbeafe; color: #1e40af;',3,'month','2026-10-20',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-08-20 04:00:00','Active'),(3,'Associate Software Engineer Intern','careers@virtusa.com',3,'VIR','background: #fee2e2; color: #b91c1c;',6,'month','2026-12-01',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-08-20 04:00:00','Active'),(4,'Cloud Integration Intern','recruitment@wso2.com',4,'WSO2','background: #ffedd5; color: #c2410c;',6,'month','2026-11-30',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-08-20 04:00:00','Active'),(5,'Full-Stack Developer Intern','talent@ifs.com',5,'IFS','background: #f3e8ff; color: #7e22ce;',6,'month','2026-12-15',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-08-20 04:00:00','Active'),(6,'Mobile Application Developer Intern','hr@company.com',6,'HR','background: #dcfce7; color: #15803d;',3,'month','2026-10-31',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-08-20 04:00:00','Active');
/*!40000 ALTER TABLE `internships` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `master_skills`
--

DROP TABLE IF EXISTS `master_skills`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `master_skills` (
  `skill_id` int NOT NULL AUTO_INCREMENT,
  `category_id` int DEFAULT NULL,
  `skill_name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`skill_id`),
  UNIQUE KEY `uq_master_skill_name` (`skill_name`),
  KEY `idx_master_skills_category` (`category_id`),
  CONSTRAINT `fk_ms_category` FOREIGN KEY (`category_id`) REFERENCES `skill_categories` (`category_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `master_skills`
--

LOCK TABLES `master_skills` WRITE;
/*!40000 ALTER TABLE `master_skills` DISABLE KEYS */;
INSERT INTO `master_skills` VALUES (1,1,'React'),(2,2,'PHP'),(3,3,'MySQL'),(4,4,'Docker'),(5,5,'Python'),(6,6,'Flutter'),(7,7,'PyTorch'),(8,8,'Figma'),(9,8,'UI/UX Research'),(10,1,'CSS / Sass'),(11,4,'Network Security'),(12,4,'Linux System Administration'),(13,4,'Kubernetes'),(14,2,'Java'),(15,4,'Firebase'),(16,6,'Kotlin'),(17,1,'JavaScript'),(18,1,'Tailwind CSS'),(19,2,'Node.js');
/*!40000 ALTER TABLE `master_skills` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `notification_id` int NOT NULL AUTO_INCREMENT,
  `Email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `title` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `message` text COLLATE utf8mb4_general_ci,
  `type` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_general_ci DEFAULT 'Unread',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`notification_id`),
  KEY `Email` (`Email`),
  CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`Email`) REFERENCES `user` (`Email`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=102 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES (1,'2024is078@stu.ucsc.cmb.ac.lk','Application Shortlisted','Congratulations! Your application for UI/UX Designer Intern has been shortlisted.','application','Read','2026-08-26 04:30:00'),(2,'2024is078@stu.ucsc.cmb.ac.lk','New Project Invitation','You have been invited to collaborate on the project \"Smart Campus Energy Monitor\".','project','Unread','2026-09-01 09:00:00'),(3,'2024is078@stu.ucsc.cmb.ac.lk','Application Accepted','Global Retail has accepted your application for Backend Developer Intern!','application','Read','2026-08-24 10:50:00'),(4,'hr@company.com','New Candidate Application','Haritha Induwara has applied for the Mobile Application Developer Intern position.','candidate','Unread','2026-08-29 03:45:00'),(5,'careers@virtusa.com','Profile Verification Complete','Your company profile has been verified by SkillBridge Administration.','system','Read','2026-08-21 05:30:00'),(6,'skillbridge62@gmail.com','New Organization Registration','Organization \"IEEE Student Branch UCSC\" has registered and is pending review.','admin','Unread','2026-09-02 03:15:00'),(7,'foss@sliit.lk','New Project Proposal Received','A new student proposal has been submitted for your API Integration project.','proposal','Unread','2026-09-24 20:31:41'),(8,'foss@sliit.lk','New Application Received','A student has applied for one of your organization projects.','candidate','Unread','2026-09-24 20:31:41'),(9,'foss@sliit.lk','New Team Member Joined','A new student has joined the Project Phoenix team.','team','Read','2026-09-24 20:31:41'),(10,'foss@sliit.lk','Project Progress Updated','The Smart Campus Energy Monitor team has submitted a new progress update.','project','Read','2026-09-24 20:31:41'),(20,'foss@sliit.lk','Project Put On Hold','Your project \"Smart Clinic Queue & Appointment System\" was put on hold by the Admin because it breaks 4 project posting rules. Open Manage Projects to see the reason and fix it.','project','Unread','2026-09-24 09:29:29'),(80,'foss@sliit.lk','Final Report Submitted','Sachini Wijesinghe sent the final report of the team \"Leaderboard Builders\" for \"FOSS Contributor Leaderboard\". Open the team to review it.','project','Unread','2026-11-10 03:30:00'),(81,'2024is052@stu.ucsc.cmb.ac.lk','Project Placed on Hold','Your project \'Cloud Migration UI/UX\' has been placed on hold by Admin. Reason: Automated Test Hold Reason - 1796155918. Please review and submit your clarification.','project','Unread','2026-12-01 20:11:58');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `org_team_members`
--

DROP TABLE IF EXISTS `org_team_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `org_team_members` (
  `team_id` int NOT NULL,
  `Email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `role` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  PRIMARY KEY (`team_id`,`Email`),
  KEY `fk_otm_student` (`Email`),
  CONSTRAINT `fk_otm_student` FOREIGN KEY (`Email`) REFERENCES `student` (`Email`) ON DELETE CASCADE,
  CONSTRAINT `fk_otm_team` FOREIGN KEY (`team_id`) REFERENCES `org_teams` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `org_team_members`
--

LOCK TABLES `org_team_members` WRITE;
/*!40000 ALTER TABLE `org_team_members` DISABLE KEYS */;
INSERT INTO `org_team_members` VALUES (1,'2024is032@stu.ucsc.cmb.ac.lk','Security Engineer'),(1,'2024is058@stu.ucsc.cmb.ac.lk','Full-Stack Developer'),(1,'2024is078@stu.ucsc.cmb.ac.lk','Backend Lead'),(2,'2024is001@stu.ucsc.cmb.ac.lk','Flutter Developer'),(2,'2024is078@stu.ucsc.cmb.ac.lk','Firebase Engineer'),(3,'2024is015@stu.ucsc.cmb.ac.lk','UX Researcher'),(3,'2024is044@stu.ucsc.cmb.ac.lk','UI Designer'),(4,'2024is001@stu.ucsc.cmb.ac.lk','Frontend Developer'),(4,'2024is044@stu.ucsc.cmb.ac.lk','DB Engineer'),(4,'2024is078@stu.ucsc.cmb.ac.lk','Backend Developer'),(5,'2024is001@stu.ucsc.cmb.ac.lk','Backend Developer'),(5,'2024is032@stu.ucsc.cmb.ac.lk','Backend Engineer'),(5,'2024is058@stu.ucsc.cmb.ac.lk','NLP Engineer'),(5,'2024is078@stu.ucsc.cmb.ac.lk','UI Developer'),(6,'2024is044@stu.ucsc.cmb.ac.lk','Frontend Developer'),(6,'2024is091@stu.ucsc.cmb.ac.lk','Backend Developer'),(7,'2024is015@stu.ucsc.cmb.ac.lk','Lead UI Designer'),(9,'2024is001@stu.ucsc.cmb.ac.lk','ML Model Engineer'),(9,'2024is058@stu.ucsc.cmb.ac.lk','Full-Stack Developer'),(10,'2024is058@stu.ucsc.cmb.ac.lk','Mobile Developer');
/*!40000 ALTER TABLE `org_team_members` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `org_teams`
--

DROP TABLE IF EXISTS `org_teams`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `org_teams` (
  `id` int NOT NULL AUTO_INCREMENT,
  `project_id` int NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `leader_email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `deadline` date DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'ontrack',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_team_name` (`project_id`,`name`),
  KEY `idx_org_teams_leader` (`leader_email`),
  CONSTRAINT `fk_org_teams_leader` FOREIGN KEY (`leader_email`) REFERENCES `student` (`Email`) ON DELETE CASCADE,
  CONSTRAINT `fk_org_teams_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `org_teams`
--

LOCK TABLES `org_teams` WRITE;
/*!40000 ALTER TABLE `org_teams` DISABLE KEYS */;
INSERT INTO `org_teams` VALUES (1,4,'Open Source Blood Donation Portal Team','2024is078@stu.ucsc.cmb.ac.lk','2026-10-30','completed','2026-11-10 17:09:35'),(2,7,'Mobile Attendance Tracker Team','2024is001@stu.ucsc.cmb.ac.lk','2026-12-04','behind','2026-11-10 17:09:35'),(3,8,'Portfolio Website Builder Team','2024is044@stu.ucsc.cmb.ac.lk','2026-10-18','completed','2026-11-10 17:09:35'),(4,9,'Campus Event Management System Team','2024is078@stu.ucsc.cmb.ac.lk','2026-09-28','completed','2026-11-10 17:09:36'),(5,6,'AI Chatbot for Student Support Team','2024is058@stu.ucsc.cmb.ac.lk','2026-12-09','behind','2026-11-10 18:00:50'),(6,5,'Leaderboard Builders','2024is091@stu.ucsc.cmb.ac.lk','2026-12-20','ontrack','2026-11-10 18:17:13'),(7,2,'Cloud Migration UI/UX Team','2024is015@stu.ucsc.cmb.ac.lk','2026-11-15','completed','2026-11-10 19:05:07'),(9,1,'AI Model Optimization Team','2024is058@stu.ucsc.cmb.ac.lk','2026-10-20','behind','2026-12-01 20:13:14'),(10,12,'Campus Ride-Sharing App Team','2024is058@stu.ucsc.cmb.ac.lk','2026-11-05','behind','2026-12-01 20:13:14');
/*!40000 ALTER TABLE `org_teams` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `organization`
--

DROP TABLE IF EXISTS `organization`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `organization` (
  `Email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `Name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `orgtype` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `contactPersonName` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `contactNumber` varchar(17) COLLATE utf8mb4_general_ci NOT NULL,
  `website` varchar(200) COLLATE utf8mb4_general_ci NOT NULL,
  `location` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `about` text COLLATE utf8mb4_general_ci,
  `linkedin` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `twitter` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `facebook` varchar(200) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `logo` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  PRIMARY KEY (`Email`),
  CONSTRAINT `organization_ibfk_1` FOREIGN KEY (`Email`) REFERENCES `user` (`Email`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `organization`
--

LOCK TABLES `organization` WRITE;
/*!40000 ALTER TABLE `organization` DISABLE KEYS */;
INSERT INTO `organization` VALUES ('2024is052@stu.ucsc.cmb.ac.lk','MYDB Club','Student Society','Haritha Induwara','0779063904','https://mydb.org','Colombo, Sri Lanka','Student database exploration and open source software initiatives.','https://linkedin.com/company/mydb','','',NULL),('foss@sliit.lk','SLIIT FOSS Community','Open Source Community','Tharindu Gamage','0761122334','https://foss.sliit.lk','New Kandy Road, Malabe','Promoting free and open-source software culture among university undergraduates.','https://linkedin.com/company/sliit-foss','https://twitter.com/sliitfoss','https://facebook.com/sliitfoss',NULL),('ieee@ucsc.cmb.ac.lk','IEEE Student Branch UCSC','Academic Society','Kasun Rathnayake','0715551234','https://ieee.ucsc.cmb.ac.lk','UCSC, Reid Avenue, Colombo 07','Empowering students to innovate and excel in technology and engineering disciplines.','https://linkedin.com/company/ieee-ucsc','https://twitter.com/ieee_ucsc','https://facebook.com/ieeeucsc',NULL),('rotaract@ucsc.cmb.ac.lk','Rotaract Club of UCSC','Community Service','Sachini Wickramasinghe','0784449876','https://rotaractucsc.org','Colombo 07, Sri Lanka','Youth leadership and social community empowerment initiatives across Sri Lanka.','https://linkedin.com/company/rotaract-ucsc','','https://facebook.com/rotaractucsc',NULL);
/*!40000 ALTER TABLE `organization` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `portfolio`
--

DROP TABLE IF EXISTS `portfolio`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `portfolio` (
  `portfolio_id` int NOT NULL AUTO_INCREMENT,
  `Email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `title` varchar(150) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_general_ci,
  `project_link` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `image` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`portfolio_id`),
  KEY `Email` (`Email`),
  CONSTRAINT `portfolio_ibfk_1` FOREIGN KEY (`Email`) REFERENCES `student` (`Email`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `portfolio`
--

LOCK TABLES `portfolio` WRITE;
/*!40000 ALTER TABLE `portfolio` DISABLE KEYS */;
INSERT INTO `portfolio` VALUES (1,'2024is058@stu.ucsc.cmb.ac.lk','SkillBridge Platform','Modern role-based internship matching and student portfolio management system built with PHP and MySQL.','https://github.com/harithainduwara/Skill_Bridge','portfolio_skillbridge.png','2026-08-20 10:00:00'),(2,'2024is058@stu.ucsc.cmb.ac.lk','E-Commerce Microservices','High-performance microservices backend with product catalog, cart, and payment gateway integration.','https://github.com/harithainduwara/ecommerce-microservices','portfolio_ecommerce.png','2026-08-20 10:30:00'),(3,'2024is001@stu.ucsc.cmb.ac.lk','Skin Disease Detection with CNN','Deep learning mobile application that detects dermatological conditions from camera photos using Flutter and PyTorch.','https://github.com/kavinduperera/skin-disease-ai','portfolio_skindisease.png','2026-08-21 09:00:00'),(4,'2024is015@stu.ucsc.cmb.ac.lk','FinTech Digital Wallet UI/UX','Complete UX research, wireframing, design tokens, and interactive Figma prototyping for digital wallet application.','https://www.behance.net/gallery/fintech-app-redesign','portfolio_fintech.png','2026-08-21 11:00:00'),(5,'2024is032@stu.ucsc.cmb.ac.lk','Automated Network Security Scanner','Python CLI tool for security audits, port scanning, and CVE reporting using Nmap and Shodan APIs.','https://github.com/sahanw/vuln-scanner','portfolio_scanner.png','2026-08-22 14:00:00'),(6,'2024is044@stu.ucsc.cmb.ac.lk','Real-Time Kubernetes Analytics Dashboard','Kubernetes-deployed dashboard visualizing live streaming server metrics using React, Kafka, and Grafana.','https://github.com/dinithij/k8s-analytics-dashboard','portfolio_k8s.png','2026-08-22 15:30:00'),(7,'2024is091@stu.ucsc.cmb.ac.lk','Campus Bus Tracker','Flutter app that shows university shuttle buses on a live map with arrival alerts, built with Firebase Realtime Database.','https://github.com/sachiniw/campus-bus-tracker',NULL,'2026-08-23 09:00:00'),(8,'2024is091@stu.ucsc.cmb.ac.lk','StudyBuddy Flashcards','Offline-first flashcard app with spaced repetition and dark mode, published as an internal beta for classmates.','https://github.com/sachiniw/studybuddy',NULL,'2026-08-23 09:30:00');
/*!40000 ALTER TABLE `portfolio` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_applications`
--

DROP TABLE IF EXISTS `project_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_applications` (
  `id` int NOT NULL AUTO_INCREMENT,
  `project_id` int NOT NULL,
  `Email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'pending',
  `applied_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `decided_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_project_student` (`project_id`,`Email`),
  KEY `idx_pa_email` (`Email`),
  CONSTRAINT `fk_pa_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pa_student` FOREIGN KEY (`Email`) REFERENCES `student` (`Email`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=55 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_applications`
--

LOCK TABLES `project_applications` WRITE;
/*!40000 ALTER TABLE `project_applications` DISABLE KEYS */;
INSERT INTO `project_applications` VALUES (5,12,'2024is058@stu.ucsc.cmb.ac.lk','accepted','2026-09-21 07:50:04',NULL),(6,12,'2024is078@stu.ucsc.cmb.ac.lk','pending','2026-09-22 07:50:04',NULL),(7,12,'2024is032@stu.ucsc.cmb.ac.lk','pending','2026-09-23 07:50:04',NULL),(10,6,'2024is044@stu.ucsc.cmb.ac.lk','pending','2026-09-13 07:56:23',NULL),(11,6,'2024is078@stu.ucsc.cmb.ac.lk','pending','2026-09-14 07:56:23',NULL),(12,7,'2024is058@stu.ucsc.cmb.ac.lk','pending','2026-09-15 07:56:23',NULL),(13,7,'2024is015@stu.ucsc.cmb.ac.lk','pending','2026-09-16 07:56:23',NULL),(14,7,'2024is032@stu.ucsc.cmb.ac.lk','pending','2026-09-17 07:56:23',NULL),(15,8,'2024is001@stu.ucsc.cmb.ac.lk','pending','2026-09-18 07:56:23',NULL),(16,8,'2024is058@stu.ucsc.cmb.ac.lk','pending','2026-09-19 07:56:23',NULL),(17,8,'2024is078@stu.ucsc.cmb.ac.lk','pending','2026-09-20 07:56:23',NULL),(18,9,'2024is015@stu.ucsc.cmb.ac.lk','pending','2026-09-21 07:56:23',NULL),(19,9,'2024is032@stu.ucsc.cmb.ac.lk','pending','2026-09-22 07:56:23',NULL),(20,9,'2024is078@stu.ucsc.cmb.ac.lk','pending','2026-09-23 07:56:23',NULL),(21,12,'2024is001@stu.ucsc.cmb.ac.lk','pending','2026-09-24 07:56:23',NULL),(51,9,'2024is044@stu.ucsc.cmb.ac.lk','accepted','2026-09-26 15:49:23','2026-09-26 15:49:23'),(52,6,'2024is032@stu.ucsc.cmb.ac.lk','accepted','2026-09-26 17:11:57','2026-09-26 17:11:57');
/*!40000 ALTER TABLE `project_applications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_categories`
--

DROP TABLE IF EXISTS `project_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_categories` (
  `category_id` int NOT NULL AUTO_INCREMENT,
  `category_name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `uq_category_name` (`category_name`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_categories`
--

LOCK TABLES `project_categories` WRITE;
/*!40000 ALTER TABLE `project_categories` DISABLE KEYS */;
INSERT INTO `project_categories` VALUES (6,'AI / Machine Learning'),(5,'DevOps & Tooling'),(10,'FinTech'),(11,'HealthTech'),(3,'Internet of Things'),(7,'Mobile Development'),(8,'Research & Innovation'),(2,'UI/UX Design'),(4,'Web Development');
/*!40000 ALTER TABLE `project_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_deadline_changes`
--

DROP TABLE IF EXISTS `project_deadline_changes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_deadline_changes` (
  `change_id` int NOT NULL AUTO_INCREMENT,
  `project_id` int NOT NULL,
  `old_deadline` date NOT NULL,
  `new_deadline` date NOT NULL,
  `changed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`change_id`),
  KEY `fk_pdc_project` (`project_id`),
  CONSTRAINT `fk_pdc_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_deadline_changes`
--

LOCK TABLES `project_deadline_changes` WRITE;
/*!40000 ALTER TABLE `project_deadline_changes` DISABLE KEYS */;
/*!40000 ALTER TABLE `project_deadline_changes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_documents`
--

DROP TABLE IF EXISTS `project_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_documents` (
  `id` int NOT NULL AUTO_INCREMENT,
  `project_id` int NOT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `file_size` int NOT NULL DEFAULT '0',
  `mime_type` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_project_documents_project` (`project_id`),
  CONSTRAINT `fk_project_documents_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_documents`
--

LOCK TABLES `project_documents` WRITE;
/*!40000 ALTER TABLE `project_documents` DISABLE KEYS */;
/*!40000 ALTER TABLE `project_documents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_feedback`
--

DROP TABLE IF EXISTS `project_feedback`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_feedback` (
  `id` int NOT NULL AUTO_INCREMENT,
  `team_id` int NOT NULL,
  `rating` tinyint NOT NULL,
  `technical` decimal(2,1) NOT NULL,
  `communication` decimal(2,1) NOT NULL,
  `teamwork` decimal(2,1) NOT NULL,
  `problem_solving` decimal(2,1) NOT NULL,
  `summary` text COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_feedback_team` (`team_id`),
  CONSTRAINT `fk_pf_team` FOREIGN KEY (`team_id`) REFERENCES `org_teams` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_feedback`
--

LOCK TABLES `project_feedback` WRITE;
/*!40000 ALTER TABLE `project_feedback` DISABLE KEYS */;
INSERT INTO `project_feedback` VALUES (1,4,5,4.5,5.0,5.0,4.5,'Great work! The event system is easy to use and every page worked in the demo. The team replied quickly and finished before the deadline.','2026-10-01 04:30:00'),(2,3,4,4.0,3.5,4.5,4.0,'Good portfolio builder with clean templates. The work was finished on time, but the team should send progress updates more often.','2026-10-21 04:30:00'),(3,1,5,5.0,4.5,5.0,5.0,'Excellent job. The donor search is fast and the security checks were done carefully. Hospitals in our trial found it very useful.','2026-11-02 04:30:00');
/*!40000 ALTER TABLE `project_feedback` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_moderation_logs`
--

DROP TABLE IF EXISTS `project_moderation_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_moderation_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `project_id` int NOT NULL,
  `admin_email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `action_type` enum('Hold','Rejected','Suspended','Active') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Hold',
  `reason` text COLLATE utf8mb4_general_ci NOT NULL,
  `org_response` text COLLATE utf8mb4_general_ci,
  `status` enum('Open','Resolved','Dismissed') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Open',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `resolved_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_pml_project` (`project_id`),
  KEY `idx_pml_admin` (`admin_email`),
  CONSTRAINT `fk_pml_admin` FOREIGN KEY (`admin_email`) REFERENCES `admin` (`Email`) ON DELETE CASCADE,
  CONSTRAINT `fk_pml_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_moderation_logs`
--

LOCK TABLES `project_moderation_logs` WRITE;
/*!40000 ALTER TABLE `project_moderation_logs` DISABLE KEYS */;
INSERT INTO `project_moderation_logs` VALUES (1,17,'skillbridge62@gmail.com','Hold','This project looks valuable, but it breaks 4 SkillBridge project posting rules. Please fix them and request activation again.\r\n\r\n1) Real personal / medical data (Data Privacy rule)\r\nStudents cannot be given real patient records, NIC numbers or medical history. Use anonymised or sample (dummy) data only.\r\n\r\n2) Fees from students (Free Participation rule)\r\nProjects on SkillBridge must be free for students. Remove the LKR 2,500 registration fee.\r\n\r\n3) Contact outside the platform (Communication rule)\r\nPersonal WhatsApp numbers and personal email addresses are not allowed in project posts.\r\n\r\n4) Portfolio rights (Student Learning rule)\r\nStudents must be allowed to show their work in their portfolio / CV.',NULL,'Open','2026-09-24 14:59:29',NULL),(2,2,'skillbridge62@gmail.com','Hold','Automated Test Hold Reason - 1796155918',NULL,'Open','2026-12-02 01:41:58',NULL);
/*!40000 ALTER TABLE `project_moderation_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_proposals`
--

DROP TABLE IF EXISTS `project_proposals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_proposals` (
  `proposal_id` int NOT NULL AUTO_INCREMENT,
  `project_id` int NOT NULL,
  `student_email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `proposal_title` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `target_role` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `introduction` text COLLATE utf8mb4_general_ci NOT NULL,
  `solution_approach` text COLLATE utf8mb4_general_ci NOT NULL,
  `portfolio_attachment` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status` enum('pending','accepted','rejected','withdrawn') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'pending',
  `feedback_message` text COLLATE utf8mb4_general_ci,
  `submitted_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `reviewed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`proposal_id`),
  UNIQUE KEY `uq_student_project_proposal` (`project_id`,`student_email`),
  KEY `idx_prop_student` (`student_email`),
  CONSTRAINT `fk_prop_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_prop_student` FOREIGN KEY (`student_email`) REFERENCES `student` (`Email`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_proposals`
--

LOCK TABLES `project_proposals` WRITE;
/*!40000 ALTER TABLE `project_proposals` DISABLE KEYS */;
INSERT INTO `project_proposals` VALUES (1,6,'2024is032@stu.ucsc.cmb.ac.lk','Context-Aware Campus FAQ Bot','AI Engineer','I am an information systems undergraduate experienced with Python NLP pipelines and conversational bots.','I will build an intent-matching Flask REST API integrating spaCy and SQLite caching with response times under 200ms.','portfolio_scanner.png','accepted','Great proposal! Welcome to the project. We will add you to a team soon.','2026-09-25 18:00:00','2026-09-26 17:11:57'),(2,6,'2024is058@stu.ucsc.cmb.ac.lk','Conversational Assistant Integration','Backend Developer','Experienced full-stack developer eager to connect NLP models to scalable REST endpoints.','Design robust REST APIs in Flask with rate limiting and automated unit test suites.','portfolio_skillbridge.png','accepted','Solid backend architecture proposal.','2026-09-22 09:15:00','2026-09-23 04:30:00'),(3,11,'2024is015@stu.ucsc.cmb.ac.lk','Sensor Dashboard Accessibility Redesign','UI/UX Designer','Specialized in UI/UX and design systems with WCAG 2.1 compliance experience.','Create a high-contrast responsive dashboard in Figma and React for real-time soil and temperature readings.','portfolio_fintech.png','rejected','Your skills don’t match the project requirements.','2026-09-26 04:30:00','2026-09-26 15:17:29'),(4,3,'2024is058@stu.ucsc.cmb.ac.lk','Smart Lab Energy Monitor UI','Full-Stack Developer','Passionate about clean dashboard interfaces and live energy metric tracking.','Integrate MQTT stream with Node.js and Grafana visualization boards.','portfolio_skillbridge.png','pending',NULL,'2026-09-26 08:30:00',NULL),(5,11,'2024is078@stu.ucsc.cmb.ac.lk','Sensor Data Backend for Smart Farming','Backend Engineer','I am a third-year Information Systems student. I built the backends for the Campus Event Management System and the Blood Donation Portal on SkillBridge, and both teams got very good feedback.','I will design tables for farms, sensors and readings, build a PHP API that saves a reading every few minutes, and send an alert when the soil is too dry. I will test it with sample sensor data first.',NULL,'pending',NULL,'2026-11-09 03:45:00',NULL),(6,11,'2024is044@stu.ucsc.cmb.ac.lk','Easy Dashboard for Farmers','UI/UX Designer','I am a third-year Computer Science student. I designed the database and pages for two SkillBridge projects and I enjoy making data simple to read.','I will talk to two farmers, design a simple dashboard in Figma with big numbers and clear colours, and build it so it works well on a phone. Charts will show the soil and temperature for the last 7 days.',NULL,'pending',NULL,'2026-11-10 03:10:00',NULL),(8,6,'2024is078@stu.ucsc.cmb.ac.lk','Friendly Chat Window for Student Help','Frontend Developer','I am a third-year Information Systems student. I have built web pages and backends for three SkillBridge projects and I would like to make the chatbot easy to use.','I will design the chat window in Figma, build it with HTML, CSS and JavaScript, and connect it to the chatbot API so students get an answer in a few seconds.',NULL,'accepted','Welcome to the team! Your work on our earlier projects was very good.','2026-10-12 04:30:00','2026-10-14 09:00:00'),(10,5,'2024is044@stu.ucsc.cmb.ac.lk','Clear and Motivating Leaderboard Page','Frontend Developer','I designed the pages of two SkillBridge projects and I like making data easy to read.','I will show the top contributors with their points and a small chart, and make it work well on a phone.',NULL,'accepted','Welcome to the team!','2026-10-20 04:30:00','2026-10-22 09:00:00'),(12,5,'2024is091@stu.ucsc.cmb.ac.lk','GitHub Data and Points Backend','Backend Engineer','I am a third-year Software Engineering student. I use GitHub every day and I have built small APIs with PHP and MySQL.','I will read the contributions with the GitHub API, save them in MySQL and work out the points with clear rules.',NULL,'accepted','Welcome to the team!','2026-10-20 04:30:00','2026-10-22 09:00:00');
/*!40000 ALTER TABLE `project_proposals` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_skills`
--

DROP TABLE IF EXISTS `project_skills`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_skills` (
  `project_id` int NOT NULL,
  `skill_name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`project_id`,`skill_name`),
  CONSTRAINT `fk_ps_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_skills`
--

LOCK TABLES `project_skills` WRITE;
/*!40000 ALTER TABLE `project_skills` DISABLE KEYS */;
INSERT INTO `project_skills` VALUES (1,'AI'),(1,'AWS'),(1,'Machine Learning'),(1,'Model Pruning'),(1,'Python'),(1,'TensorFlow'),(2,'Design Systems'),(2,'Figma'),(2,'Prototyping'),(2,'React'),(2,'Tailwind'),(2,'User Research'),(3,'ESP32'),(3,'Grafana'),(3,'Green Tech'),(3,'IoT'),(3,'MQTT'),(3,'Node.js'),(3,'Sensors'),(4,'Bootstrap'),(4,'Emergency Alerts'),(4,'Healthcare'),(4,'MySQL'),(4,'PHP'),(4,'SMS Gateway'),(4,'Twilio'),(5,'DevOps'),(5,'GitHub GraphQL API'),(5,'Go'),(5,'Hacktoberfest'),(5,'Next.js'),(5,'Open Source'),(6,'AI'),(6,'Chatbot'),(6,'Flask'),(6,'NLP'),(6,'Python'),(7,'Firebase'),(7,'Flutter'),(7,'QR Code'),(8,'Portfolio'),(8,'React'),(8,'Tailwind CSS'),(9,'Events'),(9,'Laravel'),(9,'MySQL'),(9,'Ticketing'),(10,'Docker'),(10,'Node.js'),(10,'PostgreSQL'),(10,'React'),(10,'Research'),(10,'REST API'),(11,'ESP32'),(11,'Firebase'),(11,'IoT'),(11,'MQTT'),(11,'Sensors'),(11,'Smart Agriculture'),(12,'Carpooling'),(12,'Maps API'),(12,'Node.js'),(12,'React Native'),(15,'Binance API'),(15,'FinTech'),(15,'Python'),(15,'Telegram Bot API'),(17,'Chart.js'),(17,'HealthTech'),(17,'Laravel'),(17,'MySQL'),(17,'Twilio SMS'),(22,'Figma'),(22,'JavaScript'),(22,'MySQL'),(22,'PHP'),(23,'Git'),(23,'GitHub Actions'),(23,'Node.js'),(23,'REST API');
/*!40000 ALTER TABLE `project_skills` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `projects`
--

DROP TABLE IF EXISTS `projects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `projects` (
  `id` int NOT NULL AUTO_INCREMENT,
  `organization_email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `category_id` int DEFAULT NULL,
  `title` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `icon` varchar(50) COLLATE utf8mb4_general_ci DEFAULT '?',
  `description` text COLLATE utf8mb4_general_ci,
  `learning_objectives` text COLLATE utf8mb4_general_ci,
  `expected_outcomes` text COLLATE utf8mb4_general_ci,
  `difficulty` varchar(30) COLLATE utf8mb4_general_ci DEFAULT 'Intermediate',
  `duration_weeks` int DEFAULT NULL,
  `members` int DEFAULT '1',
  `preferred_year` varchar(20) COLLATE utf8mb4_general_ci DEFAULT 'Any Year',
  `deadline` date DEFAULT NULL,
  `visibility` varchar(20) COLLATE utf8mb4_general_ci DEFAULT 'Public',
  `status` varchar(30) COLLATE utf8mb4_general_ci DEFAULT 'reviewing',
  `posted_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_projects_org` (`organization_email`),
  KEY `fk_projects_category` (`category_id`),
  CONSTRAINT `fk_projects_category` FOREIGN KEY (`category_id`) REFERENCES `project_categories` (`category_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_projects_org` FOREIGN KEY (`organization_email`) REFERENCES `organization` (`Email`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `projects`
--

LOCK TABLES `projects` WRITE;
/*!40000 ALTER TABLE `projects` DISABLE KEYS */;
INSERT INTO `projects` VALUES (1,'2024is052@stu.ucsc.cmb.ac.lk',6,'AI Model Optimization','?','Optimizing large deep learning transformer models for edge devices and mobile browsers.','Learn quantization, model pruning, ONNX runtime optimization.','Production ready lightweight inference model with <50ms latency.','Intermediate',12,4,'Any Year','2026-10-20','Public','reviewing','2026-08-17 13:46:49'),(2,'2024is052@stu.ucsc.cmb.ac.lk',2,'Cloud Migration UI/UX','?','Modernizing legacy university student portal interfaces into accessible, responsive cloud UI.','Master accessible design principles (WCAG 2.1) and component library architecture.','Comprehensive Figma design system and React component kit.','Intermediate',8,2,'Any Year','2026-11-15','Public','hold','2026-08-17 13:46:49'),(3,'ieee@ucsc.cmb.ac.lk',3,'Smart Campus Energy Monitor','⚡','Building IoT power meters across faculty computer labs to track and minimize electricity waste in real-time.','Gain hands-on experience with microcontroller programming, MQTT broker protocols, and sensor calibration.','Operational live campus energy dashboard and automated alert system for abnormal power surges.','Advanced',16,5,'3rd Year','2026-12-10','Public','reviewing','2026-08-25 08:30:00'),(4,'rotaract@ucsc.cmb.ac.lk',4,'Open Source Blood Donation Portal','❤️','A streamlined digital platform connecting volunteer blood donors with regional hospitals during critical shortages.','Build secure role-based portals, integrate SMS alerts, and implement geolocation search.','Fully tested web application deployed for nationwide donor registration drives.','Beginner',8,3,'1st Year','2026-11-01','Public','completed','2026-08-28 05:00:00'),(5,'foss@sliit.lk',5,'FOSS Contributor Leaderboard','?','Gamified leaderboard tracking pull requests, commits, and reviews of university students contributing to open source repositories.','Work with GraphQL APIs, asynchronous queue processing in Go, and modern frontend dashboards.','Automated ranking system used for annual Hacktoberfest and code sprint awards.','Intermediate',12,4,'2nd Year','2026-11-25','Public','inprogress','2026-09-01 10:30:00'),(6,'foss@sliit.lk',6,'AI Chatbot for Student Support','?','A conversational chatbot that answers common student queries about courses, deadlines and campus services.','Build intent-classification pipelines and integrate an NLP model into a live Flask backend.','A deployed chatbot handling FAQs for the student portal.','Intermediate',8,4,'Any Year','2026-10-14','Public','inprogress','2026-09-23 04:30:00'),(7,'foss@sliit.lk',7,'Mobile Attendance Tracker','?','A mobile app that lets lecturers mark attendance via QR code scans, synced live to Firebase.','Learn cross-platform Flutter development and real-time Firebase database sync.','A working attendance app tested in at least one live class.','Beginner',8,2,'Any Year','2026-10-09','Public','inprogress','2026-09-22 04:30:00'),(8,'foss@sliit.lk',4,'Portfolio Website Builder','?','A drag-and-drop builder that lets students generate a personal portfolio site from a template.','Practice component-driven React development and utility-first CSS with Tailwind.','A reusable portfolio template students can fork and deploy.','Beginner',4,3,'Any Year','2026-10-19','Public','completed','2026-09-21 04:30:00'),(9,'foss@sliit.lk',4,'Campus Event Management System','?','A system for clubs to publish campus events, manage RSVPs and check in attendees at the door.','Work with Laravel MVC structure, MySQL relational design, and RSVP/ticketing logic.','A working event registration and check-in system used for one real campus event.','Intermediate',8,3,'2nd Year','2026-09-29','Public','completed','2026-09-20 04:30:00'),(10,'ieee@ucsc.cmb.ac.lk',8,'University Research Collaboration Platform','?','A collaborative platform for university students and researchers to manage research projects, tasks, documents and team collaboration.','Learn REST API development, database design, authentication and collaborative system development.','Working research collaboration platform with project management and document sharing features.','Intermediate',16,4,'2nd Year','2027-01-15','Public','reviewing','2026-09-24 13:20:56'),(11,'foss@sliit.lk',3,'Smart Agriculture Monitoring System','?','An IoT-based agricultural monitoring system that collects soil moisture, temperature and humidity data and displays real-time information through a web dashboard.','Learn IoT sensor integration, MQTT communication, cloud data storage and real-time monitoring.','Functional smart agriculture monitoring system with a real-time sensor dashboard and automated alerts.','Advanced',3,6,'Any Year','2026-12-20','Public','published','2026-09-24 13:20:56'),(12,'foss@sliit.lk',7,'Campus Ride-Sharing App','?','A carpooling app for students to share rides to and from campus.','Build a React Native app with live location tracking and a Node.js matching backend.','A working ride-matching prototype for campus commutes.','Intermediate',8,3,'Any Year','2026-11-05','Public','rejected','2026-09-18 04:30:00'),(15,'foss@sliit.lk',10,'Crypto Trading Signal Bot','?','A bot that reads crypto market data and sends buy/sell signals to a Telegram group.','Working with REST APIs, basic data analysis, bot development.','A working Telegram bot that posts automated trading signals.','Intermediate',6,3,'Any Year','2026-11-30','Public','rejected','2026-09-23 18:29:00'),(17,'foss@sliit.lk',11,'Smart Clinic Queue & Appointment System','?','We are partnering with Malabe Community Clinic to replace their paper token system with an online queue and appointment platform. Patients can book a time slot, get an SMS when their turn is close, and doctors can see the live queue on a dashboard.','Build a full-stack Laravel application, design a real-time queue system, integrate SMS notifications with Twilio, and create analytics dashboards with Chart.js.','A production-ready queue and appointment system deployed at the clinic.','Advanced',12,4,'Year 3','2026-11-15','Public','hold','2026-09-21 18:29:00'),(22,'foss@sliit.lk',4,'Library Seat Booking System','?','Students at the UCSC library often walk around looking for a free seat, especially during exam weeks. This system shows which seats are free, lets students book a seat for a time slot and cancel it, and lets library staff mark seats that are not available.','Design a normalized MySQL database, build a PHP backend with role-based login, and create a responsive interface from Figma designs.','A working booking system with a live seat map, a staff page and a short user guide.','Intermediate',8,2,'Year 3','2026-12-05','Public','reviewing','2026-11-08 05:00:00'),(23,'foss@sliit.lk',5,'Open Source Bug Tracker for Student Projects','?','Student teams often lose track of bugs in chats and spreadsheets. This open source tool lets a team report bugs, give them to a member, set a priority and close them when they are fixed, with a link to the GitHub commit.','Work with Git and GitHub in a team, build a REST API, write tests and deploy a small web app.','An open source bug tracker on GitHub with a README, tests and a demo site.','Beginner',10,3,'Any Year','2026-12-15','Public','reviewing','2026-11-10 03:45:00');
/*!40000 ALTER TABLE `projects` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `proposal_skills`
--

DROP TABLE IF EXISTS `proposal_skills`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `proposal_skills` (
  `proposal_id` int NOT NULL,
  `skill_name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`proposal_id`,`skill_name`),
  CONSTRAINT `fk_propskills_proposal` FOREIGN KEY (`proposal_id`) REFERENCES `project_proposals` (`proposal_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `proposal_skills`
--

LOCK TABLES `proposal_skills` WRITE;
/*!40000 ALTER TABLE `proposal_skills` DISABLE KEYS */;
INSERT INTO `proposal_skills` VALUES (1,'Flask'),(1,'NLP'),(1,'Python'),(2,'Flask'),(2,'Python'),(2,'REST API'),(3,'Figma'),(3,'React'),(3,'UI/UX Research'),(4,'Grafana'),(4,'MQTT'),(4,'Node.js'),(5,'MySQL'),(5,'PHP'),(5,'REST API'),(6,'Chart.js'),(6,'Figma'),(6,'JavaScript');
/*!40000 ALTER TABLE `proposal_skills` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `skill_categories`
--

DROP TABLE IF EXISTS `skill_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `skill_categories` (
  `category_id` int NOT NULL AUTO_INCREMENT,
  `category_name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `uq_skill_category_name` (`category_name`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `skill_categories`
--

LOCK TABLES `skill_categories` WRITE;
/*!40000 ALTER TABLE `skill_categories` DISABLE KEYS */;
INSERT INTO `skill_categories` VALUES (7,'AI & Machine Learning'),(2,'Backend'),(4,'Cloud & DevOps'),(3,'Database'),(1,'Frontend'),(6,'Mobile Development'),(5,'Programming'),(8,'Web Design');
/*!40000 ALTER TABLE `skill_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `skills`
--

DROP TABLE IF EXISTS `skills`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `skills` (
  `skill_id` int NOT NULL AUTO_INCREMENT,
  `Email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `skill_name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `category` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `level` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `initial_experience` int DEFAULT '0',
  `percentage` int DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`skill_id`),
  KEY `Email` (`Email`),
  CONSTRAINT `skills_ibfk_1` FOREIGN KEY (`Email`) REFERENCES `student` (`Email`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `skills`
--

LOCK TABLES `skills` WRITE;
/*!40000 ALTER TABLE `skills` DISABLE KEYS */;
INSERT INTO `skills` VALUES (1,'2024is058@stu.ucsc.cmb.ac.lk','React','Frontend','Intermediate',2,60,'2026-09-22 08:00:00'),(2,'2024is058@stu.ucsc.cmb.ac.lk','PHP','Backend','Intermediate',3,60,'2026-09-22 08:00:00'),(3,'2024is058@stu.ucsc.cmb.ac.lk','MySQL','Database','Intermediate',2,60,'2026-09-22 08:00:00'),(4,'2024is078@stu.ucsc.cmb.ac.lk','Docker','Cloud & DevOps','Beginner',1,40,'2026-09-22 08:00:00'),(5,'2024is078@stu.ucsc.cmb.ac.lk','Python','Programming','Intermediate',3,60,'2026-09-22 08:00:00'),(6,'2024is078@stu.ucsc.cmb.ac.lk','Flutter','Mobile Development','Intermediate',2,60,'2026-09-22 08:00:00'),(7,'2024is078@stu.ucsc.cmb.ac.lk','PyTorch','AI & Machine Learning','Beginner',1,40,'2026-09-22 08:00:00'),(8,'2024is015@stu.ucsc.cmb.ac.lk','Figma','Web Design','Expert',3,95,'2026-09-22 08:00:00'),(9,'2024is015@stu.ucsc.cmb.ac.lk','UI/UX Research','Web Design','Advanced',2,80,'2026-09-22 08:00:00'),(10,'2024is015@stu.ucsc.cmb.ac.lk','CSS / Sass','Frontend','Expert',3,95,'2026-09-22 08:00:00'),(11,'2024is032@stu.ucsc.cmb.ac.lk','Network Security','Cloud & DevOps','Intermediate',1,60,'2026-09-22 08:00:00'),(12,'2024is032@stu.ucsc.cmb.ac.lk','Linux System Administration','Cloud & DevOps','Advanced',2,80,'2026-09-22 08:00:00'),(13,'2024is001@stu.ucsc.cmb.ac.lk','Kubernetes','Cloud & DevOps','Intermediate',1,60,'2026-09-22 08:00:00'),(14,'2024is044@stu.ucsc.cmb.ac.lk','Java','Backend','Beginner',2,40,'2026-09-22 08:00:00'),(15,'2024is091@stu.ucsc.cmb.ac.lk','Flutter','Mobile Development','Advanced',2,80,'2026-09-25 10:20:10'),(16,'2024is091@stu.ucsc.cmb.ac.lk','Firebase','Cloud & DevOps','Advanced',2,75,'2026-09-25 10:20:10'),(17,'2024is091@stu.ucsc.cmb.ac.lk','Kotlin','Mobile Development','Intermediate',1,60,'2026-09-25 10:20:10'),(18,'2024is091@stu.ucsc.cmb.ac.lk','Figma','Web Design','Intermediate',1,55,'2026-09-25 10:20:10');
/*!40000 ALTER TABLE `skills` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `student`
--

DROP TABLE IF EXISTS `student`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `student` (
  `Email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `domain` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `degree_id` int DEFAULT NULL,
  `University` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `year` varchar(30) COLLATE utf8mb4_general_ci NOT NULL,
  `degree` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `Name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `profile_image` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `bio` text COLLATE utf8mb4_general_ci,
  `github` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `linkedin` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `website` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `profile_completion` int DEFAULT '0',
  PRIMARY KEY (`Email`),
  KEY `idx_student_domain` (`domain`),
  KEY `idx_student_degree` (`degree_id`),
  CONSTRAINT `fk_student_degree` FOREIGN KEY (`degree_id`) REFERENCES `degrees` (`degree_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_student_domain` FOREIGN KEY (`domain`) REFERENCES `university_faculties` (`domain`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `student_ibfk_1` FOREIGN KEY (`Email`) REFERENCES `user` (`Email`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `student`
--

LOCK TABLES `student` WRITE;
/*!40000 ALTER TABLE `student` DISABLE KEYS */;
INSERT INTO `student` VALUES ('2024is001@stu.ucsc.cmb.ac.lk','stu.ucsc.cmb.ac.lk',1,'University OF Colombo','2','B.Sc. in Computer Science','Kavindu Perera',NULL,'Mobile App Developer and Machine Learning enthusiast with experience in Flutter and PyTorch.','https://github.com/kavinduperera','https://linkedin.com/in/kavindu-perera','https://kavindu.me',NULL),('2024is015@stu.ucsc.cmb.ac.lk','stu.ucsc.cmb.ac.lk',2,'University OF Colombo','3','B.Sc. in Software Engineering','Nimasha Fernando',NULL,'UI/UX Designer and Frontend Specialist focused on intuitive user experiences and design systems.','https://github.com/nimasha-fernando','https://linkedin.com/in/nimashafernando','https://nimasha.design',NULL),('2024is032@stu.ucsc.cmb.ac.lk','stu.ucsc.cmb.ac.lk',3,'University OF Colombo','1','B.Sc. in Information Systems','Sahan Wickramasinghe',NULL,'Cybersecurity student and backend explorer, working with Python, Linux, and network security.','https://github.com/sahanw','https://linkedin.com/in/sahan-wickrama','https://sahan.tech',NULL),('2024is044@stu.ucsc.cmb.ac.lk','stu.ucsc.cmb.ac.lk',1,'University OF Colombo','3','B.Sc. in Computer Science','Dinithi Jayawardena',NULL,'Data Science & DevOps enthusiast. Passionate about Docker, Kubernetes, and predictive analytics.','https://github.com/dinithij','https://linkedin.com/in/dinithi-jayawardena','https://dinithi.io',NULL),('2024is058@stu.ucsc.cmb.ac.lk','stu.ucsc.cmb.ac.lk',3,'University OF Colombo','2','B.Sc. in Information Systems','Haritha Induwara',NULL,'Aspiring Full-Stack Developer & Cloud Enthusiast passionate about building scalable web solutions.','https://github.com/harithainduwara','https://linkedin.com/in/harithainduwara','https://harithainduwara.dev',NULL),('2024is078@stu.ucsc.cmb.ac.lk','stu.ucsc.cmb.ac.lk',3,'University OF Colombo','3','B.Sc. in Information Systems','Lasith Perera',NULL,'Machine Learning enthusiast. Passionate about Docker, Kubernetes, and predictive analytics.','https://github.com/lasith-perera','https://linkedin.com/in/lasith-perera','https://lasith.dev',NULL),('2024is091@stu.ucsc.cmb.ac.lk','stu.ucsc.cmb.ac.lk',2,'University OF Colombo','3','B.Sc. in Software Engineering','Sachini Wijesinghe',NULL,'Mobile app developer who loves building clean, offline-first Flutter apps with Firebase. Interested in EdTech and accessibility.','https://github.com/sachiniw','https://linkedin.com/in/sachini-wijesinghe','https://sachini.dev',NULL),('harithainduwara05@gmail.com','sliit.lk',4,'SLIIT - Faculty of Computing','2024','B.Sc. in Information Systems','Haritha Induwara',NULL,NULL,NULL,NULL,NULL,0),('lasithperera2004@gmail.com','stu.ucsc.cmb.ac.lk',3,'University of Colombo - School Of Computing','2024','B.Sc. in Information Systems','Haritha Induwara',NULL,NULL,NULL,NULL,NULL,0);
/*!40000 ALTER TABLE `student` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `student_internal_portfolio_overrides`
--

DROP TABLE IF EXISTS `student_internal_portfolio_overrides`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `student_internal_portfolio_overrides` (
  `student_project_id` int NOT NULL,
  `student_email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `display_title` varchar(150) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `display_description` text COLLATE utf8mb4_general_ci,
  `hidden` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`student_project_id`),
  KEY `idx_sipo_email` (`student_email`),
  CONSTRAINT `fk_sipo_assignment` FOREIGN KEY (`student_project_id`) REFERENCES `student_projects` (`student_project_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sipo_student` FOREIGN KEY (`student_email`) REFERENCES `student` (`Email`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `student_internal_portfolio_overrides`
--

LOCK TABLES `student_internal_portfolio_overrides` WRITE;
/*!40000 ALTER TABLE `student_internal_portfolio_overrides` DISABLE KEYS */;
INSERT INTO `student_internal_portfolio_overrides` VALUES (5,'2024is015@stu.ucsc.cmb.ac.lk','Cloud UI/UX & Micro-Frontend Design System','Architected a 40+ component Figma design system and implemented reusable, WCAG 2.1 accessible React UI components for the university portal migration.',0),(6,'2024is032@stu.ucsc.cmb.ac.lk','IoT Campus Energy Telemetry Architecture','Secured MQTT broker network communications and designed data ingestion pipelines for real-time sensor node power monitoring.',0),(30,'2024is078@stu.ucsc.cmb.ac.lk','Realtime QR Attendance Cloud Sync Engine','Engineered Firestore security rules, Firebase Cloud Functions, and local SQLite caching for fast offline attendance tracking during campus lectures.',0),(33,'2024is058@stu.ucsc.cmb.ac.lk','Campus Event Ticketing & Registration API','Developed RESTful ticketing, seat reservation, and attendee check-in services with QR verification and automatic email dispatch.',0),(38,'2024is058@stu.ucsc.cmb.ac.lk','Carpooling Matchmaking Prototype (Hidden Draft)','Early development prototype exploring ride-matching algorithms and geolocation coordinates.',1);
/*!40000 ALTER TABLE `student_internal_portfolio_overrides` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `student_portfolio_project_technologies`
--

DROP TABLE IF EXISTS `student_portfolio_project_technologies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `student_portfolio_project_technologies` (
  `portfolio_project_id` bigint unsigned NOT NULL,
  `technology_id` int unsigned NOT NULL,
  PRIMARY KEY (`portfolio_project_id`,`technology_id`),
  KEY `idx_sppt_technology` (`technology_id`),
  CONSTRAINT `fk_sppt_project` FOREIGN KEY (`portfolio_project_id`) REFERENCES `student_portfolio_projects` (`portfolio_project_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sppt_technology` FOREIGN KEY (`technology_id`) REFERENCES `student_technologies` (`technology_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `student_portfolio_project_technologies`
--

LOCK TABLES `student_portfolio_project_technologies` WRITE;
/*!40000 ALTER TABLE `student_portfolio_project_technologies` DISABLE KEYS */;
/*!40000 ALTER TABLE `student_portfolio_project_technologies` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `student_portfolio_projects`
--

DROP TABLE IF EXISTS `student_portfolio_projects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `student_portfolio_projects` (
  `portfolio_project_id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `legacy_portfolio_id` int DEFAULT NULL,
  `title` varchar(150) COLLATE utf8mb4_general_ci NOT NULL,
  `description` text COLLATE utf8mb4_general_ci,
  `repository_url` varchar(500) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `project_image` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `project_status` enum('Completed','Currently Working') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Currently Working',
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`portfolio_project_id`),
  UNIQUE KEY `uq_spp_legacy` (`legacy_portfolio_id`),
  KEY `idx_spp_owner_date` (`student_email`,`created_at`),
  CONSTRAINT `fk_spp_student` FOREIGN KEY (`student_email`) REFERENCES `student` (`Email`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `student_portfolio_projects`
--

LOCK TABLES `student_portfolio_projects` WRITE;
/*!40000 ALTER TABLE `student_portfolio_projects` DISABLE KEYS */;
INSERT INTO `student_portfolio_projects` VALUES (1,'2024is058@stu.ucsc.cmb.ac.lk',1,'SkillBridge Platform','Modern role-based internship matching and student portfolio management system built with PHP and MySQL.','https://github.com/harithainduwara/Skill_Bridge','portfolio_skillbridge.png','Currently Working',NULL,NULL,'2026-10-29 17:56:52','2026-10-29 17:56:52'),(2,'2024is058@stu.ucsc.cmb.ac.lk',2,'E-Commerce Microservices','High-performance microservices backend with product catalog, cart, and payment gateway integration.','https://github.com/harithainduwara/ecommerce-microservices','portfolio_ecommerce.png','Currently Working',NULL,NULL,'2026-10-29 17:56:52','2026-10-29 17:56:52'),(3,'2024is001@stu.ucsc.cmb.ac.lk',3,'Skin Disease Detection with CNN','Deep learning mobile application that detects dermatological conditions from camera photos using Flutter and PyTorch.','https://github.com/kavinduperera/skin-disease-ai','portfolio_skindisease.png','Currently Working',NULL,NULL,'2026-10-29 17:56:52','2026-10-29 17:56:52'),(4,'2024is015@stu.ucsc.cmb.ac.lk',4,'FinTech Digital Wallet UI/UX','Complete UX research, wireframing, design tokens, and interactive Figma prototyping for digital wallet application.','https://www.behance.net/gallery/fintech-app-redesign','portfolio_fintech.png','Currently Working',NULL,NULL,'2026-10-29 17:56:52','2026-10-29 17:56:52'),(5,'2024is032@stu.ucsc.cmb.ac.lk',5,'Automated Network Security Scanner','Python CLI tool for security audits, port scanning, and CVE reporting using Nmap and Shodan APIs.','https://github.com/sahanw/vuln-scanner','portfolio_scanner.png','Currently Working',NULL,NULL,'2026-10-29 17:56:52','2026-10-29 17:56:52'),(6,'2024is044@stu.ucsc.cmb.ac.lk',6,'Real-Time Kubernetes Analytics Dashboard','Kubernetes-deployed dashboard visualizing live streaming server metrics using React, Kafka, and Grafana.','https://github.com/dinithij/k8s-analytics-dashboard','portfolio_k8s.png','Currently Working',NULL,NULL,'2026-10-29 17:56:52','2026-10-29 17:56:52'),(7,'2024is091@stu.ucsc.cmb.ac.lk',7,'Campus Bus Tracker','Flutter app that shows university shuttle buses on a live map with arrival alerts, built with Firebase Realtime Database.','https://github.com/sachiniw/campus-bus-tracker',NULL,'Currently Working',NULL,NULL,'2026-10-29 17:56:52','2026-10-29 17:56:52'),(8,'2024is091@stu.ucsc.cmb.ac.lk',8,'StudyBuddy Flashcards','Offline-first flashcard app with spaced repetition and dark mode, published as an internal beta for classmates.','https://github.com/sachiniw/studybuddy',NULL,'Currently Working',NULL,NULL,'2026-10-29 17:56:52','2026-10-29 17:56:52');
/*!40000 ALTER TABLE `student_portfolio_projects` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `student_profile_views`
--

DROP TABLE IF EXISTS `student_profile_views`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `student_profile_views` (
  `view_id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `viewed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`view_id`),
  KEY `idx_spv_student` (`student_email`),
  CONSTRAINT `fk_spv_student` FOREIGN KEY (`student_email`) REFERENCES `student` (`Email`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `student_profile_views`
--

LOCK TABLES `student_profile_views` WRITE;
/*!40000 ALTER TABLE `student_profile_views` DISABLE KEYS */;
INSERT INTO `student_profile_views` VALUES (1,'2024is058@stu.ucsc.cmb.ac.lk','2026-09-15 08:30:00'),(2,'2024is058@stu.ucsc.cmb.ac.lk','2026-09-18 14:15:22'),(3,'2024is058@stu.ucsc.cmb.ac.lk','2026-09-22 10:45:10'),(4,'2024is078@stu.ucsc.cmb.ac.lk','2026-09-20 09:12:00'),(5,'2024is078@stu.ucsc.cmb.ac.lk','2026-09-21 16:30:45'),(6,'2024is078@stu.ucsc.cmb.ac.lk','2026-09-23 11:20:15'),(7,'2024is001@stu.ucsc.cmb.ac.lk','2026-09-19 13:05:00'),(8,'2024is001@stu.ucsc.cmb.ac.lk','2026-09-24 15:40:30'),(9,'2024is015@stu.ucsc.cmb.ac.lk','2026-09-21 10:10:00'),(10,'2024is015@stu.ucsc.cmb.ac.lk','2026-09-25 17:22:18'),(11,'2024is044@stu.ucsc.cmb.ac.lk','2026-09-22 12:00:00'),(12,'2024is044@stu.ucsc.cmb.ac.lk','2026-09-24 09:45:12'),(13,'2024is032@stu.ucsc.cmb.ac.lk','2026-09-23 18:30:00'),(14,'2024is091@stu.ucsc.cmb.ac.lk','2026-09-24 14:12:00'),(15,'harithainduwara05@gmail.com','2026-09-25 08:00:00');
/*!40000 ALTER TABLE `student_profile_views` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `student_projects`
--

DROP TABLE IF EXISTS `student_projects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `student_projects` (
  `student_project_id` int NOT NULL AUTO_INCREMENT,
  `Email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `project_id` int NOT NULL,
  `role` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `progress` int DEFAULT '0',
  `status` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  PRIMARY KEY (`student_project_id`),
  KEY `project_id` (`project_id`),
  KEY `Email` (`Email`),
  CONSTRAINT `student_projects_ibfk_1` FOREIGN KEY (`Email`) REFERENCES `student` (`Email`) ON DELETE CASCADE,
  CONSTRAINT `student_projects_ibfk_2` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=53 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `student_projects`
--

LOCK TABLES `student_projects` WRITE;
/*!40000 ALTER TABLE `student_projects` DISABLE KEYS */;
INSERT INTO `student_projects` VALUES (1,'2024is058@stu.ucsc.cmb.ac.lk',1,'Full-Stack Developer',0,'In Progress'),(2,'2024is078@stu.ucsc.cmb.ac.lk',4,'Backend Lead',100,'Completed'),(3,'2024is001@stu.ucsc.cmb.ac.lk',1,'ML Model Engineer',0,'In Progress'),(4,'2024is001@stu.ucsc.cmb.ac.lk',3,'Firmware Developer',40,'In Progress'),(5,'2024is015@stu.ucsc.cmb.ac.lk',2,'Lead UI Designer',100,'Completed'),(6,'2024is032@stu.ucsc.cmb.ac.lk',3,'Network & Security Lead',35,'In Progress'),(26,'2024is058@stu.ucsc.cmb.ac.lk',6,'NLP Engineer',100,'In Progress'),(27,'2024is001@stu.ucsc.cmb.ac.lk',6,'Backend Developer',0,'In Progress'),(29,'2024is001@stu.ucsc.cmb.ac.lk',7,'Flutter Developer',0,'In Progress'),(30,'2024is078@stu.ucsc.cmb.ac.lk',7,'Firebase Engineer',100,'In Progress'),(32,'2024is044@stu.ucsc.cmb.ac.lk',8,'UI Designer',100,'Completed'),(33,'2024is078@stu.ucsc.cmb.ac.lk',9,'Backend Developer',100,'Completed'),(34,'2024is001@stu.ucsc.cmb.ac.lk',9,'Frontend Developer',100,'Completed'),(35,'2024is044@stu.ucsc.cmb.ac.lk',9,'DB Engineer',100,'Completed'),(38,'2024is058@stu.ucsc.cmb.ac.lk',12,'Mobile Developer',0,'In Progress'),(39,'2024is015@stu.ucsc.cmb.ac.lk',8,'UX Researcher',100,'Completed'),(40,'2024is032@stu.ucsc.cmb.ac.lk',4,'Security Engineer',100,'Completed'),(41,'2024is058@stu.ucsc.cmb.ac.lk',4,'Full-Stack Developer',100,'Completed'),(42,'2024is032@stu.ucsc.cmb.ac.lk',6,'Backend Engineer',0,'In Progress'),(46,'2024is078@stu.ucsc.cmb.ac.lk',6,'UI Developer',100,'In Progress'),(48,'2024is044@stu.ucsc.cmb.ac.lk',5,'Frontend Developer',100,'In Progress'),(50,'2024is091@stu.ucsc.cmb.ac.lk',5,'Backend Developer',100,'In Progress');
/*!40000 ALTER TABLE `student_projects` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `student_resume_items`
--

DROP TABLE IF EXISTS `student_resume_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `student_resume_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `resume_id` int NOT NULL,
  `item_type` enum('skill','portfolio_project','platform_project') COLLATE utf8mb4_general_ci NOT NULL,
  `item_reference_id` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_resume_item` (`resume_id`,`item_type`,`item_reference_id`),
  CONSTRAINT `fk_sri_resume` FOREIGN KEY (`resume_id`) REFERENCES `student_resumes` (`resume_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `student_resume_items`
--

LOCK TABLES `student_resume_items` WRITE;
/*!40000 ALTER TABLE `student_resume_items` DISABLE KEYS */;
INSERT INTO `student_resume_items` VALUES (1,1,'skill',1),(2,1,'skill',2),(3,1,'skill',3),(4,1,'skill',4),(5,1,'portfolio_project',1),(6,1,'portfolio_project',2),(7,2,'skill',8),(8,2,'skill',9),(9,2,'portfolio_project',4),(10,3,'skill',5),(11,3,'skill',7),(12,3,'portfolio_project',3);
/*!40000 ALTER TABLE `student_resume_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `student_resumes`
--

DROP TABLE IF EXISTS `student_resumes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `student_resumes` (
  `resume_id` int NOT NULL AUTO_INCREMENT,
  `student_email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `template_type` enum('modern','classic','minimal') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'modern',
  `resume_title` varchar(150) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Professional Software Engineer CV',
  `custom_summary` text COLLATE utf8mb4_general_ci,
  `is_primary` tinyint(1) NOT NULL DEFAULT '1',
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`resume_id`),
  KEY `idx_resume_student` (`student_email`),
  CONSTRAINT `fk_resume_student` FOREIGN KEY (`student_email`) REFERENCES `student` (`Email`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `student_resumes`
--

LOCK TABLES `student_resumes` WRITE;
/*!40000 ALTER TABLE `student_resumes` DISABLE KEYS */;
INSERT INTO `student_resumes` VALUES (1,'2024is058@stu.ucsc.cmb.ac.lk','modern','Full-Stack & Cloud Engineer CV','Results-driven undergraduate with hands-on experience in full-stack web architectures, microservices, and cloud deployment.',1,'2026-09-25 14:00:00'),(2,'2024is015@stu.ucsc.cmb.ac.lk','minimal','UI/UX Designer & Frontend CV','Creative UI/UX designer and frontend specialist dedicated to accessible design systems and intuitive user interfaces.',1,'2026-09-24 16:30:00'),(3,'2024is001@stu.ucsc.cmb.ac.lk','classic','Machine Learning & Mobile Dev CV','Passionate developer focusing on PyTorch deep learning models and cross-platform Flutter applications.',1,'2026-09-25 11:20:00');
/*!40000 ALTER TABLE `student_resumes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `student_saved_internships`
--

DROP TABLE IF EXISTS `student_saved_internships`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `student_saved_internships` (
  `student_email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `internship_id` int NOT NULL,
  `saved_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`student_email`,`internship_id`),
  KEY `idx_ssi_internship` (`internship_id`),
  CONSTRAINT `fk_ssi_internship` FOREIGN KEY (`internship_id`) REFERENCES `internships` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ssi_student` FOREIGN KEY (`student_email`) REFERENCES `student` (`Email`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `student_saved_internships`
--

LOCK TABLES `student_saved_internships` WRITE;
/*!40000 ALTER TABLE `student_saved_internships` DISABLE KEYS */;
INSERT INTO `student_saved_internships` VALUES ('2024is001@stu.ucsc.cmb.ac.lk',2,'2026-09-21 14:30:00'),('2024is015@stu.ucsc.cmb.ac.lk',1,'2026-09-20 09:15:00'),('2024is058@stu.ucsc.cmb.ac.lk',1,'2026-09-21 08:00:00'),('2024is058@stu.ucsc.cmb.ac.lk',2,'2026-09-22 10:30:00'),('2024is058@stu.ucsc.cmb.ac.lk',3,'2026-09-23 16:45:00');
/*!40000 ALTER TABLE `student_saved_internships` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `student_saved_projects`
--

DROP TABLE IF EXISTS `student_saved_projects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `student_saved_projects` (
  `student_email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `project_id` int NOT NULL,
  `saved_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`student_email`,`project_id`),
  KEY `idx_ssp_project` (`project_id`),
  CONSTRAINT `fk_ssp_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ssp_student` FOREIGN KEY (`student_email`) REFERENCES `student` (`Email`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `student_saved_projects`
--

LOCK TABLES `student_saved_projects` WRITE;
/*!40000 ALTER TABLE `student_saved_projects` DISABLE KEYS */;
INSERT INTO `student_saved_projects` VALUES ('2024is001@stu.ucsc.cmb.ac.lk',1,'2026-09-20 10:00:00'),('2024is015@stu.ucsc.cmb.ac.lk',2,'2026-09-21 16:20:00'),('2024is058@stu.ucsc.cmb.ac.lk',3,'2026-09-24 14:00:00'),('2024is058@stu.ucsc.cmb.ac.lk',4,'2026-09-23 11:15:00'),('2024is058@stu.ucsc.cmb.ac.lk',5,'2026-09-22 09:30:00');
/*!40000 ALTER TABLE `student_saved_projects` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `student_skills`
--

DROP TABLE IF EXISTS `student_skills`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `student_skills` (
  `id` int NOT NULL AUTO_INCREMENT,
  `Email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `skill_id` int NOT NULL,
  `initial_experience` int NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_student_skill` (`Email`,`skill_id`),
  KEY `idx_ss_skill` (`skill_id`),
  CONSTRAINT `fk_ss_skill` FOREIGN KEY (`skill_id`) REFERENCES `master_skills` (`skill_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ss_student` FOREIGN KEY (`Email`) REFERENCES `student` (`Email`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `student_skills`
--

LOCK TABLES `student_skills` WRITE;
/*!40000 ALTER TABLE `student_skills` DISABLE KEYS */;
INSERT INTO `student_skills` VALUES (1,'2024is058@stu.ucsc.cmb.ac.lk',1,2,'2026-09-22 08:00:00'),(2,'2024is058@stu.ucsc.cmb.ac.lk',2,3,'2026-09-22 08:00:00'),(3,'2024is058@stu.ucsc.cmb.ac.lk',3,2,'2026-09-22 08:00:00'),(4,'2024is058@stu.ucsc.cmb.ac.lk',4,1,'2026-09-22 08:00:00'),(5,'2024is078@stu.ucsc.cmb.ac.lk',5,3,'2026-09-22 08:00:00'),(6,'2024is078@stu.ucsc.cmb.ac.lk',6,2,'2026-09-22 08:00:00'),(7,'2024is078@stu.ucsc.cmb.ac.lk',7,1,'2026-09-22 08:00:00'),(8,'2024is015@stu.ucsc.cmb.ac.lk',8,3,'2026-09-22 08:00:00'),(9,'2024is015@stu.ucsc.cmb.ac.lk',9,2,'2026-09-22 08:00:00'),(10,'2024is015@stu.ucsc.cmb.ac.lk',10,3,'2026-09-22 08:00:00'),(11,'2024is032@stu.ucsc.cmb.ac.lk',11,1,'2026-09-22 08:00:00'),(12,'2024is032@stu.ucsc.cmb.ac.lk',12,2,'2026-09-22 08:00:00'),(13,'2024is001@stu.ucsc.cmb.ac.lk',13,1,'2026-09-22 08:00:00'),(14,'2024is044@stu.ucsc.cmb.ac.lk',14,2,'2026-09-22 08:00:00'),(15,'2024is091@stu.ucsc.cmb.ac.lk',6,2,'2026-09-25 10:20:10'),(16,'2024is091@stu.ucsc.cmb.ac.lk',15,2,'2026-09-25 10:20:10'),(17,'2024is091@stu.ucsc.cmb.ac.lk',16,1,'2026-09-25 10:20:10'),(18,'2024is091@stu.ucsc.cmb.ac.lk',8,1,'2026-09-25 10:20:10');
/*!40000 ALTER TABLE `student_skills` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `student_technologies`
--

DROP TABLE IF EXISTS `student_technologies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `student_technologies` (
  `technology_id` int unsigned NOT NULL AUTO_INCREMENT,
  `technology_name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`technology_id`),
  UNIQUE KEY `uq_technology_name` (`technology_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `student_technologies`
--

LOCK TABLES `student_technologies` WRITE;
/*!40000 ALTER TABLE `student_technologies` DISABLE KEYS */;
/*!40000 ALTER TABLE `student_technologies` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team_deadline_changes`
--

DROP TABLE IF EXISTS `team_deadline_changes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_deadline_changes` (
  `change_id` int NOT NULL AUTO_INCREMENT,
  `team_id` int NOT NULL,
  `old_deadline` date NOT NULL,
  `new_deadline` date NOT NULL,
  `reason` text COLLATE utf8mb4_general_ci NOT NULL,
  `changed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`change_id`),
  KEY `fk_tdc_team` (`team_id`),
  CONSTRAINT `fk_tdc_team` FOREIGN KEY (`team_id`) REFERENCES `org_teams` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_deadline_changes`
--

LOCK TABLES `team_deadline_changes` WRITE;
/*!40000 ALTER TABLE `team_deadline_changes` DISABLE KEYS */;
/*!40000 ALTER TABLE `team_deadline_changes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team_files`
--

DROP TABLE IF EXISTS `team_files`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_files` (
  `file_id` int NOT NULL AUTO_INCREMENT,
  `team_id` int NOT NULL,
  `task_id` int DEFAULT NULL,
  `uploaded_by` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `file_size` int NOT NULL DEFAULT '0',
  `mime_type` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`file_id`),
  KEY `fk_tf_team` (`team_id`),
  KEY `fk_tf_user` (`uploaded_by`),
  KEY `fk_team_files_task` (`task_id`),
  CONSTRAINT `fk_team_files_task` FOREIGN KEY (`task_id`) REFERENCES `team_tasks` (`task_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_team_files_team` FOREIGN KEY (`team_id`) REFERENCES `org_teams` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_team_files_user` FOREIGN KEY (`uploaded_by`) REFERENCES `user` (`Email`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_files`
--

LOCK TABLES `team_files` WRITE;
/*!40000 ALTER TABLE `team_files` DISABLE KEYS */;
/*!40000 ALTER TABLE `team_files` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team_final_reports`
--

DROP TABLE IF EXISTS `team_final_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_final_reports` (
  `report_id` int NOT NULL AUTO_INCREMENT,
  `team_id` int NOT NULL,
  `submitted_by` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `file_path` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `summary` text COLLATE utf8mb4_general_ci NOT NULL,
  `status` enum('submitted','accepted','changes_requested') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'submitted',
  `review_note` text COLLATE utf8mb4_general_ci,
  `submitted_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `reviewed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`report_id`),
  UNIQUE KEY `uq_team_final_report` (`team_id`),
  KEY `fk_tfr_student` (`submitted_by`),
  CONSTRAINT `fk_tfr_student` FOREIGN KEY (`submitted_by`) REFERENCES `student` (`Email`) ON DELETE CASCADE,
  CONSTRAINT `fk_tfr_team` FOREIGN KEY (`team_id`) REFERENCES `org_teams` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_final_reports`
--

LOCK TABLES `team_final_reports` WRITE;
/*!40000 ALTER TABLE `team_final_reports` DISABLE KEYS */;
INSERT INTO `team_final_reports` VALUES (1,4,'2024is078@stu.ucsc.cmb.ac.lk','Campus_Event_Final_Report.pdf','Assets/Uploads/final_reports/sample_final_report.pdf','Clubs can post events and students can book and cancel a place. All pages were tested with 3 clubs.','accepted',NULL,'2026-09-27 04:30:00','2026-09-29 15:00:00'),(2,3,'2024is044@stu.ucsc.cmb.ac.lk','Portfolio_Builder_Final_Report.pdf','Assets/Uploads/final_reports/sample_final_report.pdf','Students choose one of three templates, add their projects and share a link to their portfolio.','accepted',NULL,'2026-10-17 05:30:00','2026-10-19 16:00:00'),(3,1,'2024is078@stu.ucsc.cmb.ac.lk','Blood_Donation_Portal_Final_Report.pdf','Assets/Uploads/final_reports/sample_final_report.pdf','Donors register, hospitals post requests and the portal finds donors by blood group and city.','accepted',NULL,'2026-10-29 04:00:00','2026-10-31 14:00:00'),(4,6,'2024is091@stu.ucsc.cmb.ac.lk','Leaderboard_Builders_Final_Report.pdf','Assets/Uploads/final_reports/sample_final_report.pdf','The leaderboard reads pull requests, reviews and issues from the FOSS repositories every hour, gives points and shows the top contributors of the month. All three tasks are done and tested.','submitted',NULL,'2026-11-10 03:30:00',NULL);
/*!40000 ALTER TABLE `team_final_reports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team_messages`
--

DROP TABLE IF EXISTS `team_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_messages` (
  `message_id` int NOT NULL AUTO_INCREMENT,
  `team_id` int NOT NULL,
  `sender_email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `message` text COLLATE utf8mb4_general_ci NOT NULL,
  `sent_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`message_id`),
  KEY `fk_tmmsg_team` (`team_id`),
  KEY `fk_tmmsg_user` (`sender_email`),
  CONSTRAINT `fk_tmmsg_team` FOREIGN KEY (`team_id`) REFERENCES `org_teams` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tmmsg_user` FOREIGN KEY (`sender_email`) REFERENCES `user` (`Email`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_messages`
--

LOCK TABLES `team_messages` WRITE;
/*!40000 ALTER TABLE `team_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `team_messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team_tasks`
--

DROP TABLE IF EXISTS `team_tasks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_tasks` (
  `task_id` int NOT NULL AUTO_INCREMENT,
  `team_id` int NOT NULL,
  `assigned_to` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `title` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `description` text COLLATE utf8mb4_general_ci,
  `due_date` date DEFAULT NULL,
  `status` varchar(30) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Todo',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`task_id`),
  KEY `fk_tt_team` (`team_id`),
  KEY `fk_tt_student` (`assigned_to`),
  CONSTRAINT `fk_tt_student` FOREIGN KEY (`assigned_to`) REFERENCES `student` (`Email`) ON DELETE SET NULL,
  CONSTRAINT `fk_tt_team` FOREIGN KEY (`team_id`) REFERENCES `org_teams` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_tasks`
--

LOCK TABLES `team_tasks` WRITE;
/*!40000 ALTER TABLE `team_tasks` DISABLE KEYS */;
INSERT INTO `team_tasks` VALUES (1,4,'2024is044@stu.ucsc.cmb.ac.lk','Design the event database','Tables for events, clubs and registrations.','2026-09-05','Done','2026-11-10 18:02:30'),(2,4,'2024is078@stu.ucsc.cmb.ac.lk','Event booking backend','Register for an event and cancel a booking.','2026-09-15','Done','2026-11-10 18:02:30'),(3,4,'2024is001@stu.ucsc.cmb.ac.lk','Event pages','Event list, details page and the club admin page.','2026-09-22','Done','2026-11-10 18:02:30'),(4,3,'2024is015@stu.ucsc.cmb.ac.lk','User research','Talk to 6 students about what a portfolio needs.','2026-09-25','Done','2026-11-10 18:02:30'),(5,3,'2024is044@stu.ucsc.cmb.ac.lk','Portfolio templates','Three templates in Figma.','2026-10-05','Done','2026-11-10 18:02:30'),(6,3,'2024is044@stu.ucsc.cmb.ac.lk','Template builder','Build the templates with React.','2026-10-15','Done','2026-11-10 18:02:30'),(7,1,'2024is078@stu.ucsc.cmb.ac.lk','Donor and request API','Donor sign-up and blood request endpoints.','2026-10-10','Done','2026-11-10 18:02:30'),(8,1,'2024is032@stu.ucsc.cmb.ac.lk','Security check','Login, roles and input checks.','2026-10-20','Done','2026-11-10 18:02:30'),(9,1,'2024is058@stu.ucsc.cmb.ac.lk','Donor search page','Search donors by blood group and city.','2026-10-25','Done','2026-11-10 18:02:30'),(10,5,'2024is058@stu.ucsc.cmb.ac.lk','Collect FAQ data','Questions and answers from the student help desk.','2026-10-30','Done','2026-11-10 18:02:30'),(11,5,'2024is078@stu.ucsc.cmb.ac.lk','Chat window design','Figma design of the chat window.','2026-11-05','Done','2026-11-10 18:02:30'),(12,5,'2024is001@stu.ucsc.cmb.ac.lk','Chatbot API','Flask API that answers a question.','2026-11-25','In Progress','2026-11-10 18:02:30'),(13,5,'2024is032@stu.ucsc.cmb.ac.lk','Connect the chat to the API','Send the question and show the answer.','2026-12-05','Todo','2026-11-10 18:02:30'),(14,2,'2024is078@stu.ucsc.cmb.ac.lk','Firebase setup','Project, login and the attendance collection.','2026-10-20','Done','2026-11-10 18:02:30'),(15,2,'2024is001@stu.ucsc.cmb.ac.lk','QR code scanner','Scan the lecture QR code and save the attendance.','2026-11-01','In Progress','2026-11-10 18:02:30'),(16,6,'2024is091@stu.ucsc.cmb.ac.lk','Collect GitHub contributions','Read pull requests and reviews from the FOSS repos.','2026-11-02','Done','2026-11-10 18:17:13'),(17,6,'2024is091@stu.ucsc.cmb.ac.lk','Points and ranking rules','Points for a pull request, a review and an issue.','2026-11-05','Done','2026-11-10 18:17:13'),(18,6,'2024is044@stu.ucsc.cmb.ac.lk','Leaderboard page','Top contributors this month with their points.','2026-11-08','Done','2026-11-10 18:17:13');
/*!40000 ALTER TABLE `team_tasks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `university_faculties`
--

DROP TABLE IF EXISTS `university_faculties`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `university_faculties` (
  `domain` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `University` varchar(150) COLLATE utf8mb4_general_ci NOT NULL,
  `faculty` varchar(150) COLLATE utf8mb4_general_ci NOT NULL,
  `Location` varchar(150) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `Status` varchar(20) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Active',
  PRIMARY KEY (`domain`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `university_faculties`
--

LOCK TABLES `university_faculties` WRITE;
/*!40000 ALTER TABLE `university_faculties` DISABLE KEYS */;
INSERT INTO `university_faculties` VALUES ('eng.mrt.ac.lk','University of Moratuwa','Faculty of Engineering','Katubedda, Moratuwa','Active'),('eng.pdn.ac.lk','University of Peradeniya','Faculty of Engineering','Peradeniya, Kandy','Active'),('fas.sjp.ac.lk','University of Sri Jayewardenepura','Faculty of Applied Sciences','Nugegoda','Active'),('fct.kln.ac.lk','University of Kelaniya','Faculty of Computing and Technology','Kelaniya','Active'),('itfac.mrt.ac.lk','University of Moratuwa','Faculty of Information Technology','Katubedda, Moratuwa','Active'),('sliit.lk','SLIIT','Faculty of Computing','Malabe','Hold'),('stu.ucsc.cmb.ac.lk','University OF Colombo','School Of Computing','colombo 7','Active');
/*!40000 ALTER TABLE `university_faculties` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `universityemails`
--

DROP TABLE IF EXISTS `universityemails`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `universityemails` (
  `University` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `no` int NOT NULL AUTO_INCREMENT,
  `faculty` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `emailEx` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `Status` varchar(10) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'De-Active',
  `Location` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  PRIMARY KEY (`no`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `universityemails`
--

LOCK TABLES `universityemails` WRITE;
/*!40000 ALTER TABLE `universityemails` DISABLE KEYS */;
INSERT INTO `universityemails` VALUES ('University OF Colombo',1,'School Of Computing','stu.ucsc.cmb.ac.lk','Active','colombo 7'),('University of Moratuwa',2,'Faculty of Information Technology','itfac.mrt.ac.lk','Active','Katubedda, Moratuwa'),('University of Moratuwa',3,'Faculty of Engineering','eng.mrt.ac.lk','Active','Katubedda, Moratuwa'),('University of Kelaniya',4,'Faculty of Computing and Technology','fct.kln.ac.lk','Active','Kelaniya'),('University of Peradeniya',5,'Faculty of Engineering','eng.pdn.ac.lk','Active','Peradeniya, Kandy'),('University of Sri Jayewardenepura',6,'Faculty of Applied Sciences','fas.sjp.ac.lk','Active','Nugegoda'),('SLIIT',7,'Faculty of Computing','sliit.lk','Hold','Malabe');
/*!40000 ALTER TABLE `universityemails` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user`
--

DROP TABLE IF EXISTS `user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user` (
  `Email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `password` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `role` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'De-Active',
  `verification_code` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`Email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user`
--

LOCK TABLES `user` WRITE;
/*!40000 ALTER TABLE `user` DISABLE KEYS */;
INSERT INTO `user` VALUES ('2024is001@stu.ucsc.cmb.ac.lk','7110eda4d09e062aa5e4a390b0a572ac0d2c0220','student','Active','','2026-08-20 04:30:00'),('2024is015@stu.ucsc.cmb.ac.lk','7110eda4d09e062aa5e4a390b0a572ac0d2c0220','student','Active','','2026-08-20 05:00:00'),('2024is032@stu.ucsc.cmb.ac.lk','7110eda4d09e062aa5e4a390b0a572ac0d2c0220','student','Active','','2026-08-21 03:20:00'),('2024is044@stu.ucsc.cmb.ac.lk','7110eda4d09e062aa5e4a390b0a572ac0d2c0220','student','Active','','2026-08-21 04:10:00'),('2024is052@stu.ucsc.cmb.ac.lk','7110eda4d09e062aa5e4a390b0a572ac0d2c0220','organization','Active','','2026-08-19 02:56:27'),('2024is058@stu.ucsc.cmb.ac.lk','7110eda4d09e062aa5e4a390b0a572ac0d2c0220','student','Active','','2026-08-20 02:24:58'),('2024is078@stu.ucsc.cmb.ac.lk','7110eda4d09e062aa5e4a390b0a572ac0d2c0220','student','Active','','2026-09-22 02:24:58'),('2024is091@stu.ucsc.cmb.ac.lk','7110eda4d09e062aa5e4a390b0a572ac0d2c0220','student','Active','','2026-08-21 22:30:00'),('admin.sarath@skillbridge.lk','7110eda4d09e062aa5e4a390b0a572ac0d2c0220','admin','Active','','2026-08-19 04:00:00'),('careers@virtusa.com','7110eda4d09e062aa5e4a390b0a572ac0d2c0220','company','Active','','2026-08-15 03:30:00'),('foss@sliit.lk','7110eda4d09e062aa5e4a390b0a572ac0d2c0220','organization','Active','','2026-08-25 07:45:00'),('harithainduwara05@gmail.com','7110eda4d09e062aa5e4a390b0a572ac0d2c0220','student','Active','705335','2026-09-25 04:33:16'),('hr@company.com','7110eda4d09e062aa5e4a390b0a572ac0d2c0220','company','Active','','2026-07-05 13:00:00'),('ieee@ucsc.cmb.ac.lk','7110eda4d09e062aa5e4a390b0a572ac0d2c0220','organization','Active','','2026-08-22 06:15:00'),('lasithperera2004@gmail.com','b72f270c135d0601e51aaa6962a05bc15eea2d50','student','Active','','2026-09-26 16:34:27'),('recruitment@wso2.com','7110eda4d09e062aa5e4a390b0a572ac0d2c0220','company','Active','','2026-08-16 05:00:00'),('rotaract@ucsc.cmb.ac.lk','7110eda4d09e062aa5e4a390b0a572ac0d2c0220','organization','Active','','2026-08-24 09:20:00'),('skillbridge62@gmail.com','7110eda4d09e062aa5e4a390b0a572ac0d2c0220','admin','Active','','2026-08-18 13:21:43'),('talent@ifs.com','7110eda4d09e062aa5e4a390b0a572ac0d2c0220','company','Active','','2026-08-17 08:30:00');
/*!40000 ALTER TABLE `user` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Temporary view structure for view `v_internships_full`
--

DROP TABLE IF EXISTS `v_internships_full`;
/*!50001 DROP VIEW IF EXISTS `v_internships_full`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_internships_full` AS SELECT 
 1 AS `id`,
 1 AS `title`,
 1 AS `company_name`,
 1 AS `company_email`,
 1 AS `company_location`,
 1 AS `company_logo`,
 1 AS `industry_name`,
 1 AS `logo_text`,
 1 AS `logo_style`,
 1 AS `duration_value`,
 1 AS `duration_unit`,
 1 AS `duration_formatted`,
 1 AS `deadline_date`,
 1 AS `deadline_formatted`,
 1 AS `description`,
 1 AS `cover_image`,
 1 AS `academic_year`,
 1 AS `experience_level`,
 1 AS `vacancies`,
 1 AS `internship_type`,
 1 AS `work_mode`,
 1 AS `location`,
 1 AS `start_date`,
 1 AS `paid_status`,
 1 AS `stipend`,
 1 AS `responsibilities`,
 1 AS `benefits`,
 1 AS `supporting_document`,
 1 AS `created_at`,
 1 AS `tech_tags`*/;
SET character_set_client = @saved_cs_client;

--
-- Temporary view structure for view `v_projects_full`
--

DROP TABLE IF EXISTS `v_projects_full`;
/*!50001 DROP VIEW IF EXISTS `v_projects_full`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_projects_full` AS SELECT 
 1 AS `id`,
 1 AS `title`,
 1 AS `company_name`,
 1 AS `organization_email`,
 1 AS `icon`,
 1 AS `category_name`,
 1 AS `difficulty`,
 1 AS `duration_weeks`,
 1 AS `members`,
 1 AS `preferred_year`,
 1 AS `deadline`,
 1 AS `visibility`,
 1 AS `status`,
 1 AS `posted_at`,
 1 AS `description`,
 1 AS `learning_objectives`,
 1 AS `expected_outcomes`,
 1 AS `skills`*/;
SET character_set_client = @saved_cs_client;

--
-- Temporary view structure for view `v_student_profile_full`
--

DROP TABLE IF EXISTS `v_student_profile_full`;
/*!50001 DROP VIEW IF EXISTS `v_student_profile_full`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_student_profile_full` AS SELECT 
 1 AS `Email`,
 1 AS `full_name`,
 1 AS `academic_year`,
 1 AS `degree_name`,
 1 AS `faculty_name`,
 1 AS `university_name`,
 1 AS `campus_location`,
 1 AS `profile_image`,
 1 AS `bio`,
 1 AS `github`,
 1 AS `linkedin`,
 1 AS `website`,
 1 AS `account_status`,
 1 AS `registered_at`*/;
SET character_set_client = @saved_cs_client;

--
-- Temporary view structure for view `v_student_proposals_full`
--

DROP TABLE IF EXISTS `v_student_proposals_full`;
/*!50001 DROP VIEW IF EXISTS `v_student_proposals_full`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_student_proposals_full` AS SELECT 
 1 AS `proposal_id`,
 1 AS `project_id`,
 1 AS `project_title`,
 1 AS `organization_name`,
 1 AS `student_email`,
 1 AS `student_name`,
 1 AS `proposal_title`,
 1 AS `target_role`,
 1 AS `introduction`,
 1 AS `solution_approach`,
 1 AS `portfolio_attachment`,
 1 AS `proposal_status`,
 1 AS `feedback_message`,
 1 AS `submitted_at`,
 1 AS `reviewed_at`,
 1 AS `technologies`*/;
SET character_set_client = @saved_cs_client;

--
-- Temporary view structure for view `v_student_skills_computed`
--

DROP TABLE IF EXISTS `v_student_skills_computed`;
/*!50001 DROP VIEW IF EXISTS `v_student_skills_computed`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_student_skills_computed` AS SELECT 
 1 AS `id`,
 1 AS `student_email`,
 1 AS `skill_name`,
 1 AS `category_name`,
 1 AS `initial_experience`,
 1 AS `created_at`,
 1 AS `total_experience_years`,
 1 AS `level`,
 1 AS `percentage`*/;
SET character_set_client = @saved_cs_client;

--
-- Final view structure for view `v_internships_full`
--

/*!50001 DROP VIEW IF EXISTS `v_internships_full`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_internships_full` AS select `i`.`id` AS `id`,`i`.`title` AS `title`,`c`.`Name` AS `company_name`,`i`.`company_email` AS `company_email`,`c`.`location` AS `company_location`,`c`.`profile_img` AS `company_logo`,`ind`.`industry_name` AS `industry_name`,`i`.`logo_text` AS `logo_text`,`i`.`logo_style` AS `logo_style`,`i`.`duration_value` AS `duration_value`,`i`.`duration_unit` AS `duration_unit`,concat(`i`.`duration_value`,' ',`i`.`duration_unit`,if((`i`.`duration_value` > 1),'s','')) AS `duration_formatted`,`i`.`deadline_date` AS `deadline_date`,date_format(`i`.`deadline_date`,'%b %d, %Y') AS `deadline_formatted`,`i`.`description` AS `description`,`i`.`cover_image` AS `cover_image`,`i`.`academic_year` AS `academic_year`,`i`.`experience_level` AS `experience_level`,`i`.`vacancies` AS `vacancies`,`i`.`internship_type` AS `internship_type`,`i`.`work_mode` AS `work_mode`,`i`.`location` AS `location`,`i`.`start_date` AS `start_date`,`i`.`paid_status` AS `paid_status`,`i`.`stipend` AS `stipend`,`i`.`responsibilities` AS `responsibilities`,`i`.`benefits` AS `benefits`,`i`.`supporting_document` AS `supporting_document`,`i`.`created_at` AS `created_at`,(select group_concat(`t`.`tag_name` order by `t`.`tag_name` ASC separator ', ') from (`internship_tech_tag_map` `tm` join `internship_tech_tags` `t` on((`tm`.`tag_id` = `t`.`tag_id`))) where (`tm`.`internship_id` = `i`.`id`)) AS `tech_tags` from ((`internships` `i` left join `company` `c` on((`i`.`company_email` = `c`.`Email`))) left join `internship_industries` `ind` on((`i`.`industry_id` = `ind`.`industry_id`))) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_projects_full`
--

/*!50001 DROP VIEW IF EXISTS `v_projects_full`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_projects_full` AS select `p`.`id` AS `id`,`p`.`title` AS `title`,`o`.`Name` AS `company_name`,`p`.`organization_email` AS `organization_email`,`p`.`icon` AS `icon`,`c`.`category_name` AS `category_name`,`p`.`difficulty` AS `difficulty`,`p`.`duration_weeks` AS `duration_weeks`,`p`.`members` AS `members`,`p`.`preferred_year` AS `preferred_year`,`p`.`deadline` AS `deadline`,`p`.`visibility` AS `visibility`,`p`.`status` AS `status`,`p`.`posted_at` AS `posted_at`,`p`.`description` AS `description`,`p`.`learning_objectives` AS `learning_objectives`,`p`.`expected_outcomes` AS `expected_outcomes`,(select group_concat(`project_skills`.`skill_name` separator ', ') from `project_skills` where (`project_skills`.`project_id` = `p`.`id`)) AS `skills` from ((`projects` `p` left join `organization` `o` on((`p`.`organization_email` = `o`.`Email`))) left join `project_categories` `c` on((`p`.`category_id` = `c`.`category_id`))) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_student_profile_full`
--

/*!50001 DROP VIEW IF EXISTS `v_student_profile_full`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_student_profile_full` AS select `s`.`Email` AS `Email`,`s`.`Name` AS `full_name`,`s`.`year` AS `academic_year`,`d`.`degree_name` AS `degree_name`,`uf`.`faculty` AS `faculty_name`,`uf`.`University` AS `university_name`,`uf`.`Location` AS `campus_location`,`s`.`profile_image` AS `profile_image`,`s`.`bio` AS `bio`,`s`.`github` AS `github`,`s`.`linkedin` AS `linkedin`,`s`.`website` AS `website`,`u`.`status` AS `account_status`,`u`.`created_at` AS `registered_at` from (((`student` `s` join `user` `u` on((`s`.`Email` = `u`.`Email`))) left join `degrees` `d` on((`s`.`degree_id` = `d`.`degree_id`))) left join `university_faculties` `uf` on((`s`.`domain` = `uf`.`domain`))) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_student_proposals_full`
--

/*!50001 DROP VIEW IF EXISTS `v_student_proposals_full`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_student_proposals_full` AS select `pp`.`proposal_id` AS `proposal_id`,`pp`.`project_id` AS `project_id`,`p`.`title` AS `project_title`,`o`.`Name` AS `organization_name`,`pp`.`student_email` AS `student_email`,`s`.`Name` AS `student_name`,`pp`.`proposal_title` AS `proposal_title`,`pp`.`target_role` AS `target_role`,`pp`.`introduction` AS `introduction`,`pp`.`solution_approach` AS `solution_approach`,`pp`.`portfolio_attachment` AS `portfolio_attachment`,`pp`.`status` AS `proposal_status`,`pp`.`feedback_message` AS `feedback_message`,`pp`.`submitted_at` AS `submitted_at`,`pp`.`reviewed_at` AS `reviewed_at`,(select group_concat(`proposal_skills`.`skill_name` separator ', ') from `proposal_skills` where (`proposal_skills`.`proposal_id` = `pp`.`proposal_id`)) AS `technologies` from (((`project_proposals` `pp` join `projects` `p` on((`pp`.`project_id` = `p`.`id`))) join `organization` `o` on((`p`.`organization_email` = `o`.`Email`))) join `student` `s` on((`pp`.`student_email` = `s`.`Email`))) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_student_skills_computed`
--

/*!50001 DROP VIEW IF EXISTS `v_student_skills_computed`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_student_skills_computed` AS select `ss`.`id` AS `id`,`ss`.`Email` AS `student_email`,`ms`.`skill_name` AS `skill_name`,`sc`.`category_name` AS `category_name`,`ss`.`initial_experience` AS `initial_experience`,`ss`.`created_at` AS `created_at`,(`ss`.`initial_experience` + timestampdiff(YEAR,`ss`.`created_at`,now())) AS `total_experience_years`,(case when ((`ss`.`initial_experience` + timestampdiff(YEAR,`ss`.`created_at`,now())) <= 1) then 'Beginner' when ((`ss`.`initial_experience` + timestampdiff(YEAR,`ss`.`created_at`,now())) <= 3) then 'Intermediate' when ((`ss`.`initial_experience` + timestampdiff(YEAR,`ss`.`created_at`,now())) <= 5) then 'Advanced' else 'Expert' end) AS `level`,(case when ((`ss`.`initial_experience` + timestampdiff(YEAR,`ss`.`created_at`,now())) <= 1) then 40 when ((`ss`.`initial_experience` + timestampdiff(YEAR,`ss`.`created_at`,now())) <= 3) then 60 when ((`ss`.`initial_experience` + timestampdiff(YEAR,`ss`.`created_at`,now())) <= 5) then 80 else 95 end) AS `percentage` from ((`student_skills` `ss` join `master_skills` `ms` on((`ss`.`skill_id` = `ms`.`skill_id`))) left join `skill_categories` `sc` on((`ms`.`category_id` = `sc`.`category_id`))) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-06 23:20:49
