-- ============================================================
-- PratikOS — Personal Life Operating System
-- Complete Database Schema v1.0
-- For: Pratik | B.Tech CSE + BS Data Science (IIT Madras)
-- Managing Director, QuadraLoop
-- ============================================================

CREATE DATABASE IF NOT EXISTS pratikoS CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pratikoS;

SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- MODULE 1: IDENTITY & PROFILE
-- ============================================================
CREATE TABLE IF NOT EXISTS profile (
    id INT PRIMARY KEY AUTO_INCREMENT,
    full_name VARCHAR(150) DEFAULT 'Pratik',
    nickname VARCHAR(50),
    email_primary VARCHAR(200),
    email_secondary JSON,
    phone VARCHAR(20),
    dob DATE,
    gender ENUM('male','female','other','prefer_not_to_say'),
    current_city VARCHAR(100),
    permanent_city VARCHAR(100),
    profile_photo_url VARCHAR(500),
    bio_short TEXT,
    bio_long LONGTEXT,
    linkedin_url VARCHAR(500),
    github_url VARCHAR(500),
    portfolio_url VARCHAR(500),
    company_name VARCHAR(200) DEFAULT 'QuadraLoop',
    company_role VARCHAR(100) DEFAULT 'Managing Director',
    company_url VARCHAR(500),
    btech_institution VARCHAR(200),
    btech_branch VARCHAR(100) DEFAULT 'B.Tech CSE',
    btech_year INT DEFAULT 4,
    btech_enrollment_no VARCHAR(50),
    btech_cgpa DECIMAL(4,2),
    btech_cgpa_history JSON,
    bs_institution VARCHAR(200) DEFAULT 'IIT Madras',
    bs_program VARCHAR(100) DEFAULT 'BS Data Science',
    bs_enrollment_no VARCHAR(50),
    bs_credits_completed INT DEFAULT 0,
    bs_credits_total INT DEFAULT 148,
    skills_technical JSON,
    skills_soft JSON,
    languages_known JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO profile (full_name, nickname, company_name, company_role, btech_branch, bs_institution, bs_program)
VALUES ('Pratik', 'Pratik', 'QuadraLoop', 'Managing Director', 'B.Tech CSE', 'IIT Madras', 'BS Data Science')
ON DUPLICATE KEY UPDATE full_name = full_name;

-- ============================================================
-- MODULE 2A: ACADEMIC - SUBJECTS/COURSES
-- ============================================================
CREATE TABLE IF NOT EXISTS semesters (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    number INT NOT NULL,
    type ENUM('BTech','BS','both') DEFAULT 'BTech',
    start_date DATE,
    end_date DATE,
    is_current TINYINT(1) DEFAULT 0,
    gpa DECIMAL(4,2),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS subjects (
    id INT PRIMARY KEY AUTO_INCREMENT,
    semester_id INT,
    name VARCHAR(200) NOT NULL,
    code VARCHAR(30),
    type ENUM('BTech','BS','Elective','Audit','Online') DEFAULT 'BTech',
    institution VARCHAR(200),
    credits INT DEFAULT 3,
    faculty_name VARCHAR(150),
    faculty_email VARCHAR(200),
    faculty_contact VARCHAR(30),
    syllabus_url VARCHAR(500),
    resource_links JSON,
    internal_marks DECIMAL(6,2),
    external_marks DECIMAL(6,2),
    total_marks DECIMAL(6,2),
    max_total_marks DECIMAL(6,2) DEFAULT 100,
    grade VARCHAR(5),
    grade_points DECIMAL(4,2),
    attendance_percentage DECIMAL(5,2),
    classes_attended INT DEFAULT 0,
    classes_total INT DEFAULT 0,
    status ENUM('ongoing','completed','dropped','backlog') DEFAULT 'ongoing',
    difficulty_rating INT DEFAULT 3,
    color VARCHAR(10) DEFAULT '#6366f1',
    personal_notes TEXT,
    tags JSON,
    priority ENUM('P0','P1','P2','P3','P4') DEFAULT 'P2',
    archived_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (semester_id) REFERENCES semesters(id) ON DELETE SET NULL
);

-- ============================================================
-- MODULE 2B: ASSIGNMENTS
-- ============================================================
CREATE TABLE IF NOT EXISTS assignments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    subject_id INT,
    title VARCHAR(250) NOT NULL,
    description LONGTEXT,
    type ENUM('assignment','lab','viva','presentation','project','quiz','other') DEFAULT 'assignment',
    assigned_date DATE,
    due_date DATE,
    submission_date_actual DATE,
    max_marks DECIMAL(6,2),
    marks_obtained DECIMAL(6,2),
    weightage_percent DECIMAL(5,2),
    submission_mode ENUM('online','offline','LMS','email') DEFAULT 'online',
    submission_url VARCHAR(500),
    file_attachments JSON,
    status ENUM('pending','in_progress','submitted','graded','missed') DEFAULT 'pending',
    is_group_work TINYINT(1) DEFAULT 0,
    group_members JSON,
    collaborator_notes TEXT,
    priority ENUM('P0','P1','P2','P3','P4') DEFAULT 'P2',
    tags JSON,
    notes TEXT,
    archived_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL
);

-- ============================================================
-- MODULE 2C: EXAMS
-- ============================================================
CREATE TABLE IF NOT EXISTS exams (
    id INT PRIMARY KEY AUTO_INCREMENT,
    subject_id INT,
    exam_name VARCHAR(200) NOT NULL,
    exam_type ENUM('internal','external','quiz','practical','viva','term','midterm','final','competitive') DEFAULT 'internal',
    scheduled_date DATE,
    scheduled_time TIME,
    duration_minutes INT,
    venue VARCHAR(200),
    syllabus_covered JSON,
    topics_to_revise JSON,
    max_marks DECIMAL(6,2),
    marks_obtained DECIMAL(6,2),
    grade VARCHAR(5),
    rank_in_class INT,
    preparation_status ENUM('not_started','studying','revision','ready') DEFAULT 'not_started',
    post_exam_notes TEXT,
    difficulty_experienced INT DEFAULT 3,
    status ENUM('upcoming','completed','result_awaited','result_declared') DEFAULT 'upcoming',
    priority ENUM('P0','P1','P2','P3','P4') DEFAULT 'P1',
    tags JSON,
    notes TEXT,
    archived_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL
);

-- ============================================================
-- MODULE 2D: STUDY SESSIONS / POMODORO
-- ============================================================
CREATE TABLE IF NOT EXISTS study_sessions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    subject_id INT,
    exam_id INT,
    topic VARCHAR(200),
    start_time DATETIME,
    end_time DATETIME,
    duration_minutes INT,
    session_type ENUM('study','revision','practice','lecture','lab','pomodoro') DEFAULT 'study',
    productivity_rating INT DEFAULT 3,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL,
    FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE SET NULL
);

