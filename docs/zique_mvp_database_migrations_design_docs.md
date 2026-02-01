# ZIQUE – MVP Database Design & Migration Docs

> Zique is a SaaS quiz platform for creators, educators, coaches, and businesses.
> This document defines the **initial MVP database schema**, **user roles**, and **design tokens (colors)** to keep product and engineering aligned.

---

## 1. MVP Scope (Architecture & Database)

For the **first MVP**, Zique will use a **server-rendered approach**.

### Architecture Decision (MVP)

- **Rendering**: Laravel Blade (SSR)
- **UI Components**: Flowbite (Tailwind-based)
- **No public API** (no REST / tRPC / GraphQL)
- Business logic handled via **Controllers + Services**
- Data access via **Eloquent ORM**

This approach prioritizes:
- Faster development
- Simpler debugging
- Lower infrastructure complexity

### MVP Functional Scope

Zique focuses on:
- Authentication & roles
- Quiz creation (Blade forms)
- Questions & answers
- Quiz submissions
- Basic result calculation

Out of scope (future):
- Public API
- SPA frontend
- Payments & subscriptions
- Team collaboration

---

## 2. User Roles

Zique uses **role-based access control (RBAC)**.

### Roles
| Role | Description |
|----|----|
| admin | Platform owner, full access |
| creator | Can create and manage quizzes |
| member | Can take quizzes |

Roles are stored in a dedicated table for scalability.

---

## 3. Database Tables (MVP)

### 3.1 users
Stores all authenticated users.

| Field | Type | Notes |
|----|----|----|
| id | uuid | primary key |
| name | string | display name |
| email | string | unique |
| password | string | hashed |
| avatar_url | string | nullable |
| created_at | timestamp | |
| updated_at | timestamp | |

---

### 3.2 roles

| Field | Type | Notes |
|----|----|----|
| id | smallint | primary key |
| name | string | admin, creator, member |

---

### 3.3 user_roles
Pivot table (many-to-many ready).

| Field | Type | Notes |
|----|----|----|
| user_id | uuid | FK → users.id |
| role_id | smallint | FK → roles.id |

---

### 3.4 quizzes

| Field | Type | Notes |
|----|----|----|
| id | uuid | primary key |
| user_id | uuid | quiz owner |
| title | string | quiz title |
| description | text | nullable |
| slug | string | unique, shareable URL |
| is_published | boolean | default false |
| created_at | timestamp | |
| updated_at | timestamp | |

---

### 3.5 questions

| Field | Type | Notes |
|----|----|----|
| id | uuid | primary key |
| quiz_id | uuid | FK → quizzes.id |
| type | enum | multiple_choice, true_false, short_answer |
| question | text | |
| order | integer | question order |
| created_at | timestamp | |

---

### 3.6 options
For multiple choice questions.

| Field | Type | Notes |
|----|----|----|
| id | uuid | primary key |
| question_id | uuid | FK → questions.id |
| label | string | option text |
| is_correct | boolean | |

---

### 3.7 quiz_attempts
Tracks user attempts.

| Field | Type | Notes |
|----|----|----|
| id | uuid | primary key |
| quiz_id | uuid | FK → quizzes.id |
| user_id | uuid | nullable (guest-ready) |
| score | integer | nullable |
| completed_at | timestamp | nullable |

---

### 3.8 answers
Stores submitted answers.

| Field | Type | Notes |
|----|----|----|
| id | uuid | primary key |
| attempt_id | uuid | FK → quiz_attempts.id |
| question_id | uuid | FK → questions.id |
| option_id | uuid | nullable |
| value | text | for short answers |

---

## 4. Relationship Diagram (Textual)

- User → has many Quizzes
- Quiz → has many Questions
- Question → has many Options
- User → has many QuizAttempts
- QuizAttempt → has many Answers
- User → has many Roles (via user_roles)

---

## 5. Migration Order (Recommended)

