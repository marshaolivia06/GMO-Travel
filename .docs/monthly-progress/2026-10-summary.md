# Monthly Progress Report — October 2026

**Project:** GMO - Business Travel Request System
**Period:** 1-30 October 2026
**PIC:** Rian Hasudungan
**Developer:** MarshaOliv

---

## Executive Summary

October 2026 moved GMO Travel from its early-stage modules (Authentication, User Management, Travel Order kickoff) into a working end-to-end travel request platform. Development expanded across five major workstreams:

1. **Travel Order Approval Flow:** Implemented the multi-level approval flow, then hardened it with approval history logging, decline email notifications, and UI/modal refinements.
2. **Admin-GMO Booking & E-Ticket Processing:** Built the Admin-GMO workflow for turning approved travel orders into bookings, with e-ticket handling simplified across several iterations.
3. **Group Trip Management:** Added group trip creation, detail view, edit/delete, and refund/cancellation handling on top of the individual-trip flow.
4. **New Modules — Authority Matrix, Travel Expense Report (TER), Annual Ticket:** Authority Matrix defines approval authority per role; TER covers post-trip expense entry; Annual Ticket covers submission through approval, backed by new Master Rate, Master Region, and Master Dependent data.
5. **Frontend Modernization:** Migrated the frontend to the Materio UI template and standardized form error/toast handling across User Management and Master Management.

Git history for October contains **33 commits**, touching **628 file paths**, with **46,332 lines added** and **6,907 lines removed** (net +39,425).

---

## Workstream Completion Summary

| Workstream | Description | Status | Date / Period |
|---|---|---|---|
| **Travel Order Approval Flow** | Multi-level approval flow, approval history log, decline email notification, approval modal UI | **Done** | Oct 1-7 |
| **Form & UX Consistency** | Standardized form errors/toast notifications (User/Master Management), login view improvements, Vuetify pagination/icon fixes | **Done** | Oct 4-9 |
| **Authority Matrix Module** | New module defining approval authority per role/level | **Done** | Oct 5 (refactored Oct 22) |
| **Admin-GMO Booking & E-Ticket** | Admin-GMO processing workflow, e-ticket flow simplification, booking UI and table layout improvements | **Done** | Oct 8-19 |
| **Group Trip Management** | Group trip form/modal, detail view, edit/delete, refund & cancellation handling | **Done** | Oct 18-26 |
| **Travel Expense Report (TER)** | New module for post-trip expense entry and reporting | **Done** | Oct 22-23 |
| **Frontend UI Migration** | Migrated frontend to the Materio UI template | **Done** | Oct 27 |
| **Master Rate / Region Data** | New master region and master rate tables with seeders, shared by Travel Order and Annual Ticket | **Done** | Oct 27 |
| **Annual Ticket Module** | New module: submission through approval, with master dependent/destination data | **Done** | Oct 29-30 |

---

## Key Deliverables by Week

### Week 1 (Oct 1-5): Approval Flow Kickoff & Authority Matrix

- Implemented the Travel Order approval flow (Oct 1), then refactored it for clarity (Oct 2).
- Improved the approval flow and modal UI (Oct 4).
- Standardized form error handling and toast notifications across User Management and Master Management (Oct 4).
- Added the new **Authority Matrix** module (Oct 5).

### Week 2 (Oct 6-12): Approval History, Notifications & Admin-GMO Kickoff

- Updated the Travel Order PDF layout and overall flow (Oct 6).
- Added approval history logging and decline email notifications (Oct 7); fixed Vuetify pagination icons and switched User Management to default items-per-page (Oct 7).
- Started the **Admin-GMO booking processing** workflow (Oct 8).
- Improved the login view and Travel Order individual views (Oct 9).
- Refactored Travel Order code, form, summary, and request type handling (Oct 11).

### Week 3 (Oct 13-19): GMO Booking & E-Ticket Flow, Group Trip Kickoff

- Simplified the GMO booking and e-ticket flow (Oct 13), then iterated on the booking UI (Oct 14), flow and table layout (Oct 16), and general code cleanup (Oct 17).
- Enhanced the GMO processing workflow (Oct 15).
- Added the group trip form and modal (Oct 18).
- Implemented full Admin-GMO processing (Oct 19).

### Week 4 (Oct 20-26): Group Trip Completion, TER & Authority Matrix Refactor

- Added group trip detail modal plus edit/delete (Oct 20), then group trip PDF details (Oct 21).
- Added the new **Travel Expense Report (TER)** module (Oct 22), with expense entry UI (Oct 23).
- Refactored the Authority Matrix module structure (Oct 22).
- Enhanced refund/cancellation handling for group trips (Oct 26).

### Week 5 (Oct 27-30): Frontend Migration, Master Data & Annual Ticket

- Migrated the frontend to the **Materio UI template** (Oct 27).
- Added master region and master rate tables with seeders, shared across Travel Order and the new module (Oct 27).
- Added the new **Annual Ticket** module with master rate, region, and dependent data (Oct 29).
- Completed the Annual Ticket submission-through-approval flow (Oct 30).

---

## Technical Highlights

### Product and Business Features

- **Travel Order:** Full approval flow with history log and decline notifications; Admin-GMO booking and e-ticket processing; group trip support including refund/cancellation.
- **Authority Matrix:** Defines who can approve what, at which level.
- **Travel Expense Report (TER):** Post-trip expense entry module.
- **Annual Ticket:** New end-to-end module (submission to approval) backed by master rate, destination, and dependent data.

### Quality & UX

- Standardized form error and toast notification handling across User Management and Master Management.
- Fixed Vuetify pagination icon mapping and simplified items-per-page defaults.
- Migrated the frontend to the Materio UI template, replacing ad-hoc page styling with a shared design system.

---

## Statistics

| Metric | Value |
|---|---|
| **Total commits** | 33 |
| **Files changed** | 628 |
| **Lines added** | 46,332 |
| **Lines removed** | 6,907 |
| **Net lines** | +39,425 |

---

## Next Steps (November 2026)

1. Implement the External Request form, letting internal users submit ticket and hotel purchase requests on behalf of external parties, with approval routed through GMO and the Director.
2. Await updated flow requirements for the Travel Order module before continuing further changes.
3. Begin full implementation of the Travel Expense Report (TER) module.

---

*Report generated 2026-11-06 from GMO Travel git history.*