-- ============================================================
-- MODULE 3: COMPETITIVE EXAMS
-- ============================================================
CREATE TABLE IF NOT EXISTS competitive_exams (
    id INT PRIMARY KEY AUTO_INCREMENT,
    exam_name VARCHAR(200) NOT NULL,
    exam_year INT,
    exam_date_expected DATE,
    registration_deadline DATE,
    form_submission_date DATE,
    application_status ENUM('not_applied','applied','admit_card_received','appeared','result_awaited','result_declared') DEFAULT 'not_applied',
    registration_no VARCHAR(100),
    hall_ticket_url VARCHAR(500),
    result_url VARCHAR(500),
    score DECIMAL(10,2),
    rank INT,
    percentile DECIMAL(5,2),
    cutoff_score DECIMAL(10,2),
    target_score DECIMAL(10,2),
    target_colleges JSON,
    target_specialization VARCHAR(200),
    syllabus_url VARCHAR(500),
    syllabus_topics JSON,
    mock_test_scores JSON,
    study_material_links JSON,
    daily_target_hours DECIMAL(4,2),
    preparation_start_date DATE,
    status ENUM('planning','preparation','appeared','admitted','abandoned') DEFAULT 'planning',
    priority ENUM('P0','P1','P2','P3','P4') DEFAULT 'P1',
    tags JSON,
    notes TEXT,
    archived_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================================
-- MODULE 4A: RESUME VERSIONS
-- ============================================================
CREATE TABLE IF NOT EXISTS resumes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    version_name VARCHAR(150) NOT NULL,
    version_number VARCHAR(20),
    purpose ENUM('internship','fulltime','research','freelance','pg_admission','general') DEFAULT 'fulltime',
    target_role VARCHAR(150),
    target_company_type VARCHAR(150),
    file_url VARCHAR(500),
    last_edited_date DATE,
    sections JSON,
    keywords JSON,
    ats_score INT,
    ats_feedback TEXT,
    status ENUM('draft','active','archived') DEFAULT 'draft',
    archived_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================================
-- MODULE 4B: JOB APPLICATIONS
-- ============================================================
CREATE TABLE IF NOT EXISTS job_applications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    company_name VARCHAR(200) NOT NULL,
    role_title VARCHAR(200) NOT NULL,
    job_type ENUM('internship','fulltime','contract','freelance','research','part_time') DEFAULT 'fulltime',
    platform ENUM('LinkedIn','Naukri','Foundit','Internshala','direct','referral','AngelList','other') DEFAULT 'LinkedIn',
    job_url VARCHAR(500),
    jd_text LONGTEXT,
    jd_file_url VARCHAR(500),
    applied_date DATE,
    application_deadline DATE,
    resume_id INT,
    cover_letter_url VARCHAR(500),
    hr_name VARCHAR(150),
    hr_email VARCHAR(200),
    hr_linkedin VARCHAR(500),
    status ENUM('saved','applied','shortlisted','oa_received','oa_completed','interview_scheduled','interview_done','offer_received','offer_accepted','offer_rejected','rejected','ghosted','withdrawn') DEFAULT 'saved',
    interview_rounds JSON,
    offer_ctc DECIMAL(12,2),
    offer_stipend DECIMAL(12,2),
    offer_joining_date DATE,
    offer_location VARCHAR(200),
    offer_bond_period INT,
    rejection_reason TEXT,
    follow_up_dates JSON,
    company_notes TEXT,
    priority ENUM('P0','P1','P2','P3','P4') DEFAULT 'P2',
    tags JSON,
    notes TEXT,
    archived_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (resume_id) REFERENCES resumes(id) ON DELETE SET NULL
);

