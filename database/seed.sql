-- =====================================================================
-- QuizMaster - Seed Data
-- File: database/seed.sql
-- Run AFTER importing schema.sql.
--
-- HOW TO IMPORT THIS FILE
-- -----------------------
-- Option A (phpMyAdmin):
--   1. Select the quizMaster database on the left.
--   2. Click "Import", choose seed.sql, click "Go".
--
-- Option B (MySQL command line):
--   mysql -u root -p quizMaster < database/seed.sql
--
-- IMPORTANT - ABOUT PASSWORDS
-- ---------------------------
-- Passwords are stored as HASHES, never as plain text.
-- The hashes below were created with PHP's password_hash() function:
--
--     php -r "echo password_hash('YOUR_PASSWORD', PASSWORD_BCRYPT);"
--
-- To create your own admin/student password:
--   1. Open a terminal.
--   2. Run the command above, replacing YOUR_PASSWORD.
--   3. Copy the printed $2y$... string.
--   4. Paste it into the INSERT below (in the password column).
--
-- Default logins created by this file:
--   Admin    : admin@quizmaster.local  /  admin123
--   Student  : student@quizmaster.local / student123
-- =====================================================================

USE quizMaster;

-- ---------------------------------------------------------------------
-- Users: one admin + one sample student
-- ---------------------------------------------------------------------
INSERT INTO users (full_name, email, password, role, status, preferred_language) VALUES
('System Administrator', 'admin@quizmaster.local',
 '$2y$12$NvKoeOtDjVh4igcW2/nI4.YsDynXIqbIxuqUQ/IlvegkaZqcbiOJe',
 'admin', 'active', 'en'),
('Rahim Uddin', 'student@quizmaster.local',
 '$2y$12$4eXEjjv0ffdO6dFDoiMZ/OnK2BRwiSAOTCftWVaddHywB2iyJp1qG',
 'student', 'active', 'en');

-- We need the admin id to set quizzes.created_by.
SET @admin_id = (SELECT id FROM users WHERE email = 'admin@quizmaster.local');

-- ---------------------------------------------------------------------
-- Categories: five academic subjects (English + Bengali names)
-- ---------------------------------------------------------------------
INSERT INTO categories (name_en, name_bn, description_en, description_bn, status) VALUES
('Operating Systems',
 'অপারেটিং সিস্টেম',
 'Process management, scheduling, memory, file systems and concurrency.',
 'প্রসেস ব্যবস্থাপনা, শিডিউলিং, মেমরি, ফাইল সিস্টেম ও কনকারেন্সি।',
 'active'),
('Computer Networks',
 'কম্পিউটার নেটওয়ার্ক',
 'OSI model, TCP/IP, routing, protocols and network security basics.',
 'OSI মডেল, TCP/IP, রাউটিং, প্রোটোকল এবং নেটওয়ার্ক নিরাপত্তার ভিত্তি।',
 'active'),
('Database Management Systems',
 'ডেটাবেস ম্যানেজমেন্ট সিস্টেম',
 'Relational model, SQL, normalization, transactions and indexing.',
 'রিলেশনাল মডেল, SQL, নরমালাইজেশন, ট্রানজেকশন ও ইনডেক্সিং।',
 'active'),
('PHP Programming',
 'পিএইচপি প্রোগ্রামিং',
 'Syntax, forms, sessions, PDO and building dynamic web pages.',
 'সিনট্যাক্স, ফর্ম, সেশন, PDO এবং ডায়নামিক ওয়েব পেজ তৈরি।',
 'active'),
('HTML and CSS',
 'এইচটিএমএল এবং সিএসএস',
 'Markup, semantic structure, styling, layout and responsive design.',
 'মার্কআপ, সিম্যান্টিক স্ট্রাকচার, স্টাইলিং, লেআউট ও রেসপনসিভ ডিজাইন।',
 'active');

-- ---------------------------------------------------------------------
-- Quizzes: three published quizzes across three categories
-- ---------------------------------------------------------------------
INSERT INTO quizzes
    (category_id, title_en, title_bn, description_en, description_bn,
     duration_minutes, pass_percentage, total_marks, status, created_by)
