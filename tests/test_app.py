"""End-to-end test: python3 tests/test_app.py  (needs PHP with pdo_sqlite).

Runs the real pages over HTTP against a temporary SQLite copy of the schema,
so it does not touch your MySQL data. It does not test MySQL-specific behaviour.
"""
import datetime as dt
import http.cookiejar
import http.server
import json
import threading
import os
import re
import socket
import sqlite3
import subprocess
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
passed = 0
MANILA = dt.timezone(dt.timedelta(hours=8))


def check(condition, label):
    global passed
    assert condition, "FAILED: " + label
    passed += 1
    print("ok -", label)


def make_database(path):
    sql = (ROOT / "database/schema.sql").read_text()
    sql = re.sub(r"CREATE DATABASE.*?;|USE .*?;", "", sql)
    sql = sql.replace("INT AUTO_INCREMENT PRIMARY KEY", "INTEGER PRIMARY KEY AUTOINCREMENT")
    sql = sql.replace("ENUM('student','admin')", "TEXT").replace(" ENGINE=InnoDB", "")
    with sqlite3.connect(path) as con:
        con.executescript(sql)


class FakeBrevo(http.server.BaseHTTPRequestHandler):
    """Stands in for the Brevo API, so no real email is sent."""
    inbox = []
    status = 201

    def do_POST(self):
        body = json.loads(self.rfile.read(int(self.headers["content-length"])))
        if FakeBrevo.status == 201:
            FakeBrevo.inbox.append({**body, "key": self.headers["api-key"]})
        self.send_response(FakeBrevo.status)
        self.end_headers()
        self.wfile.write(b'{"messageId":"test"}')

    def log_message(self, *args):
        pass


def last_code():
    return re.search(r"code is: (\d{6})", FakeBrevo.inbox[-1]["textContent"]).group(1)


def sign_up(browser, name, email, password):
    browser.request("register")
    browser.post("register", full_name=name, email=email, password=password, confirm=password)
    return browser.post("verify", code=last_code())


class Browser:
    def __init__(self, base):
        self.base = base
        jar = http.cookiejar.CookieJar()
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
        self.token = ""

    def request(self, page, data=None):
        body = urllib.parse.urlencode(data).encode() if data is not None else None
        try:
            with self.opener.open(self.base + page, body) as r:
                status, html, url = r.status, r.read().decode(), r.url
        except urllib.error.HTTPError as err:
            status, html, url = err.code, err.read().decode(), err.url
        found = re.search(r'name="csrf" value="(\w+)"', html)
        if found:
            self.token = found.group(1)
        return status, html, url

    def post(self, page, **data):
        return self.request(page, {"csrf": self.token, **data})


