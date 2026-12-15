# Identity Service Foundation Data Model

This feature introduces no persisted or business data model.

The four responsibility boundaries are architectural ownership areas, not
runtime entities:

| Boundary | Responsibility | Data ownership in this feature |
|---|---|---|
| API | HTTP delivery and transport mapping | None |
| Application | Approved use-case orchestration | No use cases or data are added |
| Domain | Identity rules and concepts | No identity rules or entities are added |
| Infrastructure | External-system adapters and composition | No database or external adapter is added |

Authentication entities, user records, credentials, sessions, tokens, roles,
permissions, and database relationships remain out of scope until source-backed
requirements and the applicable decisions are approved.
