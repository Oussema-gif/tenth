# Acceptance checklist

Check a box only after reviewing the implementation and recording the corresponding evidence in the test or visual report.

- [x] Inspect empty checkout, runtime and official backend support policy.
- [x] Establish initial architecture, role boundaries and route inventory.
- [ ] Complete authentication, recovery, invitations, access revocation and profile workflows.
- [ ] Verify merchant onboarding and management across all required screens.
- [ ] Verify stamps, points, adjustments, expiry, reversals and versioned snapshots.
- [ ] Verify enrollment, reader, manual fallback and short-lived single-use redemption.
- [ ] Run concurrency tests against an InnoDB server.
- [ ] Verify tenant and branch isolation across reads, writes, downloads and jobs.
- [ ] Verify all eight card templates, configuration controls and contrast.
- [ ] Verify merchant, staff, wallet, operator, subscription and quota scenarios.
- [ ] Verify English, French and Arabic, themes and responsive accessibility on every major page.
- [ ] Verify installer failure recovery, production database setup and archive clean install.
- [ ] Complete security, privacy, performance and dependency review.
- [ ] Verify demo isolation, buyer documentation, support terms and promotional assets.
- [ ] Verify marketplace requirements, licensing inventory, ZIP and checksum.

## Verified preview checkpoints

- [x] Run backend tests on SQLite and the independent multi-process race scenario.
- [x] Build production assets and run frontend lint and component tests.
- [x] Capture live desktop and phone screens, including the Arabic dark dashboard.
- [x] Package source and install preview archives and verify setup from a clean extraction.