def main():
    tmp = tempfile.TemporaryDirectory()
    db_path = os.path.join(tmp.name, "test.sqlite")
    make_database(db_path)
    with socket.socket() as s:
        s.bind(("127.0.0.1", 0))
        port = s.getsockname()[1]
    brevo = http.server.ThreadingHTTPServer(("127.0.0.1", 0), FakeBrevo)
    threading.Thread(target=brevo.serve_forever, daemon=True).start()
    env = {**os.environ, "DB_DSN": "sqlite:" + db_path, "MAIL_DRIVER": "brevo",
           "BREVO_API_KEY": "test-key", "MAIL_FROM": "lab@example.com",
           "BREVO_API_URL": f"http://127.0.0.1:{brevo.server_port}/", "no_proxy": "127.0.0.1"}
    error_log = ROOT / "storage/mail-errors.log"
    had_log = error_log.exists()
    server = subprocess.Popen(
        ["php", "-S", f"127.0.0.1:{port}", "-t", str(ROOT / "public"), str(ROOT / "tests/router.php")],
        env=env,
        stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    try:
        time.sleep(1)
        run(f"http://127.0.0.1:{port}/", db_path, env)
    finally:
        server.terminate()
        server.wait()
        brevo.shutdown()
        tmp.cleanup()
        if not had_log:
            error_log.unlink(missing_ok=True)
    print(f"\nAll {passed} checks passed.")


def run(base, db_path, env):
    def sql(statement, *args):
        con = sqlite3.connect(db_path)
        with con:
            rows = con.execute(statement, args).fetchall()
        con.close()
        return rows

    due = (dt.datetime.now(MANILA).date() + dt.timedelta(days=3)).isoformat()
    student, other, admin = Browser(base), Browser(base), Browser(base)

    # Access control and sign up
    check(student.request("")[2].endswith("login"), "guests are sent to login")
    student.request("register")
    form = dict(full_name="Juan <b>Cruz</b>", email="juan@example.com", password="secret123", confirm="secret123")
    check(student.request("register", {**form, "csrf": "bad"})[0] == 403, "bad CSRF token rejected")
    check("do not match" in student.post("register", **{**form, "confirm": "x"})[1], "password mismatch rejected")
    check("8 to 72" in student.post("register", **{**form, "password": "a", "confirm": "a"})[1], "short password rejected")
    page = student.post("register", **form)[1]
    check("Confirm your email" in page and len(FakeBrevo.inbox) == 1, "sign up emails a code")
    mail = FakeBrevo.inbox[0]
    check(mail["key"] == "test-key" and mail["to"][0]["email"] == "juan@example.com"
          and mail["sender"]["email"] == "lab@example.com", "email API request is formed correctly")
    code = last_code()
    check(sql("SELECT code_hash FROM users")[0][0] != code, "code is stored hashed")
    check(student.request("")[2].endswith("verify"), "unconfirmed user cannot browse")
    check(student.post("borrow", id=1, due_date=due)[2].endswith("verify"), "unconfirmed user cannot borrow")
    check("wait before asking" in student.post("verify", action="resend")[1], "resend has a waiting time")
    wrong = "000000" if code != "000000" else "111111"
    for _ in range(5):
        check_page = student.post("verify", code=wrong)[1]
    check("did not work" in check_page, "wrong code rejected")
    check("did not work" in student.post("verify", code=code)[1], "locked after 5 wrong tries")
    sql("UPDATE users SET code_sent_at='2000-01-01 00:00:00'")
    student.post("verify", action="resend")
    sql("UPDATE users SET code_expires_at='2000-01-01 00:00:00'")
    check("did not work" in student.post("verify", code=last_code())[1], "expired code rejected")
    sql("UPDATE users SET code_sent_at='2000-01-01 00:00:00'")
    FakeBrevo.status = 401
    check("could not be sent" in student.post("verify", action="resend")[1], "email failure is reported")
    FakeBrevo.status = 201
    check("We sent" in student.post("verify", action="resend")[1], "can retry right after a failure")
    page = student.post("verify", code=last_code())[1]
    check("Email confirmed" in page, "correct code confirms the account")
    check("<b>Cruz</b>" not in page and "&lt;b&gt;" in page, "HTML in names is escaped")
    stored = sql("SELECT password_hash, role FROM users")[0]
    check(stored[0] != "secret123" and stored[1] == "student", "password hashed, default role is student")
    other.request("register")
    check("already registered" in other.post("register", **form)[1], "duplicate email rejected")

    # Logout and login
    check(student.request("logout")[0] == 405, "logout requires POST")
    check(student.post("logout")[2].endswith("login"), "logout works")
    check(student.request("")[2].endswith("login"), "session ends after logout")
    check("Wrong email or password" in student.post("login", email="juan@example.com", password="nope")[1], "wrong password rejected")
    check("Wrong email or password" in student.post("login", email="' OR 1=1 --", password="x")[1], "SQL injection attempt rejected")
    check("Hello, Juan" in student.post("login", email="JUAN@example.com", password="secret123")[1], "login works")

    # Admin CRUD
    sign_up(admin, "Lab Admin", "admin@example.com", "adminpass1")
    sql("UPDATE users SET role='admin' WHERE email='admin@example.com'")
    admin.request("equipment")
    check(student.request("equipment-form")[0] == 403, "student cannot open admin form")
    check(student.post("equipment-delete", id=1)[0] == 403, "student cannot delete")

    item = dict(name="Logic Analyzer", category="Instrument", description="8 channels", quantity="1")
    check("Resource added" in admin.post("equipment-form", **item)[1], "create equipment")
    item_id = sql("SELECT id FROM equipment WHERE name='Logic Analyzer'")[0][0]
    edit = f"equipment-form?id={item_id}"
    result = admin.request("equipment?q=logic")[1]
    check("Logic Analyzer" in result and "Arduino" not in result, "read and search")
    check("No resources found" in admin.request("equipment?q=%25")[1], "search wildcard is escaped")
    tools = admin.request("equipment?type=tools")[1]
    check("Soldering Iron Kit" in tools and "Oscilloscope" not in tools, "resource tabs filter items")
    check("Quantity must be" in admin.post(edit, **{**item, "quantity": "-1"})[1], "negative quantity rejected")
    check("Resource updated" in admin.post(edit, **item)[1], "saving without changes works")

    # Borrowing
    check("within the next 14 days" in student.post("borrow", id=item_id, due_date="2000-01-01")[1], "past due date rejected")
    check("Item borrowed" in student.post("borrow", id=item_id, due_date=due)[1], "borrow works")
    sign_up(other, "Ana", "ana@example.com", "secret123")
    check("not available" in other.post("borrow", id=item_id, due_date=due)[1], "cannot borrow beyond stock")
    check("Logic Analyzer" not in other.request("borrowings")[1], "students see only their own records")
    check("cannot be lower" in admin.post(edit, **{**item, "quantity": "0"})[1], "cannot reduce below borrowed count")
    admin.post(edit, **{**item, "quantity": "3"})
    check(sql("SELECT quantity, available FROM equipment WHERE id=?", item_id) == [(3, 2)], "update keeps stock consistent")
    check("already have this item" in student.post("borrow", id=item_id, due_date=due)[1], "no duplicate borrow")
    check(sql("SELECT available FROM equipment WHERE id=?", item_id) == [(2,)], "duplicate borrow rolled back")
    check("Cannot delete" in admin.post("equipment-delete", id=item_id)[1], "item with history cannot be deleted")

    # Returning
    record = sql("SELECT id FROM borrowings")[0][0]
    check(student.post("return", id=record)[0] == 403, "student cannot mark returns")
    sql("UPDATE borrowings SET due_date='2000-01-01'")
    check("Overdue" in student.request("borrowings")[1], "overdue status shown")
    check("marked as returned" in admin.post("return", id=record)[1], "return works")
    check("already returned" in admin.post("return", id=record)[1], "double return blocked")
    check(sql("SELECT available FROM equipment WHERE id=?", item_id) == [(3,)], "stock restored once")

    # Delete
    check("Resource deleted" in admin.post("equipment-delete", id=5)[1], "delete equipment")
    check(sql("SELECT COUNT(*) FROM equipment WHERE id=5") == [(0,)], "row removed")

    # Activity tracker
    def at(**delta):
        return (dt.datetime.now(MANILA) + dt.timedelta(**delta)).strftime("%Y-%m-%d")

    student.request("activity-form")
    task = dict(title="Logic circuit report", subject="Digital Logic", notes="", due_at=at(days=10), remind_days="1")
    check("cannot be in the past" in student.post("activity-form", **{**task, "due_at": at(days=-1)})[1], "past due date rejected")
    check("Activity added" in student.post("activity-form", **task)[1], "create activity")
    task_id = sql("SELECT id FROM activities")[0][0]
    edit = f"activity-form?id={task_id}"
    check("badge upcoming" in student.request("activities")[1], "far deadline is upcoming")
    check("Logic circuit report" not in student.request("activities?show=completed")[1], "activity tabs filter")
    check("Select a subject." in student.post(edit, **{**task, "subject": "Nope"})[1], "unknown subject rejected")
    check("Logic circuit report" not in other.request("activities")[1], "activities are private")
    check("Activity not found" in other.request(edit)[1], "cannot open another user's activity")
    other.post("activity-action", id=task_id, action="delete")
    check(sql("SELECT COUNT(*) FROM activities") == [(1,)], "cannot delete another user's activity")

    def remind():
        return subprocess.run(["php", str(ROOT / "cron/send_reminders.php")], env=env,
                              capture_output=True, text=True, check=True).stdout.strip()

    check(remind() == "Reminders sent: 0, failed: 0", "no reminder too early")
    soon = {**task, "due_at": at()}
    check("Activity updated" in student.post(edit, **soon)[1], "update activity")
    check("1 due soon" in student.request("")[1], "in-app reminder shown")
    FakeBrevo.status = 500
    check(remind() == "Reminders sent: 0, failed: 1", "failed reminder is counted")
    FakeBrevo.status = 201
    check(remind() == "Reminders sent: 1, failed: 0", "failed reminder is retried")
    check("Logic circuit report" in FakeBrevo.inbox[-1]["subject"], "reminder names the activity")
    check(remind() == "Reminders sent: 0, failed: 0", "reminder is sent only once")
    student.post(edit, **{**soon, "notes": "Add diagram"})
    check(remind() == "Reminders sent: 0, failed: 0", "editing notes does not resend")
    student.post(edit, **{**soon, "due_at": at(days=1), "remind_days": "3"})
    check("Marked as done" in student.post("activity-action", id=task_id, action="done")[1], "mark done")
    check(remind() == "Reminders sent: 0, failed: 0", "finished activity is not reminded")
    check("Unfinished activities:" not in student.request("")[1], "banner clears when done")
    student.post("activity-action", id=task_id, action="reopen")
    check(remind() == "Reminders sent: 1, failed: 0", "new due date gets a new reminder")
    sql("UPDATE activities SET due_at='2000-01-01 00:00:00', remind_at='1999-12-31 00:00:00'")
    check("1 overdue" in student.request("")[1], "overdue activity flagged")
    check("Activity deleted" in student.post("activity-action", id=task_id, action="delete")[1], "delete activity")

    # App files
    for name in ["img/campus.jpg", "manifest.json", "sw.js", "app.js", "offline.html", "icons/icon-192.png", "icons/icon-512.png"]:
        with urllib.request.urlopen(base + name) as response:
            check(response.status == 200, name + " is served")


if __name__ == "__main__":
    main()
