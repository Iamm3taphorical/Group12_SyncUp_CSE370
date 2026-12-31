-- =========================================================
-- STUDY GROUP MANAGEMENT SYSTEM (Compact 4-Module Schema)
-- Consolidated 11-Table Relational Schema (EER-Aligned)
-- =========================================================

DROP DATABASE IF EXISTS StudyGroupManagement;
CREATE DATABASE StudyGroupManagement
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE StudyGroupManagement;

-- =========================================================
-- 1. COURSE
-- =========================================================
CREATE TABLE COURSE (
    Course_ID INT AUTO_INCREMENT PRIMARY KEY,
    Course_Code VARCHAR(20) NOT NULL UNIQUE,
    Course_Name VARCHAR(100) NOT NULL UNIQUE,
    Credits DECIMAL(3,1) NOT NULL DEFAULT 3.0,
    CONSTRAINT CK_Course_Credits CHECK (Credits > 0)
);

-- =========================================================
-- 2. STUDENT
-- =========================================================
CREATE TABLE STUDENT (
    Student_ID VARCHAR(20) PRIMARY KEY,
    FName VARCHAR(50) NOT NULL,
    LName VARCHAR(50) NOT NULL,
    Email VARCHAR(100) NOT NULL UNIQUE,
    Password VARCHAR(255) NOT NULL,
    Phone VARCHAR(20) DEFAULT NULL
);

-- =========================================================
-- 3. ENROLLMENT (M:N STUDENT <-> COURSE)
-- =========================================================
CREATE TABLE ENROLLMENT (
    Student_ID VARCHAR(20) NOT NULL,
    Course_ID INT NOT NULL,
    PRIMARY KEY (Student_ID, Course_ID),
    CONSTRAINT FK_Enrollment_Student FOREIGN KEY (Student_ID)
        REFERENCES STUDENT(Student_ID) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT FK_Enrollment_Course FOREIGN KEY (Course_ID)
        REFERENCES COURSE(Course_ID) ON DELETE CASCADE ON UPDATE CASCADE
);

-- =========================================================
-- 4. STUDY_GROUP
-- =========================================================
CREATE TABLE STUDY_GROUP (
    Group_ID INT AUTO_INCREMENT PRIMARY KEY,
    Group_Name VARCHAR(100) NOT NULL,
    Description TEXT,
    Visibility ENUM('Public', 'Private') NOT NULL DEFAULT 'Public',
    Created_At DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    Course_ID INT NOT NULL,
    Created_By VARCHAR(20) NOT NULL,
    CONSTRAINT FK_StudyGroup_Course FOREIGN KEY (Course_ID)
        REFERENCES COURSE(Course_ID) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT FK_StudyGroup_Creator FOREIGN KEY (Created_By)
        REFERENCES STUDENT(Student_ID) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT UQ_StudyGroup_Course_Name UNIQUE (Course_ID, Group_Name)
);

-- =========================================================
-- 5. GROUP_MEMBER (M:N STUDENT <-> STUDY_GROUP)
-- =========================================================
CREATE TABLE GROUP_MEMBER (
    Student_ID VARCHAR(20) NOT NULL,
    Group_ID INT NOT NULL,
    Role ENUM('Admin', 'Member') NOT NULL DEFAULT 'Member',
    Joined_At DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    Status ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
    PRIMARY KEY (Student_ID, Group_ID),
    CONSTRAINT FK_GroupMember_Student FOREIGN KEY (Student_ID)
        REFERENCES STUDENT(Student_ID) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT FK_GroupMember_Group FOREIGN KEY (Group_ID)
        REFERENCES STUDY_GROUP(Group_ID) ON DELETE CASCADE ON UPDATE CASCADE
);

-- =========================================================
-- 6. JOIN_REQUEST
-- =========================================================
CREATE TABLE JOIN_REQUEST (
    Request_ID INT AUTO_INCREMENT PRIMARY KEY,
    Request_Date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    Status ENUM('Pending', 'Accepted', 'Rejected') NOT NULL DEFAULT 'Pending',
    Student_ID VARCHAR(20) NOT NULL,
    Group_ID INT NOT NULL,
    CONSTRAINT FK_JoinRequest_Student FOREIGN KEY (Student_ID)
        REFERENCES STUDENT(Student_ID) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT FK_JoinRequest_Group FOREIGN KEY (Group_ID)
        REFERENCES STUDY_GROUP(Group_ID) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT UQ_JoinRequest_Student_Group UNIQUE (Student_ID, Group_ID)
);

-- =========================================================
-- 7. RESOURCE (Superclass)
-- =========================================================
CREATE TABLE RESOURCE (
    Resource_ID INT AUTO_INCREMENT PRIMARY KEY,
    Title VARCHAR(200) NOT NULL,
    Description TEXT,
    Uploaded_At DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    Student_ID VARCHAR(20) NOT NULL,
    CONSTRAINT FK_Resource_Student FOREIGN KEY (Student_ID)
        REFERENCES STUDENT(Student_ID) ON DELETE CASCADE ON UPDATE CASCADE
);

