-- =========================================================
-- CSE370 Reference SQL Queries (JOIN, Nested, Aggregation)
-- Study Group Management System (Compact 4-Module Version)
-- =========================================================
USE StudyGroupManagement;

-- ---------------------------------------------------------
-- MODULE 1: COURSE & STUDENT MANAGEMENT
-- ---------------------------------------------------------
-- JOIN: Students with their enrolled courses
SELECT s.Student_ID, CONCAT(s.FName, ' ', s.LName) AS Full_Name,
       c.Course_Code, c.Course_Name, c.Credits
FROM ENROLLMENT e
JOIN STUDENT s ON e.Student_ID = s.Student_ID
JOIN COURSE c ON e.Course_ID = c.Course_ID
ORDER BY s.Student_ID, c.Course_Code;

-- NESTED: Find all students enrolled in a given Course_Code (e.g. 'CSE370')
SELECT Student_ID, FName, LName, Email, Phone
FROM STUDENT
WHERE Student_ID IN (
    SELECT Student_ID FROM ENROLLMENT
    WHERE Course_ID = (SELECT Course_ID FROM COURSE WHERE Course_Code = 'CSE370')
);

-- ---------------------------------------------------------
-- MODULE 2: STUDY GROUP MANAGEMENT
-- ---------------------------------------------------------
-- JOIN: Study groups with course details, creator name, and member count
SELECT sg.Group_ID, sg.Group_Name, sg.Description, sg.Visibility, sg.Created_At,
       c.Course_Code, c.Course_Name,
       CONCAT(s.FName, ' ', s.LName) AS Creator_Name,
       COUNT(gm.Student_ID) AS Member_Count
FROM STUDY_GROUP sg
JOIN COURSE c ON sg.Course_ID = c.Course_ID
JOIN STUDENT s ON sg.Created_By = s.Student_ID
LEFT JOIN GROUP_MEMBER gm ON sg.Group_ID = gm.Group_ID AND gm.Status = 'Active'
GROUP BY sg.Group_ID;

-- NESTED: Study groups belonging to a specific course name
SELECT *
FROM STUDY_GROUP
WHERE Course_ID = (SELECT Course_ID FROM COURSE WHERE Course_Name = 'Database Systems');

-- ---------------------------------------------------------
-- MODULE 3: GROUP MEMBERSHIP & RESOURCE MANAGEMENT
-- ---------------------------------------------------------
-- JOIN: Join requests with student and group info
SELECT jr.Request_ID, jr.Request_Date, jr.Status,
       jr.Student_ID, CONCAT(s.FName, ' ', s.LName) AS Student_Name,
       jr.Group_ID, sg.Group_Name
FROM JOIN_REQUEST jr
JOIN STUDENT s ON jr.Student_ID = s.Student_ID
JOIN STUDY_GROUP sg ON jr.Group_ID = sg.Group_ID;

-- NESTED: Join requests for a specific group name
SELECT *
FROM JOIN_REQUEST
WHERE Group_ID = (SELECT Group_ID FROM STUDY_GROUP WHERE Group_Name = 'DB Warriors');

-- JOIN: Group members with student & group details
SELECT gm.Student_ID, CONCAT(s.FName, ' ', s.LName) AS Student_Name, s.Email,
       gm.Group_ID, sg.Group_Name, gm.Role, gm.Status, gm.Joined_At
FROM GROUP_MEMBER gm
JOIN STUDENT s ON gm.Student_ID = s.Student_ID
JOIN STUDY_GROUP sg ON gm.Group_ID = sg.Group_ID;

-- JOIN (Superclass + Disjoint Subclasses + M:N Junction):
SELECT r.Resource_ID, r.Title, r.Description, r.Uploaded_At,
       CONCAT(s.FName, ' ', s.LName) AS Uploader_Name,
       CASE
           WHEN uf.Resource_ID IS NOT NULL THEN 'Uploaded File'
           WHEN el.Resource_ID IS NOT NULL THEN 'External Link'
           ELSE 'Unknown'
       END AS Resource_Kind,
       uf.File_URL, uf.File_Type,
       el.URL AS External_URL, el.Platform,
       GROUP_CONCAT(DISTINCT sg.Group_Name SEPARATOR ', ') AS Shared_Groups
FROM RESOURCE r
JOIN STUDENT s ON r.Student_ID = s.Student_ID
LEFT JOIN UPLOADED_FILE uf ON r.Resource_ID = uf.Resource_ID
LEFT JOIN EXTERNAL_LINK el ON r.Resource_ID = el.Resource_ID
LEFT JOIN STUDY_GROUP_RESOURCE sgr ON r.Resource_ID = sgr.Resource_ID
LEFT JOIN STUDY_GROUP sg ON sgr.Group_ID = sg.Group_ID
GROUP BY r.Resource_ID;

-- NESTED: Resources shared in a specific study group
SELECT r.*
FROM RESOURCE r
WHERE r.Resource_ID IN (
    SELECT Resource_ID FROM STUDY_GROUP_RESOURCE
    WHERE Group_ID = (SELECT Group_ID FROM STUDY_GROUP WHERE Group_Name = 'DB Warriors')
);

-- ---------------------------------------------------------
-- MODULE 4: STUDY SESSION & MEETING MANAGEMENT
-- ---------------------------------------------------------
-- JOIN: Study sessions with study group, course, and scheduler name
SELECT ss.Session_ID, ss.Topic, ss.Date, ss.Start_Time, ss.Duration,
       ss.Meeting_Link, ss.Platform, ss.Status,
       sg.Group_Name, c.Course_Code,
       CONCAT(s.FName, ' ', s.LName) AS Scheduled_By
FROM STUDY_SESSION ss
JOIN STUDY_GROUP sg ON ss.Group_ID = sg.Group_ID
JOIN COURSE c ON sg.Course_ID = c.Course_ID
JOIN STUDENT s ON ss.Student_ID = s.Student_ID
ORDER BY ss.Date ASC, ss.Start_Time ASC;

-- NESTED: Study sessions scheduled for a specific group name
SELECT *
FROM STUDY_SESSION
WHERE Group_ID = (SELECT Group_ID FROM STUDY_GROUP WHERE Group_Name = 'DB Warriors');
