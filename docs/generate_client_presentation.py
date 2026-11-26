#!/usr/bin/env python3
"""Generate NMF Tutors client presentation PDF."""

from pathlib import Path

from reportlab.lib.colors import Color, HexColor, white
from reportlab.lib.pagesizes import A4, landscape
from reportlab.lib.units import mm
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.pdfgen import canvas

OUT = Path(__file__).resolve().parent / "NMF_Tutors_Client_Presentation.pdf"
PAGE = landscape(A4)
W, H = PAGE

NAVY = HexColor("#0F2744")
INK = HexColor("#142033")
MUTED = HexColor("#5B6B7C")
ACCENT = HexColor("#0E7C66")
LIGHT = HexColor("#F4F7FA")
CARD = HexColor("#FFFFFF")
LINE = HexColor("#D5DEE8")
SOFT = HexColor("#E8F5F1")


def draw_bg(c: canvas.Canvas, variant: str = "light") -> None:
    if variant == "dark":
        c.setFillColor(NAVY)
        c.rect(0, 0, W, H, fill=1, stroke=0)
        c.setFillColor(HexColor("#163556"))
        c.circle(W - 40 * mm, H - 20 * mm, 90 * mm, fill=1, stroke=0)
        c.setFillColor(HexColor("#0C1E35"))
        c.circle(30 * mm, 20 * mm, 70 * mm, fill=1, stroke=0)
        return

    c.setFillColor(LIGHT)
    c.rect(0, 0, W, H, fill=1, stroke=0)
    c.setFillColor(SOFT)
    path = c.beginPath()
    path.moveTo(0, H)
    path.lineTo(W * 0.42, H)
    path.lineTo(W * 0.28, 0)
    path.lineTo(0, 0)
    path.close()
    c.drawPath(path, fill=1, stroke=0)


def footer(c: canvas.Canvas, page: int, total: int, dark: bool = False) -> None:
    c.setFont("Helvetica", 8)
    c.setFillColor(Color(1, 1, 1, alpha=0.55) if dark else MUTED)
    c.drawString(18 * mm, 8 * mm, "NMF Tutors — Learning Platform")
    c.drawRightString(W - 18 * mm, 8 * mm, f"{page} / {total}")


def heading(c: canvas.Canvas, title: str, subtitle: str | None = None, y: float | None = None) -> float:
    y = H - 22 * mm if y is None else y
    c.setFillColor(NAVY)
    c.setFont("Helvetica-Bold", 26)
    c.drawString(18 * mm, y, title)
    y -= 8 * mm
    c.setStrokeColor(ACCENT)
    c.setLineWidth(3)
    c.line(18 * mm, y + 3 * mm, 18 * mm + 28 * mm, y + 3 * mm)
    if subtitle:
        y -= 7 * mm
        c.setFillColor(MUTED)
        c.setFont("Helvetica", 11)
        c.drawString(18 * mm, y, subtitle)
        y -= 4 * mm
    return y - 6 * mm


def bullet(c: canvas.Canvas, x: float, y: float, text: str, max_width: float = 110 * mm) -> float:
    c.setFillColor(ACCENT)
    c.circle(x + 1.5 * mm, y + 1.5 * mm, 1.2 * mm, fill=1, stroke=0)
    c.setFillColor(INK)
    c.setFont("Helvetica", 11)
    words = text.split()
    lines: list[str] = []
    current = ""
    for word in words:
        trial = f"{current} {word}".strip()
        if c.stringWidth(trial, "Helvetica", 11) <= max_width:
            current = trial
        else:
            if current:
                lines.append(current)
            current = word
    if current:
        lines.append(current)
    for i, line in enumerate(lines):
        c.drawString(x + 5 * mm, y - i * 5 * mm, line)
    return y - max(5, len(lines) * 5) * mm - 2.5 * mm


def card(c: canvas.Canvas, x: float, y: float, w: float, h: float) -> None:
    c.setFillColor(CARD)
    c.setStrokeColor(LINE)
    c.setLineWidth(0.8)
    c.roundRect(x, y - h, w, h, 6, fill=1, stroke=1)


def card_title(c: canvas.Canvas, x: float, y: float, title: str) -> None:
    c.setFillColor(NAVY)
    c.setFont("Helvetica-Bold", 12)
    c.drawString(x, y, title)