-- =========================================================
-- 8. UPLOADED_FILE (Disjoint Subclass of RESOURCE)
-- =========================================================
CREATE TABLE UPLOADED_FILE (
    Resource_ID INT PRIMARY KEY,
    File_URL VARCHAR(500) NOT NULL,
    File_Type VARCHAR(50) NOT NULL,
    CONSTRAINT FK_UploadedFile_Resource FOREIGN KEY (Resource_ID)
        REFERENCES RESOURCE(Resource_ID) ON DELETE CASCADE ON UPDATE CASCADE
);

-- =========================================================
-- 9. EXTERNAL_LINK (Disjoint Subclass of RESOURCE)
-- =========================================================
CREATE TABLE EXTERNAL_LINK (
    Resource_ID INT PRIMARY KEY,
    URL VARCHAR(500) NOT NULL,
    Platform VARCHAR(100) NOT NULL,
    CONSTRAINT FK_ExternalLink_Resource FOREIGN KEY (Resource_ID)
        REFERENCES RESOURCE(Resource_ID) ON DELETE CASCADE ON UPDATE CASCADE
);

-- =========================================================
-- 10. STUDY_GROUP_RESOURCE (M:N STUDY_GROUP <-> RESOURCE)
-- =========================================================
CREATE TABLE STUDY_GROUP_RESOURCE (
    Group_ID INT NOT NULL,
    Resource_ID INT NOT NULL,
    PRIMARY KEY (Group_ID, Resource_ID),
    CONSTRAINT FK_SGR_Group FOREIGN KEY (Group_ID)
        REFERENCES STUDY_GROUP(Group_ID) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT FK_SGR_Resource FOREIGN KEY (Resource_ID)
        REFERENCES RESOURCE(Resource_ID) ON DELETE CASCADE ON UPDATE CASCADE
);

