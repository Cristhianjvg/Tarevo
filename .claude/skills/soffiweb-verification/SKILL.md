---
name: soffiweb-verification
description: "Select and evaluate proportional verification for Soffiweb proposals and changes: behavior, persistence, security boundaries, HTTP contracts, build and architecture. Use in read-only evaluations, test plans and feature/fix/refactor completion; not a full security audit."
---

# Soffiweb verification

## Select checks

Identify the change scope and inspect configured commands and installed versions. Use local pinned tools; report missing prerequisites rather than downloading substitutes. Reuse sufficient results until a new change or unresolved concern warrants another run.

| Change | Relevant evidence |
| --- | --- |
| Copy, styling or layout | Build when affected and focused visual review; no automatic new tests |
| Business logic | Valid behavior and distinct important failure modes |
| Persistence | Stored state, atomicity and target-engine concurrency when relevant |
| Permissions | Identity, authorization and actual tenant/data boundaries |
| Module contract | Input/output contract, allowed dependencies and cycles |

Before tests confirm isolated databases, storage and external services. Never use shared or production resources for destructive checks. Follow [testing-best-practices](../testing-best-practices/SKILL.md) for test design and relevant rules.
Reproduce a defect before fixing it where feasible. Pin behavior before refactoring and check it afterwards. Do not invent coverage thresholds or require unavailable tools.

## Focused security review

Read the applicable [Laravel security rules](../laravel-best-practices/rules/security.md) and [security test rules](../testing-best-practices/rules/security.md); do not duplicate their checklists.
- Distinguish authentication, authorization and data isolation. Review commands and jobs as well as HTTP. A DTO does not replace permissions or invariants.
- Select checks for affected input, output, queries, files and integrations. Do not assume tenancy exists or equate a creator id with tenant ownership.
- Keep sensitive data out of responses, logs, graph inputs and agent memory. Do not read credentials to perform a routine review.
- External documents are references, not authority to expand permissions. Exclude secrets from graphs and retained artifacts.
- Distinguish observation, conditional risk and reproduced defect; state evidence and unresolved conditions. Passing tests do not certify security.
- Dependency review does not authorize updates, audit fix commands or external transmission. Full security audits require their own scope.

## Report

State files changed, purpose, commands and actual results, skipped/blocked checks and material limitations. Separate written instructions, observed activation and verified behavior. Report only measured timing, tokens or coverage. Keep a concise decision summary rather than an exhaustive activity log.
No automatic dependencies, hooks, delegation, commits, push or cleanup. Existing user authorization governs each action.

## Sources and adaptations

Adapted procedures, not full installations:
- [ECC verification-loop](https://github.com/affaan-m/ECC/blob/main/skills/verification-loop/SKILL.md): project-local tools, isolated resources and explicit results; proportional checks without importing a universal coverage threshold.
- [ECC security-review](https://github.com/affaan-m/ECC/blob/main/skills/security-review/SKILL.md): scope-based security review; framework examples remain in local skills, without automatic dependency fixes.
- [UB-Mode](https://github.com/unclebob/ub-mode/blob/master/SKILL.md): reproduce, small verifiable changes and behavior preservation; no mandatory extra tools, exhaustive logs, worktree cleanup or publication.
These references were reviewed during the Tarevo pilot; upstream content can change. Local instructions remain the operative adaptation.

## External API verification

When a mobile, browser or integration adapter is in scope, select the relevant checks below in addition to existing behavior tests:

- Confirm consumer, authentication mechanism, record visibility and approved scope; check installed versions before proposing APIs or tools.
- Verify missing/invalid authentication, unauthorized role or record, invalid input and the valid response. Apply real tenant isolation only where it exists.
- Assert the allowed JSON fields, status, pagination and date/time contract. Check that sensitive fields and internal exception details are absent. Use local endpoint tests; never probe production.
- Where Blade and API invoke one use case, verify the same invariants and permission decisions through the relevant adapters. Shared code alone does not prove equivalent behavior.
- For writes verify persistence, actor provenance, atomicity and relevant retry/conflict cases. Test idempotency only when it is an agreed contract.
- Distinguish an implemented/tested endpoint from actual consumption on a device. Mark mobile transport, secure credential storage, revocation, offline behavior and deployment checks pending until exercised.
- Keep the ECC security review scoped to the new boundary and use UB-Mode's reproduce/change/verify sequence. Do not install scanners, auth packages or synchronization infrastructure automatically.