TOTAL = 11


def slide_title(c: canvas.Canvas) -> None:
    draw_bg(c, "dark")
    c.setFillColor(HexColor("#7DDFC8"))
    c.setFont("Helvetica", 12)
    c.drawString(22 * mm, H - 28 * mm, "CLIENT DELIVERY PRESENTATION")
    c.setFillColor(white)
    c.setFont("Helvetica-Bold", 40)
    c.drawString(22 * mm, H - 52 * mm, "NMF Tutors")
    c.setFont("Helvetica-Bold", 24)
    c.drawString(22 * mm, H - 66 * mm, "Learning Management Platform")
    c.setFillColor(Color(1, 1, 1, alpha=0.8))
    c.setFont("Helvetica", 13)
    c.drawString(22 * mm, H - 82 * mm, "A complete tutoring portal — admin, teachers, students,")
    c.drawString(22 * mm, H - 90 * mm, "public website, and growth tools — delivered in three phases.")
    c.setFillColor(ACCENT)
    c.roundRect(22 * mm, 28 * mm, 78 * mm, 12 * mm, 4, fill=1, stroke=0)
    c.setFillColor(white)
    c.setFont("Helvetica-Bold", 10)
    c.drawString(26 * mm, 32 * mm, "Live: nmf-tutors.socionest.pk")
    c.setFillColor(Color(1, 1, 1, alpha=0.7))
    c.setFont("Helvetica", 10)
    c.drawRightString(W - 22 * mm, 32 * mm, "Phases 1 · 2 · 3 complete")
    footer(c, 1, TOTAL, dark=True)