-- =========================================================
-- 11. STUDY_SESSION
-- =========================================================
CREATE TABLE STUDY_SESSION (
    Session_ID INT AUTO_INCREMENT PRIMARY KEY,
    Topic VARCHAR(200) NOT NULL,
    Date DATE NOT NULL,
    Start_Time TIME NOT NULL,
    Duration INT NOT NULL,
    Meeting_Link VARCHAR(500) DEFAULT NULL,
    Platform VARCHAR(100) NOT NULL DEFAULT 'Google Meet',
    Status ENUM('Scheduled', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Scheduled',
    Student_ID VARCHAR(20) NOT NULL,
    Group_ID INT NOT NULL,
    CONSTRAINT CK_Session_Duration CHECK (Duration > 0),
    CONSTRAINT FK_Session_Student FOREIGN KEY (Student_ID)
        REFERENCES STUDENT(Student_ID) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT FK_Session_Group FOREIGN KEY (Group_ID)
        REFERENCES STUDY_GROUP(Group_ID) ON DELETE CASCADE ON UPDATE CASCADE
);

-- =========================================================
-- INDEXES
-- =========================================================
CREATE INDEX idx_study_group_course ON STUDY_GROUP(Course_ID);
CREATE INDEX idx_study_group_creator ON STUDY_GROUP(Created_By);
CREATE INDEX idx_group_member_group ON GROUP_MEMBER(Group_ID);
CREATE INDEX idx_join_request_group ON JOIN_REQUEST(Group_ID);
CREATE INDEX idx_resource_student ON RESOURCE(Student_ID);
CREATE INDEX idx_study_session_group ON STUDY_SESSION(Group_ID);
CREATE INDEX idx_study_session_date ON STUDY_SESSION(Date);

-- =========================================================
-- TRIGGERS: Enforce Disjoint (d) Specialization on RESOURCE
-- =========================================================
DELIMITER //

CREATE TRIGGER trg_uploaded_file_disjoint
BEFORE INSERT ON UPLOADED_FILE
FOR EACH ROW
BEGIN
    IF EXISTS (SELECT 1 FROM EXTERNAL_LINK WHERE Resource_ID = NEW.Resource_ID) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Disjoint constraint violated: Resource already exists in EXTERNAL_LINK.';
    END IF;
END //

CREATE TRIGGER trg_external_link_disjoint
BEFORE INSERT ON EXTERNAL_LINK
FOR EACH ROW
BEGIN
    IF EXISTS (SELECT 1 FROM UPLOADED_FILE WHERE Resource_ID = NEW.Resource_ID) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Disjoint constraint violated: Resource already exists in UPLOADED_FILE.';
    END IF;
END //

DELIMITER ;

-- =========================================================
-- SEED DATA (Clean & Realistic for Demo)
-- =========================================================

-- Courses
INSERT INTO COURSE (Course_Code, Course_Name, Credits) VALUES
('CSE370', 'Database Systems', 3.0),
('CSE221', 'Algorithms', 3.0),
('CSE331', 'Data Structures', 3.0),
('CSE420', 'Compiler Design', 3.0);

-- Students (Demo password: 'pass' for students, 'admin123' for System Admin)
INSERT INTO STUDENT (Student_ID, FName, LName, Email, Password, Phone) VALUES
('admin', 'System', 'Admin', 'admin@syncup.edu', 'admin123', '01700000000'),
('2021001', 'Kabya', 'Rahman', 'kabya@g.bracu.ac.bd', 'pass', '01711000001'),
('2021002', 'Ariana', 'Islam', 'ariana@g.bracu.ac.bd', 'pass', '01711000002'),
('2021003', 'Mahir', 'Ahmed', 'mahir@g.bracu.ac.bd', 'pass', '01711000003'),
('2021004', 'Nadia', 'Karim', 'nadia@g.bracu.ac.bd', 'pass', '01711000004');

-- Enrollments
INSERT INTO ENROLLMENT (Student_ID, Course_ID) VALUES
('2021001', 1),
('2021001', 2),
('2021002', 1),
('2021002', 3),
('2021003', 1),
('2021003', 2),
('2021004', 2),
('2021004', 4);

-- Study Groups
INSERT INTO STUDY_GROUP (Group_Name, Description, Visibility, Course_ID, Created_By) VALUES
('DB Warriors', 'Focused on EER modeling, normalization, SQL joins, and indexing for CSE370.', 'Public', 1, '2021001'),
('Algo Architects', 'Weekly dynamic programming, graph algorithms, and midterm prep.', 'Public', 2, '2021003'),
('SQL Schema Lab', 'Private study pod for final project schema design and query optimization.', 'Private', 1, '2021002');

-- Group Members
INSERT INTO GROUP_MEMBER (Student_ID, Group_ID, Role, Status) VALUES
('2021001', 1, 'Admin', 'Active'),
('2021002', 1, 'Member', 'Active'),
('2021003', 2, 'Admin', 'Active'),
('2021001', 2, 'Member', 'Active'),
('2021002', 3, 'Admin', 'Active');

-- Join Requests
INSERT INTO JOIN_REQUEST (Status, Student_ID, Group_ID) VALUES
('Pending', '2021003', 1),
('Pending', '2021004', 2),
('Accepted', '2021002', 1);

-- Resources (Superclass)
INSERT INTO RESOURCE (Title, Description, Student_ID) VALUES
('Normalization Cheat Sheet (1NF to BCNF)', 'Concise lecture summary with worked functional dependency examples.', '2021001'),
('EER to Relational Schema Mapping Video', 'Step-by-step walkthrough covering disjoint subclasses and M:N tables.', '2021002'),
('Dynamic Programming Patterns PDF', 'Top 15 DP problem templates with state transition tables.', '2021003'),
('SQL Interactive Practice Sandbox', 'Curated GitHub repository of JOIN and subquery exercises.', '2021001');

-- Disjoint Subclass 1: UPLOADED_FILE
INSERT INTO UPLOADED_FILE (Resource_ID, File_URL, File_Type) VALUES
(1, 'https://example.com/files/normalization-cheatsheet.pdf', 'PDF'),
(3, 'https://example.com/files/dp-patterns.pdf', 'PDF');

-- Disjoint Subclass 2: EXTERNAL_LINK
INSERT INTO EXTERNAL_LINK (Resource_ID, URL, Platform) VALUES
(2, 'https://www.youtube.com/watch?v=eer-mapping-demo', 'YouTube'),
(4, 'https://github.com/syncup-cse370/sql-practice', 'GitHub');

-- Link Resources to Study Groups (STUDY_GROUP_RESOURCE)
INSERT INTO STUDY_GROUP_RESOURCE (Group_ID, Resource_ID) VALUES
(1, 1),
(1, 2),
(1, 4),
(2, 3),
(3, 1);

-- Study Sessions
INSERT INTO STUDY_SESSION (Topic, Date, Start_Time, Duration, Meeting_Link, Platform, Status, Student_ID, Group_ID) VALUES
('BCNF Decomposition & Trigger Practice', '2026-12-20', '19:00:00', 90, 'https://meet.google.com/dbw-cse370-01', 'Google Meet', 'Scheduled', '2021001', 1),
('Nested Subqueries & Complex JOINs', '2026-12-23', '20:30:00', 60, 'https://zoom.us/j/9988776655', 'Zoom', 'Scheduled', '2021002', 1),
('Shortest Path & MST Review', '2026-12-21', '18:00:00', 75, 'https://discord.gg/algo-architects', 'Discord', 'Scheduled', '2021003', 2);