VALUES
((SELECT id FROM categories WHERE name_en = 'Operating Systems'),
 'Operating Systems Basics',
 'অপারেটিং সিস্টেম বেসিকস',
 'Test your understanding of core operating system concepts.',
 'অপারেটিং সিস্টেমের মূল ধারণাগুলো যাচাই করুন।',
 10, 40.00, 10, 'published', @admin_id),

((SELECT id FROM categories WHERE name_en = 'PHP Programming'),
 'PHP Fundamentals',
 'পিএইচপি ফান্ডামেন্টালস',
 'Practice essential PHP syntax, forms, sessions and PDO.',
 'PHP সিনট্যাক্স, ফর্ম, সেশন ও PDO অনুশীলন করুন।',
 10, 40.00, 10, 'published', @admin_id),

((SELECT id FROM categories WHERE name_en = 'HTML and CSS'),
 'HTML & CSS Foundations',
 'এইচটিএমএল ও সিএসএস ফাউন্ডেশন',
 'Check your knowledge of web page structure and styling.',
 'ওয়েব পেজ কাঠামো ও স্টাইলিং সম্পর্কে জ্ঞান যাচাই করুন।',
 10, 40.00, 10, 'published', @admin_id);

-- ---------------------------------------------------------------------
-- Questions for "Operating Systems Basics"
-- ---------------------------------------------------------------------
INSERT INTO questions
    (quiz_id, question_en, question_bn,
     option_a_en, option_a_bn, option_b_en, option_b_bn,
     option_c_en, option_c_bn, option_d_en, option_d_bn,
     correct_option, explanation_en, explanation_bn, marks)
VALUES
((SELECT id FROM quizzes WHERE title_en = 'Operating Systems Basics'),
 'Which component is responsible for CPU scheduling?',
 'CPU শিডিউলিংয়ের জন্য কোন উপাদান দায়ী?',
 'Memory manager','মেমরি ম্যানেজার','Process scheduler','প্রসেস শিডিউলার',
 'File system','ফাইল সিস্টেম','I/O controller','I/O কন্ট্রোলার',
 'B', 'The process scheduler decides which process runs on the CPU next.',
 'প্রসেস শিডিউলার ঠিক করে পরবর্তীতে কোন প্রসেস CPU-তে চলবে।', 1),

((SELECT id FROM quizzes WHERE title_en = 'Operating Systems Basics'),
 'What is a deadlock?',
 'ডেডলক কী?',
 'A process waiting for I/O','I/O-এর জন্য অপেক্ষারত প্রসেস',
 'Two or more processes waiting forever for each other','একাধিক প্রসেস চিরকাল একে অপরের জন্য অপেক্ষা করছে',
 'A program that has finished','শেষ হয়ে যাওয়া প্রোগ্রাম',
 'A fast process','দ্রুত প্রসেস',
 'B', 'Deadlock occurs when processes hold resources and wait for each other forever.',
 'ডেডলক তখন ঘটে যখন প্রসেসগুলো রিসোর্স ধরে রাখে এবং চিরকাল একে অপরের জন্য অপেক্ষা করে।', 1),

((SELECT id FROM quizzes WHERE title_en = 'Operating Systems Basics'),
 'Which scheduling algorithm cannot cause starvation?',
 'কোন শিডিউলিং অ্যালগরিদমে স্টারভেশন হতে পারে না?',
 'Shortest Job First','শর্টেস্ট জব ফার্স্ট','Priority scheduling','প্রায়োরিটি শিডিউলিং',
 'Round Robin','রাউন্ড রবিন','Multilevel queue','মাল্টিলেভেল কিউ',
 'C', 'Round Robin gives every process a fixed time slice, so none starve.',
 'রাউন্ড রবিন প্রতিটি প্রসেসকে নির্দিষ্ট টাইম স্লাইস দেয়, তাই কেউ স্টারভ করে না।', 1),

