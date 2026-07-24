# TraceText - Assignment Similarity Intelligence System

TraceText is a WAMP-based full-stack plagiarism/similarity checker. Teachers log in to create assignments, students log in with unique roll numbers to submit work, and the system compares submissions with a multi-signal similarity engine.

## Stack

| Layer | Used for |
|---|---|
| Apache/WAMP | Local web server |
| PHP | Pages, sessions, authentication, database actions |
| MySQL | Students, teachers, assignments, submissions, similarity results |
| JavaScript | Word count, TXT auto-fill, filters, UI behavior |
| CSS | Responsive investigation-board UI and animations |
| Python | Search/business-logic layer in `search.py` |

## Main Features

- Student and teacher login.
- Student registration with unique roll number, so the same student cannot create duplicate accounts using the same roll number.
- One active submission per student per assignment.
- If a student submits again for the same assignment, the previous submission is replaced.
- Optional file attachment support for TXT, PDF, DOC, and DOCX files.
- TXT uploads can auto-fill the text box in the browser.
- Teacher-only assignment management, analysis, and results pages.
- Multi-signal similarity score: keyword, phrase, sentence, and structure.
- Similarity map, evidence log, risk meter, filters, and side-by-side highlighted comparison.
- Standard UI animations with reduced-motion support.

## Folder Structure

```text
PlagiarCheck/
├── schema.sql
├── mysql_commands.md
├── search.py
├── index.php
├── login.php
├── logout.php
├── submit.php
├── admin.php
├── assignment_form.php
├── assignment_delete.php
├── check.php
├── results.php
├── includes/
│   ├── config.php
│   ├── auth.php
│   ├── similarity.php
│   ├── header.php
│   └── footer.php
├── css/style.css
├── js/script.js
└── uploads/.htaccess
```

## Demo Login

Teacher:

```text
teacher@tracetext.local
teacher123
```

Seeded students:

```text
R101 / student123
R102 / student123
R103 / student123
R104 / student123
```

## How To Use

1. Teacher logs in and opens the Teacher Desk.
2. Teacher creates an assignment/case.
3. Student logs in or registers with a unique roll number.
4. Student submits assignment text and optionally attaches a file.
5. If the same student submits again for the same assignment, the old submission is replaced.
6. Teacher runs analysis.
7. Teacher opens the case file to review similarity scores and evidence.