def slide_agenda(c: canvas.Canvas) -> None:
    draw_bg(c)
    y = heading(c, "What we will cover", "A clear walkthrough of what was built and why it matters")
    items = [
        ("01", "Platform at a glance", "Who uses it and what problem it solves"),
        ("02", "Phase 1 — Core portal", "Accounts, scheduling, Meet links, notifications"),
        ("03", "Phase 2 — Website & CMS", "Public site, editable content, Support Staff"),
        ("04", "Phase 3 — Growth", "Tutors, resources, progress, support, reports"),
        ("05", "Security & delivery", "Roles, live deployment, commercial summary"),
    ]
    for i, (num, title, desc) in enumerate(items):
        x = 18 * mm + (i % 3) * 88 * mm
        top = y - (i // 3) * 52 * mm
        card(c, x, top, 82 * mm, 42 * mm)
        c.setFillColor(ACCENT)
        c.setFont("Helvetica-Bold", 16)
        c.drawString(x + 6 * mm, top - 14 * mm, num)
        card_title(c, x + 6 * mm, top - 24 * mm, title)
        c.setFillColor(MUTED)
        c.setFont("Helvetica", 9)
        c.drawString(x + 6 * mm, top - 32 * mm, desc)
    footer(c, 2, TOTAL)


def slide_overview(c: canvas.Canvas) -> None:
    draw_bg(c)
    y = heading(c, "Platform at a glance", "One system for operations, teaching, learning, and marketing")
    roles = [
        ("Admin / Super Admin", ["Manage people & courses", "Schedule classes", "CMS, reports, audit"]),
        ("Support Staff", ["Day-to-day operations", "Users & sessions", "No CMS / settings"]),
        ("Teachers", ["Timetable & Meet links", "Resources & assignments", "Progress & support tickets"]),
        ("Students", ["Personal schedule", "Join live classes", "Assignments & resources"]),
        ("Public visitors", ["Browse website & tutors", "Contact form", "Teacher applications"]),
    ]
    for i, (title, points) in enumerate(roles):
        x = 16 * mm + i * 54 * mm
        card(c, x, y, 50 * mm, 88 * mm)
        c.setFillColor(SOFT)
        c.roundRect(x, y - 16 * mm, 50 * mm, 16 * mm, 6, fill=1, stroke=0)
        c.setFillColor(NAVY)
        c.setFont("Helvetica-Bold", 9)
        c.drawCentredString(x + 25 * mm, y - 10 * mm, title)
        py = y - 26 * mm
        for point in points:
            c.setFillColor(INK)
            c.setFont("Helvetica", 8)
            c.drawString(x + 4 * mm, py, "•  " + point)
            py -= 8 * mm
    footer(c, 3, TOTAL)


def slide_phase1(c: canvas.Canvas) -> None:
    draw_bg(c)
    y = heading(c, "Phase 1 — Core Tutoring Portal", "Secure day-to-day teaching operations, live in production")
    left = [
        "Admin creates and manages teacher & student accounts",
        "Assign teachers to students / courses",
        "Schedule classes with date, time, and status",
        "Google Meet link per class for teacher & student",
        "Email + in-app notifications (scheduled & reminders)",
        "Secure login, logout, and password reset",
        "Role-based access — users only see their own data",
    ]
    right_title = "Outcomes for NMF"
    right = [
        "One place to run the tutoring business",
        "Teachers and students always know when to join",
        "Meet links ready at class time",
        "Foundation ready for website & growth features",
    ]
    card(c, 16 * mm, y, 155 * mm, 105 * mm)
    card_title(c, 22 * mm, y - 10 * mm, "What was delivered")
    by = y - 20 * mm
    for item in left:
        by = bullet(c, 22 * mm, by, item, 140 * mm)
    card(c, 178 * mm, y, 100 * mm, 105 * mm)
    card_title(c, 184 * mm, y - 10 * mm, right_title)
    by = y - 20 * mm
    for item in right:
        by = bullet(c, 184 * mm, by, item, 85 * mm)
    footer(c, 4, TOTAL)


def slide_phase2(c: canvas.Canvas) -> None:
    draw_bg(c)
    y = heading(c, "Phase 2 — Public Website + CMS", "Marketing site your team can edit without developers")
    cols = [
        ("Public pages", [
            "Homepage",
            "About, Curriculum, How It Works",
            "FAQs & Contact form",
            "Policies, Privacy, Terms",
            "Blog / learning articles",
        ]),
        ("Admin CMS", [
            "Edit pages, FAQs, blog posts",
            "Publish / unpublish content",
            "Nav labels, SEO meta fields",
            "Visual front-page editing",
            "Contact inbox for enquiries",
        ]),
        ("Admin roles", [
            "Super Admin — full access",
            "Support Staff — operations only",
            "CMS & settings protected",
            "Audit-ready permission model",
            "Scalable for future roles",
        ]),
    ]
    for i, (title, items) in enumerate(cols):
        x = 16 * mm + i * 90 * mm
        card(c, x, y, 84 * mm, 105 * mm)
        c.setFillColor(ACCENT)
        c.roundRect(x + 6 * mm, y - 14 * mm, 28 * mm, 6 * mm, 2, fill=1, stroke=0)
        card_title(c, x + 6 * mm, y - 24 * mm, title)
        by = y - 36 * mm
        for item in items:
            by = bullet(c, x + 6 * mm, by, item, 70 * mm)
    footer(c, 5, TOTAL)


def slide_phase3(c: canvas.Canvas) -> None:
    draw_bg(c)
    y = heading(c, "Phase 3 — Growth & Platform Maturity", "From running classes to growing the tutoring brand")
    features = [
        ("Teacher applications", "Teachers self-register; admin approves or rejects"),
        ("Tutor showcase", "Public tutor profiles with subjects & experience"),
        ("Enrollment requests", "Visitors request tutoring; admin follows up"),
        ("Resource library", "Notes, worksheets, and files for learning"),
        ("Assignments", "Instructions, deadlines, submissions, feedback"),
        ("Attendance & progress", "Lesson history, topics, tutor notes over time"),
        ("Support tickets", "Teachers raise issues; admin tracks to resolved"),
        ("Session recordings", "Attach recording links to past classes"),
        ("Reports & analytics", "Workload, attendance trends, engagement views"),
        ("Audit logs", "Sensitive admin actions recorded with detail"),
    ]
    for i, (title, desc) in enumerate(features):
        col = i % 2
        row = i // 2
        x = 16 * mm + col * 138 * mm
        top = y - row * 18 * mm
        c.setFillColor(ACCENT)
        c.circle(x + 2 * mm, top + 1.5 * mm, 1.4 * mm, fill=1, stroke=0)
        c.setFillColor(NAVY)
        c.setFont("Helvetica-Bold", 10)
        c.drawString(x + 7 * mm, top, title)
        c.setFillColor(MUTED)
        c.setFont("Helvetica", 9)
        c.drawString(x + 52 * mm, top, desc)
    footer(c, 6, TOTAL)


def slide_security(c: canvas.Canvas) -> None:
    draw_bg(c)
    y = heading(c, "Security, roles & reliability", "Built so the right people see the right things")
    left = [
        "Authenticated routes protected end-to-end",
        "Role-based access for Admin, Teacher, Student",
        "Super Admin vs Support Staff capabilities",
        "Password hashing and reset flows",
        "Teachers/students isolated to their own data",
        "Audit trail for sensitive admin actions",
    ]
    right = [
        "Deployed on VPS with production config",
        "HTTPS-ready domain: nmf-tutors.socionest.pk",
        "Feature phases can be gated by environment",
        "Modern stack: Laravel + React (Inertia)",
        "Google Meet links stored per class",
        "Email + in-app notification channels",
    ]
    card(c, 16 * mm, y, 130 * mm, 100 * mm)
    card_title(c, 22 * mm, y - 12 * mm, "Access control")
    by = y - 24 * mm
    for item in left:
        by = bullet(c, 22 * mm, by, item, 115 * mm)
    card(c, 154 * mm, y, 130 * mm, 100 * mm)
    card_title(c, 160 * mm, y - 12 * mm, "Delivery & stack")
    by = y - 24 * mm
    for item in right:
        by = bullet(c, 160 * mm, by, item, 115 * mm)
    footer(c, 7, TOTAL)


def slide_demo(c: canvas.Canvas) -> None:
    draw_bg(c)
    y = heading(c, "How to explore the live platform", "Suggested walkthrough for the client demo")
    steps = [
        ("1", "Open the site", "Visit nmf-tutors.socionest.pk — browse public pages & tutors"),
        ("2", "Sign in as Admin", "Show dashboard, users, schedule, CMS pages, reports"),
        ("3", "Teacher view", "Timetable, Meet join, resources, assignments, tickets"),
        ("4", "Student view", "Personal schedule and class join experience"),
        ("5", "CMS edit", "Edit a website page and confirm it updates live"),
        ("6", "Support Staff", "Show operational access without CMS/settings"),
    ]
    for i, (num, title, desc) in enumerate(steps):
        row = i // 3
        col = i % 3
        x = 16 * mm + col * 90 * mm
        top = y - row * 55 * mm
        card(c, x, top, 84 * mm, 46 * mm)
        c.setFillColor(NAVY)
        c.circle(x + 12 * mm, top - 14 * mm, 7 * mm, fill=1, stroke=0)
        c.setFillColor(white)
        c.setFont("Helvetica-Bold", 12)
        c.drawCentredString(x + 12 * mm, top - 17 * mm, num)
        card_title(c, x + 24 * mm, top - 12 * mm, title)
        c.setFillColor(MUTED)
        c.setFont("Helvetica", 9)
        # wrap desc
        words = desc.split()
        line = ""
        ly = top - 24 * mm
        for word in words:
            trial = f"{line} {word}".strip()
            if c.stringWidth(trial, "Helvetica", 9) < 70 * mm:
                line = trial
            else:
                c.drawString(x + 8 * mm, ly, line)
                ly -= 4.5 * mm
                line = word
        if line:
            c.drawString(x + 8 * mm, ly, line)
    footer(c, 8, TOTAL)


def slide_commercial(c: canvas.Canvas) -> None:
    draw_bg(c)
    y = heading(c, "Commercial summary", "Agreed one-time development scope")
    rows = [
        ("Phase 1", "Core portal + production deployment", "PKR 60,000"),
        ("Phase 2", "Public website + CMS + admin roles", "PKR 35,000"),
        ("Phase 3", "Growth & platform maturity features", "PKR 45,000"),
        ("Total", "All three phases delivered", "PKR 140,000"),
    ]
    # table header
    x = 20 * mm
    top = y
    c.setFillColor(NAVY)
    c.roundRect(x, top - 14 * mm, 255 * mm, 14 * mm, 4, fill=1, stroke=0)
    c.setFillColor(white)
    c.setFont("Helvetica-Bold", 10)
    c.drawString(x + 6 * mm, top - 9 * mm, "Phase")
    c.drawString(x + 50 * mm, top - 9 * mm, "Scope")
    c.drawRightString(x + 248 * mm, top - 9 * mm, "Investment")
    for i, (phase, scope, cost) in enumerate(rows):
        yy = top - 14 * mm - (i + 1) * 16 * mm
        if i % 2 == 0:
            c.setFillColor(CARD)
        else:
            c.setFillColor(SOFT)
        if i == 3:
            c.setFillColor(HexColor("#D8F3EB"))
        c.rect(x, yy, 255 * mm, 16 * mm, fill=1, stroke=0)
        c.setFillColor(NAVY if i == 3 else INK)
        c.setFont("Helvetica-Bold" if i == 3 else "Helvetica", 11)
        c.drawString(x + 6 * mm, yy + 5 * mm, phase)
        c.setFont("Helvetica", 11)
        c.drawString(x + 50 * mm, yy + 5 * mm, scope)
        c.setFont("Helvetica-Bold", 11)
        c.drawRightString(x + 248 * mm, yy + 5 * mm, cost)
    c.setStrokeColor(LINE)
    c.rect(x, top - 14 * mm - 4 * 16 * mm, 255 * mm, 14 * mm + 4 * 16 * mm, fill=0, stroke=1)

    c.setFillColor(MUTED)
    c.setFont("Helvetica", 10)
    c.drawString(20 * mm, 28 * mm, "Separate recurring costs (client / providers): VPS hosting · Domain · Google Workspace / email")
    c.drawString(20 * mm, 21 * mm, "Not included in this build: payments, mobile apps, live video hosting, AI tutoring, parent accounts")
    footer(c, 9, TOTAL)


def slide_success(c: canvas.Canvas) -> None:
    draw_bg(c)
    y = heading(c, "Definition of success — achieved", "What NMF can do today")
    items = [
        "Admins manage tutors, students, courses, and class schedules",
        "Teachers and students securely access their own dashboards and timetables",
        "Scheduled classes provide Google Meet access to the right people",
        "Notifications support class scheduling and reminders",
        "Public website content is editable without developer involvement",
        "Tutor discovery, resources, assignments, progress, support, recordings,",
        "   reporting, and audit logs extend the same platform — no rebuild required",
        "Permissions remain enforced across Super Admin, Support, Teacher, and Student",
    ]
    card(c, 16 * mm, y, 260 * mm, 110 * mm)
    by = y - 16 * mm
    for item in items:
        by = bullet(c, 24 * mm, by, item.strip(), 240 * mm)
    footer(c, 10, TOTAL)


def slide_close(c: canvas.Canvas) -> None:
    draw_bg(c, "dark")
    c.setFillColor(white)
    c.setFont("Helvetica-Bold", 32)
    c.drawCentredString(W / 2, H / 2 + 18 * mm, "Thank you")
    c.setFillColor(Color(1, 1, 1, alpha=0.85))
    c.setFont("Helvetica", 13)
    c.drawCentredString(W / 2, H / 2 + 4 * mm, "NMF Tutors Learning Platform — ready for day-to-day use and growth")
    c.setFillColor(ACCENT)
    c.roundRect(W / 2 - 55 * mm, H / 2 - 18 * mm, 110 * mm, 12 * mm, 4, fill=1, stroke=0)
    c.setFillColor(white)
    c.setFont("Helvetica-Bold", 10)
    c.drawCentredString(W / 2, H / 2 - 14 * mm, "nmf-tutors.socionest.pk")
    c.setFillColor(Color(1, 1, 1, alpha=0.65))
    c.setFont("Helvetica", 10)
    c.drawCentredString(W / 2, 28 * mm, "Questions & next steps welcome")
    footer(c, 11, TOTAL, dark=True)


def main() -> None:
    c = canvas.Canvas(str(OUT), pagesize=PAGE)
    slides = [
        slide_title,
        slide_agenda,
        slide_overview,
        slide_phase1,
        slide_phase2,
        slide_phase3,
        slide_security,
        slide_demo,
        slide_commercial,
        slide_success,
        slide_close,
    ]
    for i, fn in enumerate(slides):
        fn(c)
        if i < len(slides) - 1:
            c.showPage()
    c.save()
    print(OUT)


if __name__ == "__main__":
    main()