((SELECT id FROM quizzes WHERE title_en = 'Operating Systems Basics'),
 'Paging is used to solve which problem?',
 'পেজিং কোন সমস্যা সমাধানে ব্যবহৃত হয়?',
 'Deadlock','ডেডলক','External fragmentation','বাহ্যিক ফ্র্যাগমেন্টেশন',
 'Starvation','স্টারভেশন','Context switching','কনটেক্সট সুইচিং',
 'B', 'Paging eliminates external fragmentation by using fixed-size pages.',
 'পেজিং নির্দিষ্ট আকারের পেজ ব্যবহার করে বাহ্যিক ফ্র্যাগমেন্টেশন দূর করে।', 1),

((SELECT id FROM quizzes WHERE title_en = 'Operating Systems Basics'),
 'What does virtual memory allow?',
 'ভার্চুয়াল মেমরি কী সুবিধা দেয়?',
 'Running programs larger than physical RAM','RAM-এর চেয়ে বড় প্রোগ্রাম চালানো',
 'Faster CPU','দ্রুত CPU','More cores','বেশি কোর','Better graphics','উন্নত গ্রাফিক্স',
 'A', 'Virtual memory uses disk space to simulate extra RAM.',
 'ভার্চুয়াল মেমরি ডিস্ক স্পেস ব্যবহার করে অতিরিক্ত RAM সিমুলেট করে।', 1),

((SELECT id FROM quizzes WHERE title_en = 'Operating Systems Basics'),
 'Which is NOT a process state?',
 'নিচে কোনটি প্রসেস স্টেট নয়?',
 'Ready','রেডি','Running','রানিং','Compiled','কম্পাইলড','Waiting','ওয়েটিং',
 'C', 'Compiled is a build step, not a runtime process state.',
 'কম্পাইলড একটি বিল্ড ধাপ, রানটাইম প্রসেস স্টেট নয়।', 1),

((SELECT id FROM quizzes WHERE title_en = 'Operating Systems Basics'),
 'A context switch saves and restores what?',
 'কনটেক্সট সুইচ কী সেভ ও রিস্টোর করে?',
 'Hard disk','হার্ড ডিস্ক','Process state / PCB','প্রসেস স্টেট / PCB',
 'Network connection','নেটওয়ার্ক সংযোগ','User password','ইউজার পাসওয়ার্ড',
 'B', 'A context switch saves the current process state (PCB) and loads the next.',
 'কনটেক্সট সুইচ বর্তমান প্রসেস স্টেট (PCB) সেভ করে পরবর্তীটি লোড করে।', 1),

((SELECT id FROM quizzes WHERE title_en = 'Operating Systems Basics'),
 'Which page replacement algorithm suffers from Belady''s anomaly?',
 'কোন পেজ রিপ্লেসমেন্ট অ্যালগরিদমে বেলাডির অ্যানোমালি দেখা যায়?',
 'LRU','LRU','FIFO','FIFO','Optimal','অপটিমাল','LFU','LFU',
 'B', 'FIFO can show Belady''s anomaly where more frames cause more faults.',
 'FIFO-তে বেলাডির অ্যানোমালি হতে পারে যেখানে বেশি ফ্রেমে বেশি ফল্ট হয়।', 1),

((SELECT id FROM quizzes WHERE title_en = 'Operating Systems Basics'),
 'A semaphore is mainly used for what?',
 'সেমাফোর প্রধানত কী কাজে ব্যবহৃত হয়?',
 'Memory allocation','মেমরি বরাদ্দ','Synchronization','সিঙ্ক্রোনাইজেশন',
 'File storage','ফাইল সংরক্ষণ','Disk scheduling','ডিস্ক শিডিউলিং',
 'B', 'Semaphores control access to shared resources and synchronize processes.',
 'সেমাফোর শেয়ার্ড রিসোর্সে অ্যাক্সেস নিয়ন্ত্রণ ও প্রসেস সিঙ্ক্রোনাইজ করে।', 1),

((SELECT id FROM quizzes WHERE title_en = 'Operating Systems Basics'),
 'The kernel of an operating system runs in which mode?',
 'অপারেটিং সিস্টেমের কার্নেল কোন মোডে চলে?',
 'User mode','ইউজার মোড','Kernel mode','কার্নেল মোড',
 'Safe mode','সেফ মোড','Guest mode','গেস্ট মোড',
 'B', 'The kernel runs in privileged kernel mode with full hardware access.',
 'কার্নেল সুবিধাপ্রাপ্ত কার্নেল মোডে চলে যাতে সম্পূর্ণ হার্ডওয়্যার অ্যাক্সেস থাকে।', 1);

