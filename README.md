# Campus IT Service Request Tracker

A small internal web application where campus users (staff, faculty and students) submit IT service requests, and IT agents work those requests through a defined lifecycle to completion. It has a web interface, a relational database, a token-authenticated REST API and an automated test suite.

All data in this repository is fictional.

---

## Contents

1. [Features](#features)
2. [Technology stack](#technology-stack)
3. [Installation](#installation)
4. [Demo accounts](#demo-accounts)
5. [Running the tests](#running-the-tests)
6. [Architecture overview](#architecture-overview)
7. [Database](#database)
8. [Lifecycle rules](#lifecycle-rules)
9. [REST API](#rest-api)
10. [Security decisions](#security-decisions)
11. [Accessibility and responsive design](#accessibility-and-responsive-design)
12. [Assumptions](#assumptions)
13. [Known limitations and future improvements](#known-limitations-and-future-improvements)
14. [AI usage](#ai-usage)

---

## Features

| Requirement | Where it lives |
|---|---|
| Sign-in with two roles (Requester, Agent) and seeded demo accounts | Laravel Fortify login, `users.role`, `DatabaseSeeder` |
| Submit a request with title, description, category and priority, validated on the server | `StoreServiceRequestRequest`, create form |
| Requesters see only their own requests; agents see all and can filter by state | `ServiceRequest::visibleTo()` scope, `ServiceRequestPolicy` |
| Each request shows its number, title, state, priority, requester, assigned agent and dates | Request list and detail pages, `ServiceRequestResource` |
| Agents assign requests to themselves and move them through the lifecycle | `ServiceRequestLifecycle::assign()` and `transition()` |
| Allowed state transitions enforced on the server; all others rejected with a clear error | `ServiceRequestLifecycle::TRANSITIONS` |
| Every state change recorded with who, when, previous and new state, and note | `service_request_histories`, history timeline on the detail page |
| JSON REST API to list, view, create and change the state of requests | `routes/api.php`, `Api\ServiceRequestController` |
| Relational database with migrations and seed data | SQLite, `database/migrations`, `database/seeders` |
| Automated tests | Pest, `tests/Feature` |

---

## Technology stack

| Layer | Choice |
|---|---|
| Language / framework | PHP 8.4, Laravel 13 |
| Front end | React 19 with TypeScript, Inertia.js 3, Tailwind CSS 4 (Laravel React starter kit) |
| Database | SQLite (no server required) via Eloquent ORM |
| Web authentication | Laravel Fortify (session login), from the starter kit |
| API authentication | Laravel Sanctum personal access tokens |
| Tests | Pest 5 |
| Code quality | Laravel Pint (PHP style), Larastan / PHPStan level 7, `vp check` (TypeScript lint and format) |

The only package added beyond the starter kit is `laravel/sanctum`, the first-party package for API tokens.

---

## Installation

### Requirements

- PHP 8.3 or newer with the `pdo_sqlite` and `sqlite3` extensions
- Composer 2
- Node.js 22 or newer and npm (developed on Node.js 24)

### Steps

```bash
git clone https://github.com/joseph-emmanuel/campus-it-service-tracker.git
cd campus-it-service-tracker

composer install
npm install

cp .env.example .env
php artisan key:generate

touch database/database.sqlite
php artisan migrate --seed

npm run build
php artisan serve
```

Open <http://localhost:8000> and sign in with one of the demo accounts below.

To reset the database to the original demo data at any time:

```bash
php artisan migrate:fresh --seed
```

### Configuration and secrets

No secrets are committed. All configuration comes from environment variables in `.env`, which is git-ignored; `.env.example` is the template. `php artisan key:generate` creates the application key locally. The demo passwords below are for fictional seeded accounts only.

---

## Demo accounts

All accounts are fictional. Every password is `password`.

| Name | Email | Role |
|---|---|---|
| Alex Rivera | `alex@example.com` | Requester |
| Sam Patel | `sam@example.com` | Requester |
| Morgan Lee | `agent@example.com` | Agent |

The seeder also creates five sample requests, all created through the same lifecycle service the application uses, so each has a valid history:

| Number | Requester | State |
|---|---|---|
| REQ-000001 | Alex | Resolved (Alex can close or reopen it) |
| REQ-000002 | Alex | New |
| REQ-000003 | Sam | In Progress |
| REQ-000004 | Sam | Closed |
| REQ-000005 | Sam | New |

Signed in as Alex, opening `/requests/3` (Sam's request) returns **403 Forbidden**.

---

## Running the tests

```bash
php artisan test
```

The suite contains 69 passing tests (plus 2 skipped starter-kit tests for two-factor authentication, which is disabled). The three tests the assignment requires are:

| Required test | Test |
|---|---|
| A valid transition succeeds | `ServiceRequestLifecycleTest` › *a valid transition succeeds, assigns the agent and records history* |
| An invalid transition is rejected | `ServiceRequestLifecycleTest` › *an invalid transition is rejected and nothing is recorded* |
| A requester cannot view another requester's request | `ServiceRequestPolicyTest`, `ServiceRequestControllerTest` and `ServiceRequestApiTest` (policy, web and API) |

Other coverage includes every lifecycle rule (required notes, who may make each transition, Closed is final), stale-state protection, history immutability, server-side validation, API status codes (200, 201, 401, 403, 404, 422) and that emails are never exposed.

Run a single file with `php artisan test tests/Feature/ServiceRequestLifecycleTest.php`.

---

## Architecture overview

A single Laravel application (a modular monolith). The web interface and the REST API are two thin entry points over the same business logic, so the rules cannot drift apart.

```
Browser (React + Inertia)                      curl / Postman
        |                                            |
routes/web.php (session login)           routes/api.php (Sanctum token)
        |                                            |
ServiceRequestController                 Api\ServiceRequestController
        \____________________   ______________________/
                             \ /
   1. Form Request    - is the input well formed?                  -> 422
   2. Policy          - may this user see / create this request?   -> 403
   3. Lifecycle service - is this transition allowed, for this user, right now?
                          (one database transaction: update state + write history)
                             |
                     Eloquent models -> SQLite
                             |
   Web: Inertia page or redirect       API: JSON via ServiceRequestResource
```

| Component | Responsibility |
|---|---|
| `app/Enums` | `UserRole`, `RequestState`, `RequestCategory`, `RequestPriority`. Fixed values with display labels; no magic strings elsewhere. |
| `app/Models` | `User`, `ServiceRequest`, `ServiceRequestHistory`: relationships, enum casts, the `visibleTo()` query scope and the `REQ-000001` number. |
| `app/Policies/ServiceRequestPolicy` | Access: agents view all requests, requesters only their own; only requesters create. |
| `app/Http/Requests` | Server-side validation shared by web and API. |
| `app/Services/ServiceRequestLifecycle` | The single home of the workflow: the transition table, who may make each transition, required notes, auto-assignment, stale-state protection and history. |
| `app/Http/Resources` | The JSON shape shared by Inertia pages and the API. Exposes people by id and name only. |
| `app/Http/Controllers` | Thin web and API controllers with no business rules. |
| `resources/js/pages/service-requests` | The list, create and detail pages. |

The front end never decides what is allowed. The detail page shows only the actions the server reports through `availableTransitions()`, and the server checks every action again when it is submitted.

---

## Database

Three application tables (plus Laravel's own framework tables). Migrations are in `database/migrations`.

```
users                       service_requests                      service_request_histories
-----------------------     -----------------------------------   ----------------------------------------
id               PK         id                 PK                 id                  PK
name                        title              varchar(255)       service_request_id  FK -> service_requests (indexed)
email            unique     description        text               changed_by_id       FK -> users
role             'requester'category           varchar            previous_state      varchar, nullable
password                    priority           varchar            new_state           varchar
...                         state              default 'new' (indexed)    note        text, nullable
                            requester_id       FK -> users (indexed)      created_at  (no updated_at)
                            assigned_agent_id  FK -> users, nullable (indexed)
                            created_at, updated_at
```

- A user has many submitted requests. A request belongs to one requester and optionally one assigned agent, and has many history entries.
- Category, priority, state and role are stored as readable strings and validated against PHP backed enums.
- The request number (`REQ-000042`) is derived from the primary key rather than stored.
- Indexes support the real queries: a requester's own requests, the agent's state filter, assignment, and loading a request's history.
- Foreign keys are enforced, so a user who owns requests or history cannot be deleted.

---

## Lifecycle rules

Enforced in `app/Services/ServiceRequestLifecycle.php`, for both the web interface and the API.

| From | To | Who | Rule |
|---|---|---|---|
| New | In Progress | Agent | Assigned to that agent if unassigned |
| In Progress | On Hold | Agent | Hold reason required |
| On Hold | In Progress | Agent | — |
| In Progress | Resolved | Agent | Resolution notes required |
| Resolved | Closed | Owning requester or agent | Requester confirms the fix |
| Resolved | In Progress | Owning requester | Reopen; reason required |
| Closed | — | — | Final; no further changes |

Any other transition is rejected with a message such as *"A request cannot move from New to Resolved."*

Each transition:

1. Looks up the pair in the transition table (not found → 422).
2. Checks the user's role and, for requesters, ownership (not allowed → 403).
3. Checks the required note (missing → 422 on `note`).
4. Inside one database transaction, updates the request with `WHERE state = <state that was read>` and writes the history entry. If another user changed the request first, no row is updated and the change is rejected (422, "changed by someone else"), so concurrent changes are never silently overwritten.

Creating a request writes the first history entry (`previous_state` is empty, `new_state` is New), so the history starts at submission.

History entries are append-only: the model refuses updates and deletes, and the application has no route to change them.

---

## REST API

Base URL: `http://localhost:8000/api`. Send `Accept: application/json` on every request. All endpoints except `POST /tokens` require `Authorization: Bearer <token>`.

### Endpoints

| Method | Path | Description | Success |
|---|---|---|---|
| POST | `/tokens` | Exchange email and password for a token | 201 |
| DELETE | `/tokens/current` | Revoke the token used for this call | 204 |
| GET | `/requests` | List visible requests (15 per page). Optional `?state=new\|in_progress\|on_hold\|resolved\|closed` | 200 |
| POST | `/requests` | Create a request (requesters only) | 201 |
| GET | `/requests/{id}` | One request with its history | 200 |
| POST | `/requests/{id}/transition` | Change state. Body: `state`, optional `note` | 200 |
| POST | `/requests/{id}/assign` | Assign the request to the calling agent | 200 |

### Status codes

| Code | When |
|---|---|
| 200 | Successful read or change |
| 201 | Token issued or request created |
| 204 | Token revoked |
| 401 | Missing or invalid token, or wrong email/password at `/tokens` |
| 403 | Not allowed, e.g. a requester opening another requester's request, an agent creating a request, or the wrong role for a transition |
| 404 | Request does not exist |
| 422 | Validation failed, transition not allowed, required note missing, or the request was changed by someone else. Errors are returned per field under `errors` |
| 429 | Too many token attempts (limited to 6 per minute) |

### Examples

```bash
# 1. Get a token
curl -s -X POST http://localhost:8000/api/tokens \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"agent@example.com","password":"password"}'
# {"token":"1|abc...","token_type":"Bearer"}

TOKEN="paste-token-here"

# 2. List resolved requests
curl -s "http://localhost:8000/api/requests?state=resolved" \
  -H "Accept: application/json" -H "Authorization: Bearer $TOKEN"

# 3. Create a request (sign in as a requester, e.g. alex@example.com, for this one)
curl -s -X POST http://localhost:8000/api/requests \
  -H "Accept: application/json" -H "Content-Type: application/json" -H "Authorization: Bearer $TOKEN" \
  -d '{"title":"Cannot print","description":"Printer shows offline.","category":"hardware","priority":"medium"}'

# 4. Invalid transition: New -> Resolved is rejected
curl -s -X POST http://localhost:8000/api/requests/2/transition \
  -H "Accept: application/json" -H "Content-Type: application/json" -H "Authorization: Bearer $TOKEN" \
  -d '{"state":"resolved","note":"Fixed"}'
# 422 {"message":"A request cannot move from New to Resolved.","errors":{"state":["A request cannot move from New to Resolved."]}}

# 5. Valid transition
curl -s -X POST http://localhost:8000/api/requests/2/transition \
  -H "Accept: application/json" -H "Content-Type: application/json" -H "Authorization: Bearer $TOKEN" \
  -d '{"state":"in_progress"}'
```

Category values: `hardware`, `software`, `account_access`, `network`, `other`. Priority values: `low`, `medium`, `high`.

### Example response (`GET /requests/1`, shortened)

```json
{
  "data": {
    "id": 1,
    "number": "REQ-000001",
    "title": "Laptop will not connect to campus Wi-Fi",
    "category": { "value": "network", "label": "Network" },
    "priority": { "value": "high", "label": "High" },
    "state": { "value": "resolved", "label": "Resolved" },
    "requester": { "id": 1, "name": "Alex Rivera" },
    "assigned_agent": { "id": 3, "name": "Morgan Lee" },
    "history": [
      {
        "previous_state": null,
        "new_state": { "value": "new", "label": "New" },
        "note": null,
        "changed_by": { "id": 1, "name": "Alex Rivera" },
        "created_at": "2026-12-08T20:00:00+00:00"
      }
    ],
    "created_at": "2026-12-08T20:00:00+00:00",
    "updated_at": "2026-12-08T20:00:00+00:00"
  }
}
```

In local development (`APP_DEBUG=true`) error responses also include a stack trace; with `APP_DEBUG=false` they contain only the message.

---

## Security decisions

- **Authorization is enforced on the server.** Hiding buttons is only a convenience; the policy and lifecycle service check every request, for both web and API.
- **Protected fields are not mass assignable.** `role`, `state`, `requester_id` and `assigned_agent_id` cannot be set from request input. The requester always comes from the signed-in user.
- **Minimal data exposure.** API and page data expose people by id and name only, never email.
- **No public registration and no account deletion.** Account deletion was removed from the starter kit (route, controller and UI) so requests and their history always keep their users.
- **Append-only audit history**, written in the same transaction as the state change.
- **Optimistic concurrency** on state changes prevents lost updates.
- **Token endpoint is rate limited** (6 attempts per minute). Tokens are stored hashed by Sanctum and can be revoked.
- **CSRF protection** on all web forms (Laravel default). Passwords are hashed with bcrypt.

---

## Accessibility and responsive design

The interface was built to target **WCAG 2.2 Level AA**. It has not had a formal audit, so no compliance claim is made.

- Semantic structure: landmarks, one `h1` per page, a logical heading order, real tables with column headers on desktop.
- Forms: every field has a visible label; server errors are linked to their fields with `aria-invalid` and `aria-describedby`; an error summary is announced with `role="alert"`; focus moves to the first invalid field.
- State and priority are always shown as text; colour only supports the label.
- The state filter is a set of links with `aria-current`, and the result count is announced in a live region.
- Visible keyboard focus on all interactive elements; touch targets at least 44 px on small screens.
- Mobile first: the request table becomes a list of cards below 768 px, forms stack vertically, and the starter kit's sidebar collapses into a menu. No horizontal scrolling.

---

## Assumptions

- **Any agent may work any request**, not only the one assigned to it. The assignment only says "Agent".
- **Only requesters submit requests.** Agents work requests but do not create them.
- **"Assign to me" does not create a history entry**, because the history records state changes. The current assignee is always shown on the request.
- **Request creation is recorded as the first history entry** (from nothing to New), so the timeline starts at submission.
- **A requester opening another requester's request receives 403 Forbidden.** Returning 404 instead would hide whether the request exists; see future improvements.
- **Rule violations return 422** (Unprocessable Content), Laravel's standard for a well-formed request that breaks a rule, with a per-field error message. Permission problems return 403.
- **Requests cannot be edited or deleted** once submitted; changes happen only through the lifecycle.
- **Sign-in uses seeded demo accounts** instead of university single sign-on, as the assignment allows.

---

## Known limitations and future improvements

- **Single sign-on:** replace the demo login with the university's SAML/Shibboleth identity provider, and map roles from directory groups.
- **Return 404 instead of 403** for other users' requests, so their existence is not revealed.
- **Comments and attachments** on requests, and email notifications on state changes.
- **Assignment history:** record assignment changes alongside state changes.
- **Database-level audit protection:** history is append-only in the application, but direct SQL could still change it. Production would use restricted database permissions or triggers.
- **Production database:** move from SQLite to MySQL or PostgreSQL. The code is database-agnostic, including the concurrency check.
- **Search and sorting** on the request list, and dashboards for agents.
- **OpenAPI specification** generated from the routes, for API consumers.
- **Formal accessibility audit** with assistive-technology users.

---

## AI usage

AI coding assistants were used during development, as the assignment permits.

**Tools**

- **ChatGPT** for early planning: breaking down the assignment, the initial database and architecture plan, and the project roadmap.
- **Claude Code** (Anthropic) inside the GitHub Codespace for implementation: generating migrations, models, the lifecycle service, controllers, React pages, tests and a first draft of this README.

**How the output was checked and changed**

- **Step by step, with my approval.** Work was done in small steps (database, enums, models, policy, service, web, UI, API). I reviewed each step, asked for explanations of decisions, and committed it before the next began. An early version that generated several layers at once was discarded and rebuilt step by step so I could review and understand every part.
- **I made the design decisions.** For example: separate migrations instead of editing the starter-kit users table; enums instead of lookup tables; Sanctum tokens for the API; any agent may work any request; 403 for other users' requests; and removing account deletion to protect the audit trail.
- **Automated verification on every step:** the Pest test suite, PHPStan (level 7), Pint and TypeScript checks. The tests caught a real defect in generated code: required-note messages read "Resolution notes **is** required", which was fixed by storing complete messages.
- **Manual verification:** running migrations forward, back and from scratch, and calling the API with curl against a running server to confirm each status code.
- **Static analysis findings were fixed at the cause** rather than suppressed.

I can explain and modify any part of this code.
