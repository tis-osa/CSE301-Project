# Our Coding Standard

0. Standards we follow
0.1. PHP follows PSR-12 (the PHP-FIG Extended Coding Style), with one deliberate difference: opening braces stay on the same line, as set by braceStyle "1tbs" in .prettierrc.json.
0.2. JavaScript and JSX follow Prettier's defaults with oxlint's recommended rules.
0.3. Prettier, with its PHP plugin, formats both languages: 4 spaces and at most 100 characters per line. Every pull request runs npm run format:check and npm run lint.

1. Naming (matches your diagrams)

1.1. PHP classes use PascalCase, and each file is named after its class: EventService in EventService.php. The name ends with its layer: AuthController, EventService, EventRepository.
1.2. React components and pages use PascalCase, one per file: EventDialog.jsx
1.3. Functions and variables use camelCase: checkClash, venueId, startTime.
1.4. Functions that answer yes or no start with is or has: isFull(), isNow()
1.5. Constants use UPPER_SNAKE_CASE: REMINDER_WINDOW, SUGGESTION_COUNT. Event statuses do too: DRAFT, PENDING_APPROVAL, OPEN
1.6. Database tables are plural and use snake_case, and so do columns: saved_events, start_time. The API turns columns into camelCase for the front end, start_time becomes startTime
1.7. API paths and CSS classes are lowercase, with dashes between: /my-events, /events/{id}/save, .list-row
1.8. Integration test files end in _test.php: search_test.php Unit test classes end in Test: RouterTest.php. Test functions say what they check: testWrongRoleGets403.
1.9. Use the same names as our class and sequence diagrams, so the code and the report agree.

2. Formatting

2.1. Use one auto-formatter and one linter, with the config files committed to the repo. Nobody formats by hand or argues about style.
2.2. Line length is 100 characters at most.
2.3. Use consistent indentation (4 spaces, as the formatter sets it) and never mix tabs and spaces.

3. Structure

3.1. Follow your layers: view, then controller, then model. Views never touch the database, and business rules like clash checking live in the model.
3.2. One class or function does one job. Keep functions under about 30 lines and split anything longer.
3.3. No copy-pasted code. If you paste something twice, make it a function.

4. Comments

4.1. Explain why something is done, not what the code does.
4.2. Every public function gets a one-line description of its inputs and what it returns.
4.3. No commented-out code, and write TODOs as TODO(Ahmed): ... with a name.

5. Errors and security

5.1. Validate all input on the server, not only in the form.
5.2. Never put passwords or keys in the code. Use a .env file and add it to .gitignore.
5.3. Hash passwords, and check the user’s role before any organizer or admin action (US-01 AC2).
5.4. Show clear error messages that match your acceptance criteria, like “Venue already booked”.

6. Git workflow (this supports risks R5 and R9)

6.1. Nobody pushes straight to main, Branches are named by type: tasks/t3 for a task, tests/t2 for tests, fix/... for bug fixes, ui/... for design work, and docs/... for documents
6.2. Make small, frequent commits. The message is a short sentence saying what changed, with the user story in brackets when there is one: "Deny events that clash with another event in the same venue (US-07)"
6.3. Every pull request needs a review from one other member before it is merged. Osamah, as repository keeper, does the merge.
6.4. Pull from main every day to avoid big merge conflicts.

7. Testing and “done”

7.1. A task is done when it runs, the linter is clean, there’s at least one test per acceptance criterion, and the pull request is reviewed.
7.2. Alan, as quality lead, checks the list before a sprint review.