-- ---------------------------------------------------------------------
-- Questions for "PHP Fundamentals"
-- ---------------------------------------------------------------------
INSERT INTO questions
    (quiz_id, question_en, question_bn,
     option_a_en, option_a_bn, option_b_en, option_b_bn,
     option_c_en, option_c_bn, option_d_en, option_d_bn,
     correct_option, explanation_en, explanation_bn, marks)
VALUES
((SELECT id FROM quizzes WHERE title_en = 'PHP Fundamentals'),
 'Which superglobal holds submitted form data sent via POST?',
 'POST-এর মাধ্যমে প্রেরিত ফর্ম ডেটা কোন সুপারগ্লোবালে থাকে?',
 '$_GET','$_GET','$_POST','$_POST','$_FILES','$_FILES','$_SERVER','$_SERVER',
 'B', '$_POST contains data sent with the HTTP POST method.',
 '$_POST-এ HTTP POST মেথডে প্রেরিত ডেটা থাকে।', 1),

((SELECT id FROM quizzes WHERE title_en = 'PHP Fundamentals'),
 'Which function safely hashes a password?',
 'পাসওয়ার্ড নিরাপদে হ্যাশ করতে কোন ফাংশন ব্যবহৃত হয়?',
 'md5()','md5()','sha1()','sha1()','password_hash()','password_hash()','base64_encode()','base64_encode()',
 'C', 'password_hash() uses bcrypt and adds a salt automatically.',
 'password_hash() bcrypt ব্যবহার করে এবং স্বয়ংক্রিয়ভাবে সল্ট যোগ করে।', 1),

((SELECT id FROM quizzes WHERE title_en = 'PHP Fundamentals'),
 'What does PDO stand for?',
 'PDO-এর পূর্ণরূপ কী?',
 'PHP Data Objects','PHP Data Objects','PHP Database Operator','PHP Database Operator',
 'Private Data Object','Private Data Object','PHP Document Object','PHP Document Object',
 'A', 'PDO stands for PHP Data Objects, a database access layer.',
 'PDO-এর পূর্ণরূপ PHP Data Objects, একটি ডেটাবেস অ্যাক্সেস লেয়ার।', 1),

((SELECT id FROM quizzes WHERE title_en = 'PHP Fundamentals'),
 'Which statement starts a session in PHP?',
 'PHP-তে সেশন শুরু করার স্টেটমেন্ট কোনটি?',
 'session_start()','session_start()','start_session()','start_session()',
 'session_begin()','session_begin()','open_session()','open_session()',
 'A', 'session_start() must be called before any output to start a session.',
 'সেশন শুরু করতে কোনো আউটপুটের আগে session_start() কল করতে হয়।', 1),

((SELECT id FROM quizzes WHERE title_en = 'PHP Fundamentals'),
 'Which symbol starts a single-line comment in PHP?',
 'PHP-তে সিঙ্গেল-লাইন কমেন্ট কোন চিহ্ন দিয়ে শুরু হয়?',
 '//','//','##','##','<!--','<!--',';;',';;',
 'A', 'PHP supports // and # for single-line comments.',
 'PHP-তে // এবং # সিঙ্গেল-লাইন কমেন্ট হিসেবে কাজ করে।', 1),

((SELECT id FROM quizzes WHERE title_en = 'PHP Fundamentals'),
 'How do you declare a variable in PHP?',
 'PHP-তে ভেরিয়েবল কীভাবে ঘোষণা করা হয়?',
 'var name','var name','$name','$name','name','name','let name','let name',
 'B', 'All PHP variables start with the $ sign.',
 'সব PHP ভেরিয়েবল $ চিহ্ন দিয়ে শুরু হয়।', 1),