-- ============================================================
-- MODULE 5A: DSA PROBLEMS
-- ============================================================
CREATE TABLE IF NOT EXISTS dsa_topics (
    id INT PRIMARY KEY AUTO_INCREMENT,
    topic_name VARCHAR(100) NOT NULL UNIQUE,
    parent_topic_id INT,
    total_problems INT DEFAULT 0,
    solved_problems INT DEFAULT 0,
    completion_percent DECIMAL(5,2) DEFAULT 0,
    resources JSON,
    status ENUM('not_started','in_progress','completed','revision') DEFAULT 'not_started',
    priority ENUM('P0','P1','P2','P3','P4') DEFAULT 'P2',
    target_completion_date DATE,
    notes TEXT,
    FOREIGN KEY (parent_topic_id) REFERENCES dsa_topics(id) ON DELETE SET NULL
);

INSERT INTO dsa_topics (topic_name, priority) VALUES
('Arrays','P0'),('Strings','P0'),('Linked Lists','P0'),('Trees','P0'),
('Graphs','P0'),('Dynamic Programming','P0'),('Backtracking','P1'),
('Sorting & Searching','P1'),('Heaps','P1'),('Stack & Queue','P1'),
('Hashing','P1'),('Greedy','P1'),('Two Pointers','P1'),
('Binary Search','P1'),('Sliding Window','P1'),('Tries','P2'),
('Bit Manipulation','P2'),('Math','P2'),('Recursion','P1'),('Design','P2')
ON DUPLICATE KEY UPDATE topic_name=topic_name;

CREATE TABLE IF NOT EXISTS dsa_problems (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(300) NOT NULL,
    problem_url VARCHAR(500),
    platform ENUM('LeetCode','HackerRank','CodeForces','GFG','InterviewBit','CodeChef','AtCoder','custom','other') DEFAULT 'LeetCode',
    problem_number VARCHAR(20),
    topic_id INT,
    category VARCHAR(100),
    difficulty ENUM('Easy','Medium','Hard') DEFAULT 'Medium',
    company_tags JSON,
    is_solved TINYINT(1) DEFAULT 0,
    solve_count INT DEFAULT 0,
    first_solved_date DATE,
    last_solved_date DATE,
    time_complexity VARCHAR(50),
    space_complexity VARCHAR(50),
    approach_notes LONGTEXT,
    code_solutions JSON,
    hints_used INT DEFAULT 0,
    solution_time_minutes INT,
    revision_count INT DEFAULT 0,
    next_revision_date DATE,
    is_starred TINYINT(1) DEFAULT 0,
    is_in_blind75 TINYINT(1) DEFAULT 0,
    is_in_neetcode150 TINYINT(1) DEFAULT 0,
    tags JSON,
    notes TEXT,
    archived_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (topic_id) REFERENCES dsa_topics(id) ON DELETE SET NULL
);

