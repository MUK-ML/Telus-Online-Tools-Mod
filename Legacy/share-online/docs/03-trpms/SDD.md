# Spec-Driven Development (SDD) — TRPMS (TRP Management System)

## Document control

| Field | Value |
|-------|-------|
| **Title** | TRPMS — Spec-Driven Development Document |
| **Version** | 1.0 |
| **Date** | 2026-11-03 |
| **Source codebase** | `D:\share-online\online-tools-trpms\online-tools-trpms\` |
| **Stack stance** | Language/stack agnostic |

---

## 1. Purpose & business context

**TRPMS** (TRP Management System) is the **authoring** system for TELUS **Test Realization Packages**. It manages:

- TRP **versions** (optionally named after / linked to an RMS **spec version**)
- **Test Areas** (TCG subjects)
- Nested **section headers** and **test cases** (procedures, scoping, environments)
- **Links from test cases → RMS requirement ids**
- **Scope bundles** (named cross-area selections of test cases per version)
- Quality tools: **Requirement Mapping Checker**, **Delta Generator**, Excel exports

### Authoring vs execution (critical)

| System | Responsibility |
|--------|----------------|
| **RMS** | Authors requirements / specifications |
| **TRPMS (this app)** | Authors versioned test packages **mapped to** RMS requirements; does **not** run lab validation or store project pass/fail results |
| **TRP** | **Executes** imported packages: validation projects, result entry, SCORE |

Conceptual pipeline:

```text
RMS requirements  →  TRPMS test cases + scope bundles  →  TRP import → projects → lab results
```

---

## 2. Scope

### In scope

- SL authentication handoff
- TRP version lifecycle (Open/Closed), clone, RMS spec linkage
- Test area / header / test case authoring with revision rules
- Scope bundle definition per version
- RMS requirement picker and mapping checker
- Delta + Excel export (TRP / scope bundle)
- Admin local users linked to SL

### Out of scope

- Creating validation projects or recording test results (TRP)
- Authoring RMS requirement text (RMS)
- SCORE ranking capture (TRP)

---

## 3. Actors & personas

| Actor | user_type (current) | Notes |
|-------|---------------------|-------|
| Administrator | 1 | Admin tool; full edit |
| Device Evolution | 5 | Version add/edit; editor |
| TELUS Lab | 3 | TRP Editor |
| Device Lead / mobileLive / Tech Mahindra / OEM / WTDC | 2,4,6,7,8 | Limited; primarily non-editor unless gated |

---

## 4. Glossary

| Term | Definition |
|------|------------|
| **TRP version** | Versioned package of test content; Open (draft) or Closed |
| **Test Area / TCG subject** | Domain area grouping test cases |
| **Test case** | Executable procedure authored here; imported later by TRP |
| **version_control** | Membership list of TRP version ids on a test case row |
| **Version (revision)** | Integer revision of a test case row when closed history forces fork |
| **tdg_requirement mapping** | Comma-wrapped RMS requirement ids on a test case |
| **Scope bundle** | Named selection of test cases across subjects for a version (JSON map) |
| **Import (TRP)** | TRP admin action copying TRPMS catalog into execution tables |

---

## 5. Functional requirements

| ID | Priority | Requirement |
|----|----------|-------------|
| FR-001 | Must | Authenticate via Single Login access_token handoff |
| FR-002 | Must | List TRP versions Open/Closed; open details and subject summary |
| FR-003 | Must | Create TRP version linked to RMS spec version; name; in-scope subjects; clone-from prior version |
| FR-004 | Must | On create/clone: copy test case version membership and scope-bundle version rows as applicable |
| FR-005 | Must | Edit version details, RMS link, subjects, status Open↔Closed |
| FR-006 | Must | Manage Test Areas (create/edit acronym + description) |
| FR-007 | Must | Manage nested section headers under a test area |
| FR-008 | Must | CRUD test cases: identity, name, description, preconditions, procedure, expected results, time, comments |
| FR-009 | Must | Scope test cases by phases, tier, brands, device categories, multibrand option, UE/SIM program flags, environment, logging |
| FR-010 | Must | Include/exclude test case in Open versions; prevent unchecking Closed memberships |
| FR-011 | Must | Link related test cases; map RMS requirements via picker |
| FR-012 | Must | Enforce closed-version immutability via new test case revision rows when content changes |
| FR-013 | Must | Manage scope bundles and per-version TC membership JSON |
| FR-014 | Must | Requirement Mapping Checker vs RMS for a version |
| FR-015 | Must | Delta Generator between TRP versions / test area |
| FR-016 | Must | Export TRP or scope bundle to Excel via object storage download |
| FR-017 | Must | Admin users linked to SL by email; app version config |
| FR-018 | Must | Session keepalive / logout to SL |
| FR-019 | Should | Help/documentation for tier and multibrand scope semantics |

---

## 6. Non-functional requirements

| ID | Category | Requirement |
|----|----------|-------------|
| NFR-001 | Security | SL token single-use + 60s; CSRF; secure headers; fingerprint |
| NFR-002 | Integrity | Server-side enforcement of Closed membership immutability |
| NFR-003 | Audit | created/modified metadata on catalog entities |
| NFR-004 | Performance | Editor usable for large subjects; exports reliable |
| NFR-005 | Availability | Shared session store; health probe |
| NFR-006 | Traceability | Stable test case ids / subject_ref_id across revisions for TRP import |

---

## 7. User journeys / use cases

### UC-001 — Author a new TRP version from RMS spec

- **Preconditions:** Editor role; RMS spec version exists.
- **Steps:** Add Version → select RMS spec → choose clone source → select in-scope test areas → save.
- **Postconditions:** New Open TRP version; TC memberships and scope-bundle rows prepared.

### UC-002 — Author test cases and map requirements

- **Steps:** TRP Editor → Test Area → headers/TCs → set scope + RMS req picker → save.
- **Postconditions:** Mappings stored; revision policy applied if closed versions touched.

### UC-003 — Define a scope bundle

- **Steps:** Create bundle → for draft version select TCs per subject → save JSON membership.
- **Postconditions:** Bundle usable later in TRP projects as `sb.{id}` scope token.

### UC-004 — Close version and export

- **Steps:** Set status Closed → export Excel / run mapping checker / delta as needed.
- **Postconditions:** Membership frozen; TRP can import this version.

### UC-005 — TRP consumption (downstream, not in-app)

- **Steps:** TRP Admin imports TRPMS version into execution tables; projects reference version + bundles.
- **Postconditions:** Execution uses runtime copies; TRPMS remains catalog source.

---

## 8. Business rules

| ID | Rule |
|----|------|
| BR-001 | Version status Open=0, Closed=1 |
| BR-002 | New scope-bundle version rows target latest draft (Open) version |
| BR-003 | Content edit when TC still in a Closed version → new row with revision+1; preserve closed memberships on old row; Open memberships move to new row |
| BR-004 | Open-only membership edits may update `version_control` in place |
| BR-005 | Closed versions cannot be unchecked from Include-in-Version |
| BR-006 | Identity across revisions: test area + `subject_ref_id` (and preserved `test_case_id` on import) |
| BR-007 | RMS links stored as comma-wrapped requirement id lists |
| BR-008 | Scope fields (phases, brands, categories, etc.) use comma-wrapped id lists |
| BR-009 | Multibrand options: All-Brand / Multi-Brand / Brand-Unique (catalog-driven) |
| BR-010 | Tier semantics for execution: Full / PT / SFN filter as `tier >= project_tier` in TRP |
| BR-011 | Scope bundle “in scope” for a version iff JSON contains ≥1 real TC ref |
| BR-012 | UI gates: Editor 1/3/5; Admin 1; Version edit 1/5 |
| BR-013 | Optional version name = RMS spec display name |

---

## 9. Data requirements (logical)

### TrpVersion
- id, rmsSpecVersionId, displayName, inScopeSubjectIds[], details, status, audit

### TestArea (Subject)
- id, displayName, description, audit

### TestCaseHeader
- id, parentId, subjectId, name, index, audit

### TestCase
- id, subjectRefId, headerId, orderIndex, tcgId, name  
- description, preconditions, procedure, expectedResults, timeRequired  
- subjectId, comment, revisionNumber, versionMembershipIds[]  
- ueProgram, simProgram, phaseIds[], core, v1, tier  
- brandIds[], multibrandOption, deviceCategoryIds[]  
- rmsRequirementIds[], testEnvironmentId, requiresLogging  
- relatedTcTrpId, relatedTcRefId, audit

### ScopeBundle
- id, displayName, description, audit

### ScopeBundleVersion
- scopeBundleId, versionId, testCasesBySubject (map subjectId → subjectRefIds[]), audit

### Lookups
- MultibrandOption, TestEnvironment, Brand, DeviceCategory, Phase, RealizationTier, RmsRequirement (read model)

### User / Session / Configuration
- As other Online Tools

---

## 10. External integrations

| ID | Integration | Notes |
|----|-------------|-------|
| INT-001 | Single Login | Handoff + linking |
| INT-002 | RMS data | Read requirements/subjects/versions for picker and checker |
| INT-003 | Object storage | Excel export artifacts |
| INT-004 | TRP | Consumes catalog via import + live read of scope bundles |

---

## 11. Permissions / authorization matrix

| Capability | Admin | Device Evolution | TELUS Lab | Others |
|------------|-------|------------------|-----------|--------|
| View overview / exports | ✓ | ✓ | ✓ | ✓ |
| TRP Editor | ✓ | ✓ | ✓ | — |
| Add/Edit version | ✓ | ✓ | — | — |
| Admin users | ✓ | — | — | — |

---

## 12. Acceptance criteria mapping to FRs

| FR | Acceptance criteria |
|----|---------------------|
| FR-003–005 | Clone copies memberships; closing freezes include checkboxes |
| FR-011–014 | Mapped req ids appear in checker; gaps reported |
| FR-012 | Editing closed-linked TC creates new revision; historical closed content unchanged |
| FR-013 | Bundle JSON round-trips and is readable by TRP scope resolution |
| FR-016 | Excel download succeeds for version and bundle |

---

## 13. Assumptions & open questions

### Assumptions

- RMS tables are readable from TRPMS runtime (shared store or API).
- TRP import continues to key off `version_control` containing `ver_id`.
- Scope bundle id tokens `sb.{id}` remain stable for projects.

### Open questions

1. Should TRPMS publish a versioned “package manifest” API instead of TRP reading tables directly?
2. Is WTDC/OEM user type still required in authoring UX?
3. Should mapping checker block closing a version with gaps?
