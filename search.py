"""
TraceText — Python Business Logic Layer
Exercise: "Using Python to connect to MySQL and search for elements"

This script connects directly to the same MySQL database used by the PHP
frontend and lets you search submissions/evidence from the command line —
demonstrating the "Business logic / App server / Application interface" layer
independently of the web frontend.

Install dependency first:
    pip install mysql-connector-python --break-system-packages

Usage:
    python search.py --keyword "climate change"
    python search.py --student "Aditi"
    python search.py --flagged
    python search.py --case 1
"""

import argparse
import sys

try:
    import mysql.connector
except ImportError:
    print("Missing dependency. Install it with:")
    print("    pip install mysql-connector-python --break-system-packages")
    sys.exit(1)

DB_CONFIG = {
    "host": "localhost",
    "user": "root",
    "password": "",
    "database": "plagiarism_checker",
}


def get_connection():
    return mysql.connector.connect(**DB_CONFIG)


def search_by_keyword(keyword):
    """Full-text-ish search across submission text (business logic, not a raw SQL passthrough)."""
    conn = get_connection()
    cursor = conn.cursor(dictionary=True)
    query = """
        SELECT s.id, st.name AS student, a.title AS case_title, s.submission_text, s.submitted_at
        FROM submissions s
        JOIN students st ON s.student_id = st.id
        JOIN assignments a ON s.assignment_id = a.id
        WHERE s.submission_text LIKE %s
        ORDER BY s.submitted_at DESC
    """
    cursor.execute(query, (f"%{keyword}%",))
    rows = cursor.fetchall()
    cursor.close()
    conn.close()
    return rows


def search_by_student(name_fragment):
    conn = get_connection()
    cursor = conn.cursor(dictionary=True)
    query = """
        SELECT s.id, st.name AS student, st.roll_no, a.title AS case_title, s.submitted_at
        FROM submissions s
        JOIN students st ON s.student_id = st.id
        JOIN assignments a ON s.assignment_id = a.id
        WHERE st.name LIKE %s
        ORDER BY s.submitted_at DESC
    """
    cursor.execute(query, (f"%{name_fragment}%",))
    rows = cursor.fetchall()
    cursor.close()
    conn.close()
    return rows


def list_flagged():
    conn = get_connection()
    cursor = conn.cursor(dictionary=True)
    query = """
        SELECT r.id, a.title AS case_title, st1.name AS student_a, st2.name AS student_b,
               r.final_score, r.keyword_score, r.phrase_score, r.sentence_score, r.structural_score
        FROM similarity_results r
        JOIN assignments a ON r.assignment_id = a.id
        JOIN submissions s1 ON r.submission1_id = s1.id
        JOIN submissions s2 ON r.submission2_id = s2.id
        JOIN students st1 ON s1.student_id = st1.id
        JOIN students st2 ON s2.student_id = st2.id
        WHERE r.flagged = 1
        ORDER BY r.final_score DESC
    """
    cursor.execute(query)
    rows = cursor.fetchall()
    cursor.close()
    conn.close()
    return rows


def list_case(case_id):
    conn = get_connection()
    cursor = conn.cursor(dictionary=True)
    cursor.execute("SELECT id, title, deadline, threshold FROM assignments WHERE id = %s", (case_id,))
    case = cursor.fetchone()
    cursor.execute("""
        SELECT s.id, st.name AS student, st.roll_no, s.submitted_at
        FROM submissions s JOIN students st ON s.student_id = st.id
        WHERE s.assignment_id = %s ORDER BY s.submitted_at
    """, (case_id,))
    submissions = cursor.fetchall()
    cursor.close()
    conn.close()
    return case, submissions


def print_rows(rows, columns):
    if not rows:
        print("No results found.")
        return
    for row in rows:
        print("-" * 50)
        for col in columns:
            value = row.get(col, "")
            if col == "submission_text" and isinstance(value, str) and len(value) > 120:
                value = value[:120] + "..."
            print(f"{col:>16}: {value}")


def main():
    parser = argparse.ArgumentParser(description="TraceText search / business-logic layer")
    parser.add_argument("--keyword", help="Search submission text for a keyword or phrase")
    parser.add_argument("--student", help="Search submissions by (partial) student name")
    parser.add_argument("--flagged", action="store_true", help="List all flagged similarity pairs")
    parser.add_argument("--case", type=int, help="Show a case (assignment) and its submissions by ID")
    args = parser.parse_args()

    if args.keyword:
        rows = search_by_keyword(args.keyword)
        print_rows(rows, ["id", "student", "case_title", "submission_text", "submitted_at"])
    elif args.student:
        rows = search_by_student(args.student)
        print_rows(rows, ["id", "student", "roll_no", "case_title", "submitted_at"])
    elif args.flagged:
        rows = list_flagged()
        print_rows(rows, ["id", "case_title", "student_a", "student_b", "final_score",
                           "keyword_score", "phrase_score", "sentence_score", "structural_score"])
    elif args.case:
        case, submissions = list_case(args.case)
        if not case:
            print("Case not found.")
            return
        print(f"CASE #{case['id']:03d} — {case['title']}")
        print(f"Deadline: {case['deadline']} | Threshold: {case['threshold']}%")
        print_rows(submissions, ["id", "student", "roll_no", "submitted_at"])
    else:
        parser.print_help()


if __name__ == "__main__":
    main()