-- ============================================================
-- MODULE 5C: CODING CONTESTS
-- ============================================================
CREATE TABLE IF NOT EXISTS contests (
    id INT PRIMARY KEY AUTO_INCREMENT,
    platform VARCHAR(100) NOT NULL,
    contest_name VARCHAR(200),
    contest_url VARCHAR(500),
    contest_date DATE,
    start_time TIME,
    duration_minutes INT,
    total_participants INT,
    my_rank INT,
    problems_attempted INT DEFAULT 0,
    problems_solved INT DEFAULT 0,
    problems JSON,
    rating_before INT,
    rating_after INT,
    rating_change INT,
    performance_notes TEXT,
    next_action TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- MODULE 6: PROJECTS
-- ============================================================
CREATE TABLE IF NOT EXISTS clients (
    id INT PRIMARY KEY AUTO_INCREMENT,
    client_name VARCHAR(200) NOT NULL,
    company_name VARCHAR(200),
    industry VARCHAR(100),
    contact_person VARCHAR(150),
    designation VARCHAR(100),
    email VARCHAR(200),
    phone VARCHAR(30),
    whatsapp VARCHAR(30),
    city VARCHAR(100),
    country VARCHAR(100) DEFAULT 'India',
    how_acquired ENUM('referral','cold_outreach','social','hackathon','college','other') DEFAULT 'other',
    client_since_date DATE,
    total_projects INT DEFAULT 0,
    total_revenue DECIMAL(14,2) DEFAULT 0,
    payment_reliability_rating INT DEFAULT 3,
    notes_about_client TEXT,
    communication_preference ENUM('email','phone','whatsapp','meet','slack','other') DEFAULT 'whatsapp',
    status ENUM('active','inactive','prospect','lost') DEFAULT 'prospect',
    tags JSON,
    archived_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS projects (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(200) NOT NULL,
    slug VARCHAR(200),
    description_short VARCHAR(500),
    description_long LONGTEXT,
    type ENUM('personal','academic','client','open_source','research','startup','freelance') DEFAULT 'personal',
    domain ENUM('web','mobile','iot','ml_ai','robotics','embedded','data','design','blockchain','other') DEFAULT 'web',
    tech_stack JSON,
    status ENUM('idea','planning','in_development','testing','deployed','paused','archived','completed') DEFAULT 'idea',
    start_date DATE,
    target_completion_date DATE,
    actual_completion_date DATE,
    github_url VARCHAR(500),
    live_url VARCHAR(500),
    demo_url VARCHAR(500),
    figma_url VARCHAR(500),
    docs_url VARCHAR(500),
    hosting_provider VARCHAR(100),
    domain_name VARCHAR(200),
    server_details JSON,
    client_id INT,
    subject_id INT,
    team_members JSON,
    budget_estimated DECIMAL(12,2),
    budget_actual DECIMAL(12,2),
    revenue_generated DECIMAL(12,2),
    logo_url VARCHAR(500),
    thumbnail_url VARCHAR(500),
    screenshots JSON,
    contract_type ENUM('fixed','hourly','retainer','equity','pro_bono') DEFAULT 'fixed',
    project_value DECIMAL(12,2),
    currency VARCHAR(10) DEFAULT 'INR',
    advance_paid DECIMAL(12,2),
    remaining_amount DECIMAL(12,2),
    contract_url VARCHAR(500),
    nda_signed TINYINT(1) DEFAULT 0,
    payment_milestones JSON,
    communication_log JSON,
    deliverables_agreed JSON,
    revision_rounds_agreed INT DEFAULT 2,
    revision_rounds_used INT DEFAULT 0,
    client_rating_received INT,
    testimonial_text TEXT,
    resume_featured TINYINT(1) DEFAULT 0,
    priority ENUM('P0','P1','P2','P3','P4') DEFAULT 'P2',
    tags JSON,
    notes TEXT,
    archived_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS project_tasks (
    id INT PRIMARY KEY AUTO_INCREMENT,
    project_id INT NOT NULL,
    parent_task_id INT,
    title VARCHAR(300) NOT NULL,
    description LONGTEXT,
    task_type ENUM('feature','bug','chore','research','design','docs','testing','deployment','meeting') DEFAULT 'feature',
    status ENUM('backlog','todo','in_progress','review','done','cancelled') DEFAULT 'backlog',
    priority ENUM('P0','P1','P2','P3','P4') DEFAULT 'P2',
    assigned_to VARCHAR(150) DEFAULT 'self',
    estimated_hours DECIMAL(6,2),
    actual_hours DECIMAL(6,2),
    due_date DATE,
    completed_date DATE,
    subtasks JSON,
    linked_snippets JSON,
    linked_files JSON,
    tags JSON,
    notes TEXT,
    archived_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_task_id) REFERENCES project_tasks(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS milestones (
    id INT PRIMARY KEY AUTO_INCREMENT,
    project_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    target_date DATE,
    completed_date DATE,
    status ENUM('pending','completed','missed') DEFAULT 'pending',
    deliverables JSON,
    linked_tasks JSON,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
);

-- ============================================================
-- MODULE 7: CODE SNIPPETS
-- ============================================================
CREATE TABLE IF NOT EXISTS snippets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(250) NOT NULL,
    description TEXT,
    language VARCHAR(50),
    code LONGTEXT,
    category ENUM('utility','algorithm','api_integration','ui_component','config','query','script','template','regex','hook','other') DEFAULT 'utility',
    framework_tags JSON,
    project_id INT,
    source_url VARCHAR(500),
    source_notes TEXT,
    is_public TINYINT(1) DEFAULT 0,
    is_tested TINYINT(1) DEFAULT 0,
    is_production_ready TINYINT(1) DEFAULT 0,
    usage_count INT DEFAULT 0,
    last_used_date DATE,
    version_history JSON,
    tags JSON,
    notes TEXT,
    archived_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL
);

-- ============================================================
-- MODULE 8: GOALS & HABITS
-- ============================================================
CREATE TABLE IF NOT EXISTS goals (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(300) NOT NULL,
    description LONGTEXT,
    category ENUM('academic','career','fitness','financial','skills','projects','personal','travel','business','bs_iitm','competitive') DEFAULT 'personal',
    type ENUM('long_term','medium_term','short_term','daily_habit') DEFAULT 'medium_term',
    time_period ENUM('daily','weekly','monthly','quarterly','yearly','custom') DEFAULT 'monthly',
    start_date DATE,
    target_date DATE,
    completed_date DATE,
    status ENUM('not_started','in_progress','on_track','at_risk','completed','abandoned') DEFAULT 'not_started',
    progress_percent INT DEFAULT 0,
    progress_method ENUM('manual','auto_from_tasks','milestone_count','numeric_target') DEFAULT 'manual',
    numeric_target DECIMAL(12,2),
    numeric_current DECIMAL(12,2) DEFAULT 0,
    numeric_unit VARCHAR(50),
    parent_goal_id INT,
    linked_projects JSON,
    linked_subjects JSON,
    linked_exams JSON,
    accountability_note TEXT,
    why_this_matters TEXT,
    weekly_checkins JSON,
    reward_on_completion TEXT,
    priority ENUM('P0','P1','P2','P3','P4') DEFAULT 'P2',
    tags JSON,
    notes TEXT,
    archived_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_goal_id) REFERENCES goals(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS habits (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    category ENUM('study','fitness','coding','personal','health','mindfulness','finance','other') DEFAULT 'personal',
    frequency ENUM('daily','weekdays','weekends','custom') DEFAULT 'daily',
    custom_days JSON,
    target_count_per_period INT DEFAULT 1,
    unit VARCHAR(50),
    reminder_time TIME,
    linked_goal_id INT,
    streak_current INT DEFAULT 0,
    streak_longest INT DEFAULT 0,
    streak_last_date DATE,
    status ENUM('active','paused','archived') DEFAULT 'active',
    color_code VARCHAR(10) DEFAULT '#6366f1',
    icon VARCHAR(50),
    archived_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (linked_goal_id) REFERENCES goals(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS habit_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    habit_id INT NOT NULL,
    log_date DATE NOT NULL,
    count INT DEFAULT 1,
    notes TEXT,
    skipped_reason TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_habit_date (habit_id, log_date),
    FOREIGN KEY (habit_id) REFERENCES habits(id) ON DELETE CASCADE
);

-- ============================================================
-- MODULE 9: ACCOUNTS & CREDENTIALS VAULT
-- ============================================================
CREATE TABLE IF NOT EXISTS accounts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    platform_name VARCHAR(200) NOT NULL,
    platform_url VARCHAR(500),
    platform_logo_url VARCHAR(500),
    category ENUM('social_professional','coding_platform','developer_account','domain_hosting','cloud','email','academic','banking','subscription','payment','devtools','other') DEFAULT 'other',
    username VARCHAR(200),
    email_used VARCHAR(200),
    phone_used VARCHAR(30),
    password_hint VARCHAR(200),
    two_fa_enabled TINYINT(1) DEFAULT 0,
    two_fa_method VARCHAR(100),
    account_tier ENUM('free','basic','pro','enterprise','student') DEFAULT 'free',
    subscription_cost DECIMAL(10,2),
    subscription_cycle ENUM('monthly','yearly','one_time') DEFAULT 'monthly',
    subscription_renewal_date DATE,
    api_keys JSON,
    linked_projects JSON,
    notes_important TEXT,
    status ENUM('active','inactive','suspended','deleted') DEFAULT 'active',
    icon VARCHAR(100),
    color VARCHAR(10),
    tags JSON,
    notes TEXT,
    archived_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO accounts (platform_name, platform_url, category, icon, color) VALUES
('LeetCode','https://leetcode.com','coding_platform','fas fa-code','#FFA116'),
('HackerRank','https://hackerrank.com','coding_platform','fas fa-code','#2EC866'),
('CodeForces','https://codeforces.com','coding_platform','fas fa-code','#1F8ACB'),
('GeeksForGeeks','https://geeksforgeeks.org','coding_platform','fas fa-code','#2F8D46'),
('GitHub','https://github.com','developer_account','fab fa-github','#333333'),
('LinkedIn','https://linkedin.com','social_professional','fab fa-linkedin','#0A66C2'),
('Google Cloud','https://console.cloud.google.com','cloud','fab fa-google','#4285F4'),
('Vercel','https://vercel.com','domain_hosting','fas fa-cloud','#000000'),
('Netlify','https://netlify.com','domain_hosting','fas fa-cloud','#00C7B7'),
('IITM BS Portal','https://study.iitm.ac.in','academic','fas fa-graduation-cap','#003087'),
('MongoDB Atlas','https://cloud.mongodb.com','cloud','fas fa-database','#00ED64'),
('Firebase','https://console.firebase.google.com','developer_account','fas fa-fire','#FFCA28')
ON DUPLICATE KEY UPDATE platform_name=platform_name;

-- ============================================================
-- MODULE 10C: INVOICES
-- ============================================================
CREATE TABLE IF NOT EXISTS invoices (
    id INT PRIMARY KEY AUTO_INCREMENT,
    client_id INT,
    project_id INT,
    invoice_no VARCHAR(50) UNIQUE,
    invoice_date DATE,
    due_date DATE,
    line_items JSON,
    subtotal DECIMAL(12,2),
    tax_percent DECIMAL(5,2) DEFAULT 18,
    tax_amount DECIMAL(12,2),
    discount DECIMAL(12,2) DEFAULT 0,
    grand_total DECIMAL(12,2),
    currency VARCHAR(10) DEFAULT 'INR',
    payment_status ENUM('unpaid','partial','paid','overdue','cancelled') DEFAULT 'unpaid',
    payment_date DATE,
    payment_mode VARCHAR(100),
    transaction_ref VARCHAR(200),
    invoice_pdf_url VARCHAR(500),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL
);

-- ============================================================
-- MODULE 11: DOMAINS & HOSTING
-- ============================================================
CREATE TABLE IF NOT EXISTS hosting_plans (
    id INT PRIMARY KEY AUTO_INCREMENT,
    provider VARCHAR(100) NOT NULL,
    plan_name VARCHAR(150),
    plan_type ENUM('shared','vps','dedicated','cloud','static','managed') DEFAULT 'shared',
    monthly_cost DECIMAL(10,2),
    billing_cycle ENUM('monthly','quarterly','yearly') DEFAULT 'yearly',
    renewal_date DATE,
    storage_gb INT,
    bandwidth_gb INT,
    sites_allowed INT,
    server_location VARCHAR(100),
    ip_address VARCHAR(50),
    control_panel_url VARCHAR(500),
    ftp_host VARCHAR(200),
    ftp_user VARCHAR(200),
    status ENUM('active','expired','cancelled') DEFAULT 'active',
    notes TEXT,
    tags JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS domains (
    id INT PRIMARY KEY AUTO_INCREMENT,
    domain_name VARCHAR(200) NOT NULL,
    tld VARCHAR(20),
    registrar VARCHAR(100),
    registered_date DATE,
    expiry_date DATE,
    auto_renew TINYINT(1) DEFAULT 0,
    renewal_cost DECIMAL(10,2),
    project_id INT,
    client_id INT,
    hosting_plan_id INT,
    nameservers JSON,
    dns_records JSON,
    ssl_status ENUM('active','expired','none','pending') DEFAULT 'none',
    ssl_expiry_date DATE,
    ssl_provider VARCHAR(100),
    status ENUM('active','expired','transferred','parked') DEFAULT 'active',
    notes TEXT,
    tags JSON,
    archived_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL,
    FOREIGN KEY (hosting_plan_id) REFERENCES hosting_plans(id) ON DELETE SET NULL
);

-- ============================================================
-- MODULE 12: FITNESS & GYM
-- ============================================================
CREATE TABLE IF NOT EXISTS exercise_library (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(200) NOT NULL UNIQUE,
    category ENUM('compound','isolation','cardio','bodyweight','stretch','sport') DEFAULT 'compound',
    primary_muscles JSON,
    secondary_muscles JSON,
    equipment_required JSON,
    instructions TEXT,
    video_url VARCHAR(500),
    tips TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO exercise_library (name, category, primary_muscles) VALUES
('Bench Press','compound','["Chest","Triceps","Shoulders"]'),
('Squat','compound','["Quads","Glutes","Hamstrings"]'),
('Deadlift','compound','["Hamstrings","Back","Glutes"]'),
('Pull-ups','compound','["Lats","Biceps","Rear Delts"]'),
('Overhead Press','compound','["Shoulders","Triceps"]'),
('Barbell Row','compound','["Back","Biceps"]'),
('Dumbbell Curl','isolation','["Biceps"]'),
('Tricep Pushdown','isolation','["Triceps"]'),
('Lateral Raise','isolation','["Shoulders"]'),
('Leg Press','compound','["Quads","Glutes"]'),
('Incline Bench Press','compound','["Upper Chest","Shoulders"]'),
('Cable Row','compound','["Back","Biceps"]'),
('Leg Curl','isolation','["Hamstrings"]'),
('Leg Extension','isolation','["Quads"]'),
('Calf Raise','isolation','["Calves"]'),
('Push-ups','bodyweight','["Chest","Triceps"]'),
('Plank','bodyweight','["Core"]'),
('Running','cardio','["Full Body"]'),
('Jump Rope','cardio','["Full Body","Calves"]')
ON DUPLICATE KEY UPDATE name=name;

CREATE TABLE IF NOT EXISTS workout_plans (
    id INT PRIMARY KEY AUTO_INCREMENT,
    plan_name VARCHAR(200) NOT NULL,
    goal ENUM('muscle_gain','fat_loss','strength','endurance','maintenance','general_fitness') DEFAULT 'muscle_gain',
    duration_weeks INT DEFAULT 12,
    days_per_week INT DEFAULT 5,
    rest_days JSON,
    split_type ENUM('full_body','push_pull_legs','upper_lower','bro_split','custom') DEFAULT 'push_pull_legs',
    created_by VARCHAR(100) DEFAULT 'self',
    trainer_name VARCHAR(150),
    status ENUM('active','completed','paused','archived') DEFAULT 'active',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS workout_sessions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    plan_id INT,
    session_date DATE NOT NULL,
    day_label VARCHAR(50),
    start_time TIME,
    end_time TIME,
    duration_minutes INT,
    session_type ENUM('strength','cardio','hiit','yoga','stretching','rest','sport','mixed') DEFAULT 'strength',
    exercises JSON,
    total_volume_kg DECIMAL(10,2),
    calories_estimated INT,
    energy_level_before INT DEFAULT 3,
    energy_level_after INT DEFAULT 3,
    mood_before INT DEFAULT 3,
    mood_after INT DEFAULT 3,
    sleep_hours_previous_night DECIMAL(4,1),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (plan_id) REFERENCES workout_plans(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS body_metrics (
    id INT PRIMARY KEY AUTO_INCREMENT,
    metric_date DATE NOT NULL,
    weight_kg DECIMAL(5,2),
    body_fat_percent DECIMAL(5,2),
    chest_cm DECIMAL(5,2),
    waist_cm DECIMAL(5,2),
    hips_cm DECIMAL(5,2),
    bicep_cm DECIMAL(5,2),
    thigh_cm DECIMAL(5,2),
    bmi DECIMAL(5,2),
    photos JSON,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- MODULE 13: DAILY SCHEDULE
-- ============================================================
CREATE TABLE IF NOT EXISTS schedule_templates (
    id INT PRIMARY KEY AUTO_INCREMENT,
    template_name VARCHAR(100) NOT NULL,
    time_blocks JSON,
    is_default TINYINT(1) DEFAULT 0,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS daily_plans (
    id INT PRIMARY KEY AUTO_INCREMENT,
    plan_date DATE UNIQUE NOT NULL,
    template_id INT,
    mood_start INT DEFAULT 3,
    energy_start INT DEFAULT 3,
    time_blocks JSON,
    top_3_priorities JSON,
    daily_notes TEXT,
    evening_reflection TEXT,
    productive_hours_actual DECIMAL(4,2),
    mood_end INT DEFAULT 3,
    energy_end INT DEFAULT 3,
    sleep_time_last_night TIME,
    wake_time TIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (template_id) REFERENCES schedule_templates(id) ON DELETE SET NULL
);

-- ============================================================
-- MODULE 14: NOTES & KNOWLEDGE BASE
-- ============================================================
CREATE TABLE IF NOT EXISTS note_folders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(200) NOT NULL,
    parent_folder_id INT,
    color VARCHAR(10) DEFAULT '#6366f1',
    icon VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_folder_id) REFERENCES note_folders(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS notes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(300) NOT NULL,
    content LONGTEXT,
    category ENUM('lecture','meeting','idea','reference','research','personal','todo','journal','snippet','other') DEFAULT 'personal',
    subject_id INT,
    project_id INT,
    exam_id INT,
    folder_id INT,
    is_pinned TINYINT(1) DEFAULT 0,
    is_public TINYINT(1) DEFAULT 0,
    attachments JSON,
    word_count INT DEFAULT 0,
    color VARCHAR(10) DEFAULT '#6366f1',
    tags JSON,
    priority ENUM('P0','P1','P2','P3','P4') DEFAULT 'P3',
    status ENUM('draft','published','archived') DEFAULT 'published',
    archived_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL,
    FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE SET NULL,
    FOREIGN KEY (folder_id) REFERENCES note_folders(id) ON DELETE SET NULL
);

-- ============================================================
-- MODULE 15: RESEARCH PAPERS
-- ============================================================
CREATE TABLE IF NOT EXISTS research_papers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(500) NOT NULL,
    co_authors JSON,
    conference_or_journal VARCHAR(300),
    publication_type ENUM('conference','journal','preprint','thesis','report','workshop') DEFAULT 'conference',
    domain VARCHAR(200),
    keywords JSON,
    submission_deadline DATE,
    submission_date DATE,
    review_date DATE,
    acceptance_date DATE,
    publication_date DATE,
    status ENUM('ideation','writing','review','revision','submitted','under_review','accepted','rejected','published','presented') DEFAULT 'ideation',
    paper_url VARCHAR(500),
    doi VARCHAR(200),
    citation_key VARCHAR(100),
    abstract LONGTEXT,
    sections JSON,
    figures JSON,
    references_list JSON,
    revision_log JSON,
    presentation_date DATE,
    presentation_venue VARCHAR(300),
    slides_url VARCHAR(500),
    awards_nominations JSON,
    tags JSON,
    notes TEXT,
    archived_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================================
-- MODULE 16: REMINDERS
-- ============================================================
CREATE TABLE IF NOT EXISTS reminders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(300) NOT NULL,
    description TEXT,
    reminder_type ENUM('deadline','renewal','follow_up','revision','habit','exam','payment','custom') DEFAULT 'custom',
    trigger_date DATE,
    trigger_time TIME,
    recurrence ENUM('none','daily','weekly','monthly','custom') DEFAULT 'none',
    linked_entity_type VARCHAR(50),
    linked_entity_id INT,
    delivery_method ENUM('in_app','email','both') DEFAULT 'in_app',
    status ENUM('active','snoozed','dismissed','triggered') DEFAULT 'active',
    snooze_until DATETIME,
    snooze_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================================
-- MODULE 18: SETTINGS
-- ============================================================
CREATE TABLE IF NOT EXISTS settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    `key` VARCHAR(100) UNIQUE NOT NULL,
    `value` TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO settings (`key`, `value`) VALUES
('theme','dark'),
('accent_color','#6366f1'),
('timezone','Asia/Kolkata'),
('date_format','DD/MM/YYYY'),
('time_format','12h'),
('notification_email',''),
('pomodoro_work_min','25'),
('pomodoro_short_break','5'),
('pomodoro_long_break','15'),
('pomodoro_sessions_before_long','4'),
('weekly_review_day','Sunday'),
('default_currency','INR'),
('dsa_daily_goal','3'),
('gym_weekly_target','5'),
('sidebar_collapsed','0')
ON DUPLICATE KEY UPDATE `key`=`key`;

-- ============================================================
-- MODULE 19: GLOBAL FEATURES
-- ============================================================
CREATE TABLE IF NOT EXISTS tags (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) UNIQUE NOT NULL,
    color VARCHAR(10) DEFAULT '#6366f1',
    usage_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS activity_log (
    id INT PRIMARY KEY AUTO_INCREMENT,
    entity_type VARCHAR(50) NOT NULL,
    entity_id INT,
    action ENUM('created','updated','deleted','archived','restored','viewed','completed','logged') NOT NULL,
    field_changed VARCHAR(100),
    old_value TEXT,
    new_value TEXT,
    description TEXT,
    ip_address VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- PERFORMANCE INDEXES
-- ============================================================
CREATE INDEX IF NOT EXISTS idx_subjects_semester ON subjects(semester_id);
CREATE INDEX IF NOT EXISTS idx_assignments_subject ON assignments(subject_id);
CREATE INDEX IF NOT EXISTS idx_assignments_due ON assignments(due_date);
CREATE INDEX IF NOT EXISTS idx_assignments_status ON assignments(status);
CREATE INDEX IF NOT EXISTS idx_exams_subject ON exams(subject_id);
CREATE INDEX IF NOT EXISTS idx_exams_date ON exams(scheduled_date);
CREATE INDEX IF NOT EXISTS idx_dsa_problems_topic ON dsa_problems(topic_id);
CREATE INDEX IF NOT EXISTS idx_dsa_problems_difficulty ON dsa_problems(difficulty);
CREATE INDEX IF NOT EXISTS idx_dsa_problems_platform ON dsa_problems(platform);
CREATE INDEX IF NOT EXISTS idx_projects_status ON projects(status);
CREATE INDEX IF NOT EXISTS idx_projects_client ON projects(client_id);
CREATE INDEX IF NOT EXISTS idx_project_tasks_project ON project_tasks(project_id);
CREATE INDEX IF NOT EXISTS idx_project_tasks_status ON project_tasks(status);
CREATE INDEX IF NOT EXISTS idx_job_applications_status ON job_applications(status);
CREATE INDEX IF NOT EXISTS idx_habit_logs_date ON habit_logs(log_date);
CREATE INDEX IF NOT EXISTS idx_habit_logs_habit ON habit_logs(habit_id);
CREATE INDEX IF NOT EXISTS idx_notes_category ON notes(category);
CREATE INDEX IF NOT EXISTS idx_activity_log_entity ON activity_log(entity_type, entity_id);
CREATE INDEX IF NOT EXISTS idx_activity_log_created ON activity_log(created_at);
CREATE INDEX IF NOT EXISTS idx_domains_expiry ON domains(expiry_date);
CREATE INDEX IF NOT EXISTS idx_accounts_category ON accounts(category);
CREATE INDEX IF NOT EXISTS idx_workout_sessions_date ON workout_sessions(session_date);
CREATE INDEX IF NOT EXISTS idx_body_metrics_date ON body_metrics(metric_date);
CREATE INDEX IF NOT EXISTS idx_daily_plans_date ON daily_plans(plan_date);
CREATE INDEX IF NOT EXISTS idx_study_sessions_subject ON study_sessions(subject_id);
CREATE INDEX IF NOT EXISTS idx_reminders_trigger ON reminders(trigger_date, status);

SET FOREIGN_KEY_CHECKS = 1;

SELECT 'PratikOS database created successfully! All 19 modules ready.' AS status;