1. users
2. roles
3. user_roles
4. quizzes
5. questions
6. options
7. quiz_attempts
8. answers

---

## 6. Design Tokens – Zique Colors (MVP)

### Brand Palette
```txt
Primary      : #6D5DF6  (Soft Indigo)
Secondary    : #2ED3B7  (Mint / Teal)
Accent       : #FFB703  (Soft Yellow)
Coral Accent : #FF7A7A  (Optional highlight)
```

### Neutral Colors
```txt
Background   : #FFFFFF
Surface      : #F8FAFC
Border       : #E5E7EB
Text Primary : #0F172A
Text Muted   : #64748B
```

### Tailwind Mapping (Suggested)
```js
zique-primary   → indigo-500
zique-secondary → teal-400
zique-accent    → yellow-400
```

---

## 7. MVP Principles

- Keep schema **flat & extendable**
- Avoid premature optimization
- Guest-ready quiz attempts
- RBAC-ready for future teams & billing

---

## 8. Future Extensions

- subscriptions
- teams & workspaces
- quiz templates
- analytics_events
- certificates

---

## 9. Unit Testing Strategy (MVP – Blade + Flowbite)

Unit testing is required to ensure **safe deployment**, even without APIs.

### 9.1 Testing Scope (Blade-Based MVP)

Focus on **controller logic, services, and database rules** — not JavaScript behavior.

**High Priority:**
- Auth & session flow
- Role middleware
- Blade form submission (POST routes)
- Quiz creation & ownership
- Question & option validation
- Quiz submission & scoring

**Low Priority (later):**
- Visual UI consistency
- Flowbite JS interactions

---

### 9.2 Recommended Test Types (Laravel)

| Test Type | Purpose |
|---|---|
| Unit Test | Services, helpers, scoring logic |
| Feature Test | HTTP routes + Blade forms |
| DB Test | Migrations & constraints |

---

### 9.3 Unit Test Coverage by Domain

#### Auth & Roles
- User can login
- Default role = member
- Admin can access admin routes
- Creator can access quiz builder

#### Quizzes
- Creator can create quiz via Blade form
- Validation errors shown in Blade
- Non-owner cannot edit quiz

#### Questions & Options
- Question must belong to quiz
- Multiple choice requires ≥2 options
- Only one correct option allowed

#### Quiz Attempts
- User can submit quiz
- Score is calculated correctly
- completed_at is set after submit

---

### 9.4 Feature Test Structure (Laravel)

```txt
tests/
 ├─ Unit/
 │   └─ ScoringServiceTest.php
 ├─ Feature/
 │   ├─ AuthTest.php
 │   ├─ QuizCrudTest.php
 │   └─ QuizSubmissionTest.php
```

---

### 9.5 Example Feature Test Cases

```txt
✓ creator can submit quiz create form
✓ validation error shows in Blade
✓ member cannot access creator routes
✓ quiz submission saves answers
✓ quiz score is displayed correctly
```

---

### 9.6 UI Component Notes (Flowbite)

- Flowbite is used **only as UI layer**
- No business logic in Blade
- Blade components wrap Flowbite components
- JS from Flowbite is treated as trusted vendor code

---

### 9.7 Pre-Deploy Checklist (Blade MVP)

- All Feature tests pass
- Migrations tested on fresh database
- Auth middleware verified
- Role access verified
- Quiz submit flow tested manually
- No N+1 query detected on core pages

---

## 10. Query Optimization Strategy (MVP)

Because Zique uses **Blade + SSR**, query optimization is critical to keep pages fast.

### 10.1 Core Principles

- Avoid N+1 queries
- Load only required columns
- Prefer eager loading
- Paginate lists
- Cache read-heavy queries

---

### 10.2 Eloquent Best Practices

**Use eager loading**

```php
Quiz::with(['questions.options'])->where('user_id', $userId)->get();
```

**Select only required fields**

```php
Quiz::select('id', 'title', 'slug')->get();
```

**Paginate dashboards**

