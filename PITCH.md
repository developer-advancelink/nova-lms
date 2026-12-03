# Pitching NOVA — Ministry of Defence build

Everything below is already loaded. Re-run it any time with:

```bash
php artisan db:seed --class=ShowcaseSeeder
```

It is deterministic, so the walkthrough is identical every time, and dates
are relative to the day you run it — "due today" is genuinely today.

---

## Before you start

| Check | Command |
|---|---|
| App server | `php artisan serve --port=8000` |
| Assets | `npm run dev` — **without this the site loads unstyled** |

Open <http://127.0.0.1:8000>.

---

## Logins

Password for every account: `password`

| Role | Email | Who they are |
|---|---|---|
| Student | `amin@nova.edu` | Amin Haziq — the account to demonstrate; has unread chats, starred modules and work in every state |
| Lecturer | `rashid@nova.edu` | Dr. Rashid — teaches all three SPT modules, so the lecturer side is one login |
| Dept. admin | `spt.admin@nova.edu` | Hajah Mariam — runs SPT only |
| Dept. admin | `pe.admin@nova.edu` | Awang Zulkifli — runs PE only |
| Central admin | `oversight@nova.edu` | Pengiran Haji Osman — runs both departments |
| System admin | `admin@nova.edu` | Manages admins and sees system totals only |

---

## A route through the system

### 1. Sign in — as Amin Haziq

- The **globe button** in the top bar switches the whole interface between
  **English** and **Bahasa Melayu**. It persists, and survives signing out.
  Worth doing early: it lands better before people have read the screen.

### 2. Student dashboard

- Department and system announcements at the top.
- Starred modules, the to-do queue, what is coming up, recent feedback.

### 3. Courses → AGR101 Padi Cultivation

Walk the tabs along the left of the module:

- **Modules** — materials grouped by week and by type. Note *Field Record
  — Worked Example* under its own heading: the three built-in types are
  Notes, Tutorial and Slides, and a lecturer named that fourth one.
- **Assignments** — four, each in a different state:

  | Assignment | Shows |
  |---|---|
  | Portfolio Review | Still open, hand-in form offered |
  | Field Plot Measurement Exercise | **Due today** badge |
  | Irrigation Schedule Report | Handed in, awaiting marks |
  | Problem Set 2 — Pests and Disease | Marked — 78 / 100 with written feedback |

- Open **Irrigation Schedule Report**. The full brief, the deadline, what it is
  marked out of, who set it — and the handed-in file, with **Download**
  (it opens; these are real PDFs) and **Remove**. Add another file to show
  a submission is a set, not one document.
- Open **Problem Set 2 — Pests and Disease** to show a marked submission: the
  score, the letter grade, the lecturer's feedback, and the hand-in now closed.

### 4. Calendar

Every class and deadline for the student's modules. Filter by module or by
type; the right-hand panel lists what is coming.

### 5. Chats

- Two unread conversations waiting.
- Direct message with Dr. Rashid about an assignment.
- **AGR101 Field Study Group** — a group chat tied to the module, with a file
  shared in it.
- **+ New** → search for people **by name or by email address**.
- One archived conversation, to show the list can be tidied.

### 6. Sign out, in as Dr. Rashid — the lecturer side

- **Dashboard** — active modules, pending submissions to grade, quick actions.
- **AGR101 → Grades** — the whole cohort for each assignment. Each student's
  handed-in files are linked under their name, with **Late · 2 days 5 hours**
  in red on the ones that missed the deadline. Enter a mark and feedback and
  save; the letter grade and the cohort average update.
- **AGR101 → Modules** — upload a file. The type dropdown has
  **Other…**, which asks you to name the type; it becomes its own heading in
  the outline.
- **Announcements** — post to the module.

### 7. Sign out, in as Hajah Mariam — department admin

- **Dashboard** — her department only, with an attention queue: accounts with
  no department, modules with nobody enrolled, students on nothing.
- **Accounts** — create an account, set role, department and level of access.
- **Modules** — create one, assign a lecturer, manage the roster.
- **Announcements** — post to the whole department, or narrow to staff or
  students only.

### 8. Sign in as Pengiran Haji Osman, then NOVA Administrator

The point of these two is the contrast, and it is quick:

- **Central admin** sees both departments and every account.
- **System admin** sees admin accounts and system totals, and no students,
  lecturers or modules at all.

That is role-based access doing something visible, rather than a bullet on
a slide.

---

## What is loaded

| | |
|---|---|
| Accounts | 30 — 4 admins, 6 lecturers, 20 students |
| Modules | 8 across two departments |
| Enrolments | 50, with starred favourites |
| Materials | 26 across weeks 1–4, including lecturer-named types |
| Assignments | 11 — four on AGR101, one on each other module |
| Submissions | 42, with 46 files — 9 late, 4 with more than one file |
| Announcements | 6 — department, role-narrowed and module |
| Chats | 5 — direct, group, attachment, archived, pinned, unread |
| Timetable | 11 weekly slots |

Four assignments on the module the walkthrough opens, and one on each of the
others. Every state the app can draw is on that one Assignments tab, where it
can be pointed at; repeating those states across the other modules only made
the student's calendar and to-do queue longer.

---

## Two things to know

**Your test upload was removed.** A file called *ACADEMIC ROBE FITTING AND
DEPOSIT FORM_2026.pdf* was attached to Ampuan Zuhairah's submission from
when you were trying the feature. The seeder clears submitted files, so it
is gone — worth knowing in case you wanted it.

**The demo tenant still exists.** `APP_TENANT=demo` runs the same code as an
invented institution with neutral branding, on port 8001. If the client ever
asks to see it without the Ministry's name on it, that is what it is for.

---

## If something goes wrong mid-pitch

```bash
php artisan db:seed --class=ShowcaseSeeder
```

Rebuilds every module, assignment, submission, announcement and chat in a
few seconds. Logins are untouched.