((SELECT id FROM quizzes WHERE title_en = 'PHP Fundamentals'),
 'Which function escapes special HTML characters?',
 'বিশেষ HTML ক্যারেক্টার এস্কেপ করতে কোন ফাংশন ব্যবহৃত হয়?',
 'htmlentities()','htmlentities()','htmlspecialchars()','htmlspecialchars()',
 'escape()','escape()','strip_tags()','strip_tags()',
 'B', 'htmlspecialchars() converts <, >, &, " and '' to safe entities.',
 'htmlspecialchars() <, >, &, " এবং ''-কে নিরাপদ এনটিটিতে রূপান্তর করে।', 1),

((SELECT id FROM quizzes WHERE title_en = 'PHP Fundamentals'),
 'Which PDO method runs a prepared statement with parameters?',
 'কোন PDO মেথড প্রস্তুতকৃত স্টেটমেন্ট প্যারামিটার সহ চালায়?',
 'query()','query()','execute()','execute()','fetch()','fetch()','run()','run()',
 'B', 'After prepare(), execute() runs the statement with bound values.',
 'prepare() এর পর execute() বাউন্ড ভ্যালু সহ স্টেটমেন্ট চালায়।', 1),

((SELECT id FROM quizzes WHERE title_en = 'PHP Fundamentals'),
 'Which array holds uploaded file information?',
 'আপলোড করা ফাইলের তথ্য কোন অ্যারেতে থাকে?',
 '$_POST','$_POST','$_FILES','$_FILES','$_ENV','$_ENV','$_COOKIE','$_COOKIE',
 'B', '$_FILES contains metadata about files uploaded via a form.',
 '$_FILES ফর্মের মাধ্যমে আপলোড করা ফাইলের মেটাডেটা ধারণ করে।', 1),

((SELECT id FROM quizzes WHERE title_en = 'PHP Fundamentals'),
 'Which keyword prevents SQL injection when used with PDO?',
 'PDO-এর সাথে কোন কীওয়ার্ড SQL ইনজেকশন প্রতিরোধ করে?',
 'Prepared statements','প্রস্তুতকৃত স্টেটমেন্ট','Direct query','সরাসরি কোয়েরি',
 'echo','echo','mysql_query','mysql_query',
 'A', 'Prepared statements separate SQL from data, preventing injection.',
 'প্রস্তুতকৃত স্টেটমেন্ট SQL ও ডেটা আলাদা রাখে, ইনজেকশন প্রতিরোধ করে।', 1);

-- ---------------------------------------------------------------------
-- Questions for "HTML & CSS Foundations"
-- ---------------------------------------------------------------------
INSERT INTO questions
    (quiz_id, question_en, question_bn,
     option_a_en, option_a_bn, option_b_en, option_b_bn,
     option_c_en, option_c_bn, option_d_en, option_d_bn,
     correct_option, explanation_en, explanation_bn, marks)
VALUES
((SELECT id FROM quizzes WHERE title_en = 'HTML & CSS Foundations'),
 'Which HTML tag is used for the largest heading?',
 'সবচেয়ে বড় হেডিংয়ের জন্য কোন HTML ট্যাগ ব্যবহৃত হয়?',
 '<h6>','<h6>','<head>','<head>','<h1>','<h1>','<header>','<header>',
 'C', '<h1> is the largest and most important heading level.',
 '<h1> সবচেয়ে বড় এবং গুরুত্বপূর্ণ হেডিং লেভেল।', 1),

((SELECT id FROM quizzes WHERE title_en = 'HTML & CSS Foundations'),
 'Which CSS property changes text color?',
 'টেক্সট কালার পরিবর্তনের জন্য কোন CSS প্রপার্টি ব্যবহৃত হয়?',
 'font-color','font-color','color','color','text-color','text-color','font-style','font-style',
 'B', 'The color property sets the text color.',
 'color প্রপার্টি টেক্সট কালার নির্ধারণ করে।', 1),

((SELECT id FROM quizzes WHERE title_en = 'HTML & CSS Foundations'),
 'Which HTML element creates a hyperlink?',
 'হাইপারলিংক তৈরি করতে কোন HTML এলিমেন্ট ব্যবহৃত হয়?',
 '<link>','<link>','<a>','<a>','<href>','<href>','<nav>','<nav>',
 'B', 'The <a> element with an href attribute creates a link.',
 'href অ্যাট্রিবিউট সহ <a> এলিমেন্ট লিংক তৈরি করে।', 1),