```php
Quiz::where('user_id', $userId)->paginate(10);
```

---

### 10.3 Indexing Recommendations

| Table | Index |
|---|---|
| users | email |
| quizzes | user_id, slug |
| questions | quiz_id |
| quiz_attempts | quiz_id, user_id |

---

### 10.4 Query Safety Checklist

- Use `with()` for relationships
- Avoid loops calling relations
- Use Laravel Debugbar locally
- Test with realistic seed data

---

## 11. Frontend Interactivity Strategy (jQuery + Flowbite)

For MVP, **jQuery is the core JavaScript layer** to keep interactivity simple.

### 11.1 Why jQuery for MVP

- Fast to implement
- Perfect for Blade + SSR
- Works well with Flowbite
- Easy to refactor later

---

### 11.2 Allowed jQuery Responsibilities

- Toggle UI states (show/hide)
- Dynamic form fields (add/remove options)
- Client-side validation hints
- Confirmation modals
- Minor UX enhancements

---

### 11.3 Disallowed Responsibilities

- Business logic
- Scoring logic
- Auth decisions
- Data integrity rules

(All critical logic remains server-side)

---

### 11.4 Example jQuery Use Cases

```js
// Add option field dynamically
$('.add-option').on('click', function () {
  $('#options').append('<input type="text" name="options[]" class="input" />');
});
```

---

### 11.5 Script Loading Strategy

- jQuery loaded globally
- Flowbite JS after jQuery
- Custom scripts per page (Blade sections)
- Defer scripts where possible

---

### 11.6 MVP Frontend Rules

- Blade handles rendering
- jQuery handles interaction
- PHP handles logic
- Database enforces rules

---

**Zique MVP Goal:**
> Keep pages fast, queries efficient, interactions simple, and logic safely on the server.



---

## 13. Code Style Guidelines (Simple & Clean)

### 13.1 Principles

- Keep logic **simple, readable, and predictable**
- Prefer **clarity over cleverness**
- One function = one responsibility
- Avoid deep nesting

---

### 13.2 Clean Code Rules

- Controller only handles request & response
- Business logic lives in Service layer
- Query logic isolated in Model or Repository
- No duplicated logic

---

### 13.3 Example: Controller (Clean & Simple)

```php
public function show($id)
{
    // Get quiz detail (cached)
    $quiz = $this->quizService->getQuizDetail($id);

    // Render Blade view
    return view('quiz.show', compact('quiz'));
}
```

---

### 13.4 Example: Service Layer

```php
class QuizService
{
    public function getQuizDetail(int $quizId)
    {
        // Cache quiz detail to reduce DB load
        return Cache::remember(
            "quiz:detail:{$quizId}",
            now()->addMinutes(10),
            fn () => Quiz::with('questions.options')->findOrFail($quizId)
        );
    }
}
```

---

### 13.5 Example: Model Query Optimization

```php
class Quiz extends Model
{
    // Always eager load relations when needed
    protected $with = ['questions'];
}
```

---

### 13.6 jQuery Interaction (Minimal & Clear)

```js
$(function () {
  // Toggle modal visibility
  $('[data-modal-toggle]').on('click', function () {
    const target = $(this).data('modal-toggle');
    $('#' + target).toggleClass('hidden');
  });
});
```

---

### 13.7 Commenting Rules (Mini Comments)

- Comment **why**, not **what**
- Max 1 line per logic block
- No obvious comments

✅ Good:
```php
// Cache result to avoid repeated queries
```

❌ Bad:
```php
// This is a variable
```

---

### 13.8 Code Review Checklist (MVP)

- [ ] Code readable without explanation
- [ ] No unused variables
- [ ] No commented-out code
- [ ] All queries optimized
- [ ] Cache used only where needed
- [ ] Mini comments added

---

### Final MVP Philosophy ✨

> **"Simple code scales better than smart code."**

This MVP prioritizes:
- Stability
- Maintainability
- Easy onboarding for future devs
