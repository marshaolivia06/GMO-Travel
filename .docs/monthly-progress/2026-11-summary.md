# Monthly Progress Report — November 2026

**Project:** GMO - Business Travel Request System
**Period:** 1-30 November 2026
**PIC:** Rian Hasudungan
**Developer:** MarshaOliv

---

## Executive Summary

November was GMO Travel's biggest month yet. The planned **External Form** module (internal users requesting external ticket/hotel purchases, approved by GMO and the Director) shipped, the **Annual Ticket** module was completed end-to-end (entitlement, claim flow, UX overhaul), and the **Travel Expense Report (TER)** module — left as "UI only" in October — was built out into a full flow covering domestic individual claims, annual ticket claims, daily expense entry with currency handling and settlement, rate entitlements, and an authority-matrix-based approval flow with a finance PDF-only view. Travel Order gained a group-trip module, domestic travel advance flow, and admin-GMO approval refinements. The month closed with a security and auth hardening pass (bearer-only tokens, permission validation, minimal super-admin bootstrap) and the planned PHP 8.4 / Node 24 upgrade.

Git history for November contains **375 files changed**, with **19,840 lines added** and **6,164 lines removed** (net +13,676).

---

## Workstream Completion Summary

| Workstream | Description | Status | Date |
|---|---|---|---|
| **External Form Module** | New module for internal users to request external ticket/hotel purchases, approved by GMO and Director | **Done** | Nov 4-6 |
| **Annual Ticket Module** | Implemented end-to-end, with claim flow, request type support, and a full UX overhaul | **Done** | Nov 4, 12-13, 17, 22 |
| **PHP/Node Upgrade** | Upgraded platform to PHP 8.4 and Node 24 | **Done** | Nov 8 |
| **Repo Hygiene** | Fixed ignore rules, env contract, and EOL normalization | **Done** | Nov 6 |
| **Travel Order Enhancements** | CSRF protection, permission-based menu visibility, domestic travel advance flow with GMO review, group trip module with auto-close, admin-GMO approval flow with ETD/ETA labels and PDF polish | **Done** | Nov 9-23 |
| **Travel Expense Report (TER) Build-Out** | Built TER from UI-only into a full flow: annual ticket claims, Domestic Individual TER draft flow, unified daily expense entry/currency/settlement, rate entitlements, authority-matrix approval with finance PDF-only view, rules sourced from master data (SK rules & limits) | **Done** | Nov 12-30 |
| **Authority Matrix Enhancements** | Step-based approver matching, specific division option for Div Head steps | **Done** | Nov 18, 23 |
| **Master Management** | Made department head optional on department | **Done** | Nov 23 |
| **Auth & Security Hardening** | Switched to bearer-only token auth, validated/protected system permissions, minimal super-admin bootstrap seeder, removed unused `department_id` column and stale admin command | **Done** | Nov 22 |

---

## Key Deliverables by Week

### Week 1 (Nov 4-6): External Form, Annual Ticket Kickoff & Repo Hygiene

- Implemented the Annual Ticket module and continued the External Form request module (Nov 4).
- Added the new **External Form** module for internal users to request external ticket/hotel purchases (Nov 4), continued into (Nov 6).
- Cleaned up multiple modules (Nov 5); fixed ignore rules, env contract, and EOL normalization (Nov 6).

### Week 2 (Nov 8-10): Platform Upgrade & Travel Order

- Upgraded the platform to PHP 8.4 and Node 24 (Nov 8).
- Added CSRF protection, permission-based menu visibility, and updated the Travel Order flow (Nov 9).
- Added the domestic travel advance flow with GMO review (Nov 10).

### Week 3 (Nov 12-18): TER Build-Out Begins & Multi-Module Features

- Added the annual ticket claim flow with request type support (Nov 12), then implemented the full annual ticket TER claim flow — draft, submit, PDF, history log (Nov 13).
- Added the group trip module, annual ticket entitlement gating, section fields, a tabbed document viewer, and renamed "point of hire" (Nov 16).
- Shipped an annual ticket UX overhaul, revamped the external form PDF, and added group trip auto-close (Nov 17).
- Added the authority-matrix approval flow to TER with step-based approver matching and a finance PDF-only view (Nov 18).

### Week 4 (Nov 20-23): Travel Order Group Flow, Authority Matrix & Security

- Continued the Travel Order group-trip section (Nov 20).
- Removed unused `department_id` column and stale admin command/role attribute (Nov 22).
- Replaced the role/permission seeder with a minimal super-admin bootstrap; switched to bearer-only token auth, closing logout/login gaps; validated and protected system permissions; simplified nav items to a plain object config (Laborix style); managed annual ticket eligibility as an auto-synced permission (Nov 22).
- Added the admin-GMO approval flow with ETD/ETA labels and PDF polish; made department head optional on department; added a specific division option for Div Head steps in Authority Matrix (Nov 23).

### Week 5 (Nov 24-30): TER Completion

- Fixed the effective schedule and rebuilt the expense entry dialog forms (Nov 24).
- Updated rate entitlements and expense forms (Nov 25).
- Unified daily expense entry, currency handling, and settlement (Nov 26).
- Implemented the Domestic Individual TER draft flow (Nov 27).
- Sourced TER rules (SK rules & other limits) from master data (Nov 30).

---

## Technical Highlights

### Product and Business Features

- **External Form:** New request type letting internal users submit external ticket/hotel purchases, approved by GMO and the Director.
- **Annual Ticket:** Fully implemented from entitlement through claim and PDF, with eligibility managed as an auto-synced permission.
- **Travel Expense Report:** Went from UI-only to a complete flow — domestic individual and annual ticket claims, unified expense entry/currency/settlement, authority-matrix-based approval, and rules driven by master data instead of being hardcoded.
- **Travel Order:** Group trip support with auto-close, domestic travel advance, and a refined admin-GMO approval flow.

### Quality & Security

- Switched to bearer-only token authentication and closed logout/login gaps.
- Added CSRF protection and permission-based menu visibility.
- Validated and protected system permissions from accidental modification.
- Replaced the role/permission seeder with a minimal super-admin bootstrap, and removed dead code (unused column, stale admin command).
- Upgraded the platform to PHP 8.4 and Node 24.

---

## Statistics

| Metric | Value |
|---|---|
| **Files changed** | 375 |
| **Lines added** | 19,840 |
| **Lines removed** | 6,164 |
| **Net lines** | +13,676 |

---

## Next Steps (December 2026)

1. Continue hardening the TER approval flow and master-data-driven rules based on real usage.
2. Expand test coverage for External Form, Annual Ticket, and TER now that all three are functionally complete.

---

*Report generated 2026-12-01 from GMO Travel git history.*