((SELECT id FROM quizzes WHERE title_en = 'HTML & CSS Foundations'),
 'What does CSS stand for?',
 'CSS-এর পূর্ণরূপ কী?',
 'Computer Style Sheets','Computer Style Sheets','Cascading Style Sheets','Cascading Style Sheets',
 'Creative Style System','Creative Style System','Colorful Style Sheets','Colorful Style Sheets',
 'B', 'CSS stands for Cascading Style Sheets.',
 'CSS-এর পূর্ণরূপ Cascading Style Sheets।', 1),

((SELECT id FROM quizzes WHERE title_en = 'HTML & CSS Foundations'),
 'Which CSS layout module arranges items in rows or columns?',
 'কোন CSS লেআউট মডিউল আইটেম সারি বা কলামে সাজায়?',
 'Grid','Grid','Float','Float','Flexbox','Flexbox','Position','পজিশন',
 'C', 'Flexbox arranges items in a single row or column efficiently.',
 'Flexbox আইটেম একটি সারি বা কলামে দক্ষতার সাথে সাজায়।', 1),

((SELECT id FROM quizzes WHERE title_en = 'HTML & CSS Foundations'),
 'Which attribute provides alternative text for an image?',
 'ছবির জন্য বিকল্প টেক্সট কোন অ্যাট্রিবিউট দেয়?',
 'title','title','alt','alt','src','src','href','href',
 'B', 'The alt attribute describes the image for accessibility and SEO.',
 'alt অ্যাট্রিবিউট অ্যাক্সেসিবিলিটি ও SEO-এর জন্য ছবি বর্ণনা করে।', 1),

((SELECT id FROM quizzes WHERE title_en = 'HTML & CSS Foundations'),
 'Which HTML tag is used to group form inputs semantically?',
 'সিম্যান্টিকভাবে ফর্ম ইনপুট গ্রুপ করতে কোন ট্যাগ ব্যবহৃত হয়?',
 '<div>','<div>','<form>','<form>','<fieldset>','<fieldset>','<group>','<group>',
 'C', 'The <fieldset> element groups related form fields semantically.',
 '<fieldset> সিম্যান্টিকভাবে সম্পর্কিত ফর্ম ফিল্ড গ্রুপ করে।', 1),

((SELECT id FROM quizzes WHERE title_en = 'HTML & CSS Foundations'),
 'Which CSS selector targets an element with id "main"?',
 'id "main" যুক্ত এলিমেন্টকে টার্গেট করতে কোন CSS সিলেক্টর ব্যবহৃত হয়?',
 '.main','.main','#main','#main','main','main','*main','*main',
 'B', 'The # selector matches an element by its id attribute.',
 '# সিলেক্টর id অ্যাট্রিবিউট দিয়ে এলিমেন্ট মেলায়।', 1),

((SELECT id FROM quizzes WHERE title_en = 'HTML & CSS Foundations'),
 'Which meta tag controls responsive layout on mobile?',
 'মোবাইলে রেসপনসিভ লেআউট নিয়ন্ত্রণ করতে কোন meta ট্যাগ ব্যবহৃত হয়?',
 'charset','charset','viewport','viewport','description','description','keywords','keywords',
 'B', 'The viewport meta tag scales the page to fit the device width.',
 'viewport meta ট্যাগ পেজকে ডিভাইস প্রস্থে মানানসই করে।', 1),

((SELECT id FROM quizzes WHERE title_en = 'HTML & CSS Foundations'),
 'Which display value hides an element completely?',
 'এলিমেন্ট সম্পূর্ণ লুকাতে কোন display ভ্যালু ব্যবহৃত হয়?',
 'none','none','hidden','hidden','invisible','invisible','block','block',
 'A', 'display: none removes the element from the layout entirely.',
 'display: none এলিমেন্টকে লেআউট থেকে সম্পূর্ণ সরিয়ে দেয়।', 1);
