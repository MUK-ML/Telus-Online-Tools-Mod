# Spec-Driven Development (SDD) — TRP Online Tool (Execution)

## Document control

| Field | Value |
|-------|-------|
| **Title** | TRP Online Tool — Spec-Driven Development Document |
| **Version** | 1.0 |
| **Date** | 2026-11-03 |
| **Source codebase** | `D:\share-online\online-tools-trp\online-tools-trp\` |
| **Stack stance** | Language/stack agnostic |

---

## 1. Purpose & business context

**TRP Online Tool** is the **execution and results** system for TELUS device validation. It:

- Creates and manages **validation projects** (vendor, model, brands, tier, category, phase, device lead, scope)
- **Imports** test package versions authored in **TRPMS** (linked to **RMS** requirements)
- Assigns labs to test areas / scope bundles
- Materializes and captures **test results** (pass/fail/etc., SW/HW, MIN, IMEI, comments)
- Captures **SCORE** metrics and shows **rankings**
- Provides past results, summaries, requirement popups, and project change logs

### Authoring vs execution

| System | Role |
|--------|------|
| **RMS** | Requirement authoring |
| **TRPMS** | Test package authoring (cases, bundles, RMS mappings) |
| **TRP (this app)** | Import packages → project execution → results / SCORE |

TRP is **not** the primary authoring surface for test case procedures (aside from limited metadata updates where permitted).

---

## 2. Scope

### In scope

- SL authentication
- Project list/create/edit/view with visibility rules (OEM, external lab, device lead)
- Lab assignment and scope override
- Validation Tool execution UI (phases, test areas, scope bundles)
- Result entry with concurrency check
- SCORE capture, history, rankings
- Admin: users, import TRPMS version, app version
- Cross-tool scoped JSON API for TRP arrays (keyed)
- Requirement display from RMS data

### Out of scope

- Authoring TRPMS catalog or RMS specs (except import/sync)
- Project Charter workflow
- Full lab instrument automation

---

## 3. Actors & personas

| Actor | user_type | Typical capabilities |
|-------|-----------|----------------------|
| Admin | 1 | Import, users, force visibility, SCORE, all projects |
| Device Lead | 2 | Create/edit projects; prime assignment |
| TELUS Lab | 3 | Execute assigned areas |
| mobileLive | 4 | External-lab style execution |
| Device Evolution | 5 | Broad access |
| Tech Mahindra | 6 | Lab execution |
| OEM | 7 | View projects for their vendor mapping only |

`tester_type` on user type further restricts external testers to assigned labs/areas.

---

## 4. Glossary

| Term | Definition |
|------|------------|
| **Validation project** | Device under test record with scope and phase |
| **Phase** | Lifecycle stage (e.g. VR, OEM, TELUS) with order |
| **Test area (TCG subject)** | Group of test cases in execution UI |
| **Scope bundle** | Cross-area selection authored in TRPMS; token `sb.{id}` |
| **version_control (project)** | Maps project+phase → imported TRP version |
| **test_results** | Per project/case/phase execution row |
| **Carry-forward** | Re-creating results in later phases for unresolved fails/undetermined |
| **SCORE** | Numeric RF/performance metrics and rankings |
| **Project prime** | Device lead owner (`project_prime_id`) |

---

## 5. Functional requirements

| ID | Priority | Requirement |
|----|----------|-------------|
| FR-001 | Must | Authenticate via Single Login access_token handoff |
| FR-002 | Must | List/filter projects (status, inactive, vendor, device lead, brand, years) |
| FR-003 | Must | Create project with vendor, models, brands, tier, category, phase, prime, folder, details, in-scope subjects/bundles |
| FR-004 | Must | On create/update: maintain version_control, lab_assignment, optional multibrand relation, change log |
| FR-005 | Must | Edit project details, lab assignments, scope |
| FR-006 | Must | Enforce project visibility rules for OEM and external testers |
| FR-007 | Must | Validation Tool dashboard: progress by phase for areas/bundles |
| FR-008 | Must | Opening area/bundle materializes missing `test_results` for in-scope cases (+ carry-forward rules) |
| FR-009 | Must | Capture result: result type, SW/HW, MIN (10 digits), IMEI (14–15), comment; optimistic concurrency on modified timestamp |
| FR-010 | Must | Gate execute/update if user is project prime or lab-assigned for area/bundle |
| FR-011 | Must | Per–test-area comments |
| FR-012 | Must | Past results and result summary views |
| FR-013 | Must | Show RMS requirement details for linked req ids |
| FR-014 | Must | SCORE capture for numeric items; history on change |
| FR-015 | Must | SCORE rankings display for configured ranking types (Antenna, Audio, Registration/ROAM, Wi‑Fi, etc.) |
| FR-016 | Must | Admin import new TRPMS version into execution catalog |
| FR-017 | Must | Admin manage users + SL link; set app version |
| FR-018 | Must | Project change log viewer |
| FR-019 | Should | Persist project list UI preferences |
| FR-020 | Should | Provide keyed scope/count JSON API for sibling tools |
| FR-021 | Must | Session keepalive / logout to SL |

---

## 6. Non-functional requirements

| ID | Category | Requirement |
|----|----------|-------------|
| NFR-001 | Security | SL token consume rules; CSRF; fingerprint; admin server-side checks |
| NFR-002 | Integrity | Optimistic concurrency on result updates |
| NFR-003 | Audit | db change log for project mutations; SCORE history |
| NFR-004 | Performance | Efficient progress counts on large projects |
| NFR-005 | Availability | Shared session store; health probe |
| NFR-006 | Traceability | Retain linkage from results → test cases → RMS requirements |

---

## 7. User journeys / use cases

### UC-001 — Device Lead creates project

- **Preconditions:** User type allowed; vendors/brands configured.
- **Steps:** Add Project → enter attributes & scope → save → version_control & lab_assignment created.
- **Postconditions:** Project visible per rules; ready for Validation Tool after import/version selection.

### UC-002 — Admin imports TRPMS package

- **Steps:** Admin → Import new TRP version → select TRPMS version not yet imported → sync subjects, requirements mirror, upsert test cases, insert local versions row.
- **Postconditions:** Execution catalog contains package; projects can bind via version_control.

### UC-003 — Lab executes a test area

- **Preconditions:** User assigned or is prime; project has version for phase.
- **Steps:** Open Validation Tool → open area → system creates results → open case → enter measurements/result → save.
- **Postconditions:** Result stored; progress counts update; optional SCORE prompt.

### UC-004 — SCORE ranking review

- **Steps:** SCORE Project → select project & ranking → display values/ranking → drill into details.
- **Postconditions:** Read-only analytics view (plus prior capture flow).

### UC-005 — OEM views vendor projects

- **Preconditions:** OEM user listed on vendor.
- **Steps:** Project list shows only mapped vendors’ projects.
- **Postconditions:** No access to unrelated vendors.

---

## 8. Business rules

| ID | Rule |
|----|------|
| BR-001 | In-scope case if version membership matches project’s TRP version AND phase in inscope_phases (or scope_override) AND brand/category/tier/multibrand filters pass |
| BR-002 | Tier filter: `case.tier >= project.tier` |
| BR-003 | Result types 1..5; form requires type ≤5 |
| BR-004 | Pass/N/A class (1,3, and 5 in some checks) stops carry-forward; Fail/undetermined/empty (2,4,null) re-test on later phases when applicable |
| BR-005 | VR phase (`phase_id==1`) failures are not carried into future phases |
| BR-006 | Max phase columns in UI (e.g. 5) |
| BR-007 | Lab assignment encoding: `, {subjectId}-{userTypeId},` or `,sb.{bundleId}-{userTypeId},` |
| BR-008 | Execute if prime OR assignment matches |
| BR-009 | OEM visibility via vendor_user_id CSV membership |
| BR-010 | External tester types filtered by lab_assignment |
| BR-011 | Multibrand secondary projects use mb_relation + multibrand_option filters |
| BR-012 | SCORE values DECIMAL-like (≤10 digits + 2 decimals); rankings average configured items |
| BR-013 | Import preserves test_case_id from TRPMS where applicable |
| BR-014 | OEM user_type cannot be changed away from OEM in admin |
| BR-015 | Result update fails if `date_modified` changed since form load |

---

## 9. Data requirements (logical)

### Project
- id, name, vendorId, brandIds, phaseId, primeUserId, tierId, deviceCategoryId  
- inScopeSubjectTokens[] (includes `sb.{id}`), model fields, status, enabled, folder, details, audit

### VersionBinding (version_control)
- projectId, phaseId, trpVersionId, …

### LabAssignment
- projectId, assignmentTokenString, scopeOverride

### TestCase (execution copy)
- id, subjectId, subjectRefId, versionMembership[], phaseIds[], brandIds[], categoryIds[], tier, rmsRequirementIds[], multibrandOption, procedure fields, …

### TestResult
- id, projectId, testCaseId, subjectId, phaseId, resultTypeId, swVer, hwVer, min, imei, testerId, comment, dateCreated, dateModified, modifiedBy

### TestAreaComment
- project/subject/phase scoped comment entity

### SCORE entities
- ScoreItemDefinition, ScoreProjectValue, ScoreHistory, ScoreRanking, ScoreSubCategory

### Supporting
- Vendor, Brand, Phase, Tier, DeviceCategory, User, UserType, MultibrandRelation, ChangeLogEntry, ProjectListPreference  
- TrpmsVersion/Subject/TestCase/Header/ScopeBundle (read/import models)  
- RmsRequirement (read)

---

## 10. External integrations

| ID | Integration | Notes |
|----|-------------|-------|
| INT-001 | Single Login | Handoff, activity, user link |
| INT-002 | TRPMS catalog | Import + live scope-bundle reads |
| INT-003 | RMS | Requirement display + import sync of requirement mirror |
| INT-004 | Sibling tools API | Keyed TRP scope/count JSON |

---

## 11. Permissions / authorization matrix

| Capability | Admin | Device Lead | Lab types 3–6 | OEM |
|------------|-------|-------------|---------------|-----|
| List projects | All | Rules | Assigned/filtered | Vendor-mapped |
| Create/edit project | ✓ | ✓ (constrained) | — | — |
| Execute results | ✓ | If prime/assigned | If assigned | — |
| SCORE nav | ✓ | ✓ | ✓ | — |
| Admin import/users | ✓ | — | — | — |

---

## 12. Acceptance criteria mapping to FRs

| FR | Acceptance criteria |
|----|---------------------|
| FR-008–009 | Opening area creates only in-scope rows; invalid MIN/IMEI rejected; stale timestamp rejected |
| FR-010 | Unassigned non-prime cannot save results |
| FR-016 | Importing same TRPMS version twice blocked; cases appear in Validation Tool filters |
| FR-006 | OEM cannot see other vendors’ projects |
| FR-014–015 | SCORE values persist; ranking averages match configured items |

---

## 13. Assumptions & open questions

### Assumptions

- TRPMS/RMS data readable from TRP runtime store or Package API.
- Phase and result type catalogs remain stable enums/ids.
- Shared SL site registration identifies TRP.

### Open questions

1. Formalize Package API vs shared tables for import.
2. Which SCORE ranking ids (4,5,7,8) need full implementation parity?
3. Should result entry support offline/mobile lab workflows?
4. Replace shared API key query (`get_trp_array`) with authenticated service auth?
