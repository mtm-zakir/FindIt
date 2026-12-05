# FindIt

Public Lost and Found Management System for Sri Lanka

# Project Proposal

HNDIT1052 – ICT Project (Individual)

Academic Year: 2026

## Student Information

| Field | Details |

| --- | --- |

| Student Name | M.F. HABEEBA BEGAM |

| Registration Number | NAWI/IT/2026/F/020 |

| Course | Higher National Diploma in Information Technology (HNDIT) |

| Module | HNDIT1052 – ICT Project (Individual) |

| Semester | First Semester, First Year |

| Institution | Sri Lanka Institute of Advanced Technological Education (SLIATE), Advanced Technological Institute, Nawalapitiya |

## 1. Project Overview

Project Title: FindIt – Public Lost and Found Management System for Sri Lanka

FindIt is a web-based system intended to help people across Sri Lanka report lost belongings, publish found-item reports, search available listings, identify possible matches, and submit claims for items they believe belong to them. The system will provide a centralized alternative to scattered social media posts and informal communication.

The application will be developed using Laravel 13, Blade templates, a Laravel starter kit, and MySQL. It will be designed as a responsive website accessible from desktop and mobile browsers.

A key feature is public browsing without an account. Visitors can see item cards and blurred thumbnails with limited information. They must register or log in to view full item photographs and detailed listing information, submit reports, or make claims. This approach helps people discover relevant listings while protecting identifying information.

The project is intentionally limited to core features appropriate for an individual HNDIT ICT project. It will not attempt to provide advanced AI, live GPS tracking, native mobile apps, or integrations with external government systems.

## 2. Introduction and Background

People can lose personal belongings in many places, including public transport, shopping areas, workplaces, parks, hospitals, educational institutions, and other public locations. Common examples include mobile phones, wallets, keys, bags, books, documents, and electronic devices.

At present, lost and found information may be distributed across social media groups, local noticeboards, and informal messages. These methods can make it difficult to find relevant reports, track an item’s status, and verify whether a claimant is the rightful owner. Public posts can also reveal too much personal or identifying information.

FindIt proposes a single website where users can publish structured lost and found reports. Visitors can browse limited previews without signing in, while registered users can view full details and use the reporting and claiming features. An administrator can moderate found-item reports and manage claims and item statuses.

The initial project will be developed as an academic prototype. Its availability to people across Sri Lanka does not mean that it will operate a physical collection or delivery service nationwide.

## 3. Problem Statement

Lost and found information is often scattered across multiple online and offline channels. People may find it difficult to search these sources, compare reports, and determine whether a found item matches their missing property. Informal processes may also lack consistent claim verification and status tracking.

Furthermore, publishing complete item photographs and identifying details publicly can create opportunities for false claims or misuse of personal information.

Therefore, a simple centralized web application is needed to organize lost and found reports, support basic discovery and matching, protect sensitive listing details, and provide an administrator-controlled claim process.

## 4. Aim

To design and develop a secure, responsive, and publicly accessible web-based Lost and Found Management System that helps people in Sri Lanka report, search for, and recover belongings through a centralized platform.

## 5. Objectives

Develop a public website where visitors can browse item previews without registering.

Require authentication to access full listing photographs and detailed information.

Allow registered users to submit and manage lost-item and found-item reports.

Provide search and filtering by keywords, category, location, and report type.

Implement basic automatic matching between lost and found reports.

Allow users to submit claims and track their claim status.

Provide administrative tools to moderate found listings and manage claims.

Store records in a MySQL database and apply appropriate authentication, authorization, and privacy controls.

Test the application to confirm that its main features work correctly.

## 6. System Actors

### 6.1 Visitor (Guest)

A visitor is someone who accesses the website without logging in. Visitors can browse published item cards, view blurred thumbnails, and see limited public information. They cannot view protected photographs or full listing details, submit reports, or claim items.

### 6.2 Registered User

A registered user can log in, view full item details and photographs, submit lost and found reports, search listings, review possible matches, submit claims, and manage their own reports and claims.

### 6.3 Administrator (Admin)

An administrator can access the admin dashboard, review and approve or reject found-item reports, manage listings, review claims, update item statuses, and view basic system statistics. Administrative access must be assigned through a controlled process.

Role design: The application has two account roles—User and Admin. Visitor is a guest access state, not a registered account role.

## 7. Project Scope

### 7.1 Included Features

Public home page and item browsing.

Blurred item thumbnails for visitors.

Authentication and registration using the selected Laravel starter kit.

User and Admin authorization.

Lost-item reporting.

Found-item reporting with a required photograph.

Item categories, descriptions, dates, and locations.

Search and basic filters.

Basic automatic lost/found matching.

Claim submission and claim status tracking.

Admin approval of found-item reports.

Admin claim review and item status management.

Basic dashboard statistics.

Responsive interface for desktop and mobile browsers.

### 7.2 Excluded from the Initial Version

Native Android or iOS applications.

AI-based image recognition or machine-learning models.

Live GPS tracking.

Real-time chat.

Payments or delivery booking.

Integration with police, government, or institutional databases.

Automated legal proof of ownership.

Nationwide physical storage, collection, or courier operations.

Complex analytics and predictive reporting.

These exclusions keep the work achievable within the time and resources of an individual HNDIT project.

## 8. Functional Requirements

The project will implement the following 15 core functional requirements.

| ID | Requirement |

| --- | --- |

| FR-01 | The system shall allow members of the public to register, log in, log out, and reset their passwords. |

| FR-02 | The system shall support User and Admin account roles and restrict administrative functions to authorized Admin accounts. |

| FR-03 | The system shall allow visitors to browse published item cards with blurred thumbnails and limited information without logging in. |

| FR-04 | The system shall require authentication before displaying full item photographs and protected listing details. |

| FR-05 | Logged-in users shall be able to submit lost-item reports containing a title, category, description, date, location, and an optional photograph. |

| FR-06 | Logged-in users shall be able to submit found-item reports containing a title, category, description, date, location, and at least one photograph. |

| FR-07 | Users shall be able to view and manage their own reports, including editing or withdrawing eligible reports and marking items as recovered where appropriate. |

| FR-08 | The system shall provide keyword search and filters for category, location, and report type. |

| FR-09 | The system shall compare lost and found reports using basic category, keyword, and location criteria and display possible matches. |

| FR-10 | Logged-in users shall be able to submit an ownership claim with identifying details or appropriate evidence. |

| FR-11 | The system shall generate a unique claim reference and allow users to check their claim status. |

| FR-12 | Admins shall be able to approve or reject found-item reports before full listings are published. |

| FR-13 | Admins shall be able to review claims, approve or reject them, and record decisions. |

| FR-14 | The system shall support item statuses such as Pending Approval, Published, Claim Pending, Recovered, and Closed. |

| FR-15 | The admin dashboard shall display basic counts of lost reports, found reports, pending approvals, pending claims, and recovered items. |

## 9. Non-Functional Requirements

| ID | Requirement |

| --- | --- |

| NFR-01 | Usability: The interface shall be clear and straightforward for users with different levels of technical experience. |

| NFR-02 | Responsiveness: The website shall support common desktop, tablet, and mobile screen sizes. |

| NFR-03 | Security: Passwords shall be securely hashed, and protected operations shall enforce authentication and authorization. |

| NFR-04 | Privacy: Full photographs, sensitive item details, contact information, and claim evidence shall not be publicly exposed by default. |

| NFR-05 | Reliability: Forms shall validate input and provide understandable error messages. |

| NFR-06 | Maintainability: The application shall use organized Laravel code, database migrations, and clear naming conventions. |

## 10. Business Rules

Visitors can browse published item previews without an account.

Full photographs and protected listing details require login.

Only authenticated users can submit reports and claims.

Users can manage only their own reports and claims, subject to status restrictions.

Found-item reports must be approved by an Admin before their full listing is published.

A possible match is only a suggestion and does not prove ownership.

Admins are responsible for reviewing and deciding claims in the initial version.

An item should be marked as recovered only after the return has been confirmed.

Sensitive ownership clues and claim evidence must not appear in public listings.

Admin accounts must not be available through unrestricted public registration.

## 11. Visitor Browsing and Image Protection

The public browsing experience is an important part of FindIt.

### Visitor experience

Visitors can open the home page and browse published item cards.

Thumbnail photographs appear blurred.

Visitors can see limited information such as the item category, general location, and report date.

A prompt invites visitors to register or log in to view full details.

### Registered-user experience

Logged-in users can view full photographs and protected listing information.

They can submit lost and found reports and make claims.

They can review possible matches and their own claim statuses.

### Security implementation

Blurring an image with CSS alone does not protect the original file if its URL is public. Full photographs should be stored in non-public storage or delivered through an authorized Laravel route or controller. The server must check authentication and permissions before returning protected files or data.

Public previews should avoid exposing unique identifying marks, complete serial numbers, identity-document details, or other information that could enable fraudulent claims. The application should validate uploaded file types and sizes.

## 12. Proposed Technology Stack

| Component | Technology |

| --- | --- |

| Backend framework | Laravel 13 |

| Frontend rendering | Laravel Blade templates |

| Starter kit | A Laravel 13-compatible official starter kit, selected during setup |

| Database | MySQL |

| Frontend technologies | HTML5, CSS3, JavaScript |

| UI styling | The styling approach supported by the selected starter kit; Bootstrap or Tailwind CSS may be used consistently |

| Authentication | Starter-kit authentication features, configured for the project |

| Authorization | Laravel middleware, policies, gates, or role checks |

| File storage | Laravel filesystem with protected storage for full photographs |

| Version control | Git and GitHub |

| Development environment | PHP-compatible local environment, Composer, Node.js/npm, and a MySQL server |

| Testing | Laravel feature tests and manual functional testing |

| Deployment | A compatible PHP and MySQL hosting environment |

Implementation note: Confirm the chosen starter kit’s compatibility with Laravel 13 and its frontend stack before installing dependencies. The starter kit provides a foundation; the item reporting, matching, claims, and admin features will still need to be developed.

## 13. Proposed System Architecture

The application will follow a straightforward Laravel MVC architecture.

Browser / Presentation Layer: Blade templates render the public pages, authentication pages, item cards, report forms, and admin dashboard.

Routing and Middleware: Laravel routes direct requests and apply authentication and authorization checks.

Controllers and Models: Controllers validate requests and coordinate operations. Eloquent models represent users, items, claims, categories, and related records.

Business Logic: Services or model methods handle basic matching, status changes, and claim workflows.

Database Layer: MySQL stores users, item reports, claims, categories, and related records.

File Storage: Laravel’s filesystem stores uploaded photographs, with protected access for full images.

## 14. Proposed Database Design

The initial database can be kept small and normalized.

### 14.1 users

Stores account information.

Suggested fields:

id

name

email

password

role (user or admin)

created_at

updated_at

Use Laravel’s starter-kit migrations as the starting point and add a role field or equivalent authorization design.

### 14.2 categories

Stores reusable item categories.

Suggested fields:

id

name

created_at

updated_at

Example categories include Electronics, Documents, Wallets, Bags, Keys, Books, Clothing, and Other.

### 14.3 items

Stores lost and found reports.

Suggested fields:

id

user_id

category_id

type (lost or found)

title

description

date_occurred

location

image_path (nullable for lost reports)

status

approved_at (nullable)

created_at

updated_at

The exact status values should be defined consistently in application code or database constraints.

### 14.4 claims

Stores ownership claims.

Suggested fields:

id

item_id

user_id

claim_reference

ownership_details

status

admin_notes (private)

reviewed_by (nullable admin user ID)

reviewed_at (nullable)

created_at

updated_at

For a simple project, evidence can initially be recorded as text. If evidence files are supported, store them privately and authorize every download.

### 14.5 Relationships

A user can create many item reports.

A category can contain many item reports.

An item can have many claims, unless the project explicitly chooses a one-active-claim rule.

A user can submit many claims.

An admin can review many claims.

Recommended simplification: Begin with one image per item and text-based ownership evidence. A separate item_images table can be added later if multiple photographs become necessary.

## 15. Basic Matching Algorithm

FindIt does not need an advanced AI model for the first version. A simple matching process can compare each lost report with published found reports, and each found report with relevant lost reports.

### Matching criteria

Category: Give preference to reports with the same category.

Keywords: Compare meaningful words in item titles and descriptions.

Location: Give preference to reports with similar or matching location descriptions.

Date: Consider the dates when the item was lost and found, where appropriate.

The application can calculate a basic relevance score from these factors or begin with a rule-based comparison. The score should be treated as a suggestion, not a probability of ownership.

Potential matches should be shown to authenticated users. Admin verification and claimant evidence remain necessary before an item is returned.

## 16. Main System Workflow

### Lost-item workflow

User registers or logs in.

User submits a lost-item report.

The system validates and saves the report.

The matching logic compares the report with published found items.

The user reviews possible matches.

If a relevant found item exists, the user can submit a claim.

### Found-item workflow

User registers or logs in.

User submits a found-item report with a photograph.

The report enters Pending Approval status.

Admin reviews the report and approves or rejects it.

If approved, the report becomes available in public browsing, with visitor restrictions applied.

The matching logic compares the found report with existing lost reports.

A potential claimant submits a claim.

Admin reviews the evidence and records a decision.

Once handover is confirmed, the item is marked Recovered or Closed.

## 17. User Interface Pages

### Public pages

Home page with item cards.

Lost items and found items browsing pages.

Search and filter interface.

Registration and login pages.

Item-detail access prompt for visitors.

About and contact/information page, if time permits.

### Registered-user pages

User dashboard.

Create lost-item report.

Create found-item report.

My reports.

Item detail page.

Claim submission page.

My claims and claim status.

### Admin pages

Admin dashboard.

Pending found-item approvals.

Listing management.

Claim review.

Item status management.

Basic statistics.

## 18. Methodology

An iterative development approach will be used. The project will be developed in manageable stages, with testing after each stage.

### Phase 1: Requirements and planning

Finalize the scope, functional requirements, database fields, and user workflows.

### Phase 2: Design

Prepare the wireframes, database ER diagram, route plan, and access-control rules.

### Phase 3: Project setup

Create the Laravel 13 project, install and configure a compatible Blade-oriented starter kit, configure MySQL, and verify authentication.

### Phase 4: Core implementation

Implement item categories, lost and found reports, image uploads, public previews, protected details, and user report management.

### Phase 5: Matching and claims

Implement the basic matching logic, claim submission, reference generation, and claim status workflow.

### Phase 6: Administration

Implement listing moderation, claim decisions, item status updates, and basic dashboard counts.

### Phase 7: Testing and evaluation

Test guest restrictions, authorization, uploads, report validation, search, matching, claims, and admin workflows. Fix identified defects.

### Phase 8: Documentation and demonstration

Prepare the final report, user instructions, screenshots, testing results, and project demonstration.

## 19. Testing Plan

| Test ID | Test scenario | Expected result |

| --- | --- | --- |

| T-01 | Visitor opens the home page | Published item cards are visible with blurred thumbnails and limited information. |

| T-02 | Visitor attempts to access a full item detail | The application asks the visitor to log in. |

| T-03 | Visitor attempts to access a protected original image URL | The server denies access unless the request is authorized. |

| T-04 | User submits a valid lost report | The report is saved and linked to the authenticated user. |

| T-05 | User submits a found report without a required photograph | Validation prevents submission and displays an error. |

| T-06 | User searches by category or keyword | Relevant published reports are returned. |

| T-07 | A new report resembles an existing opposite-type report | The system displays a possible match when the matching rules are satisfied. |

| T-08 | User submits a claim | A unique reference and initial claim status are generated. |

| T-09 | User attempts to edit another user’s report | The application denies the unauthorized operation. |

| T-10 | Admin approves a found report | The report becomes published according to the configured workflow. |

| T-11 | Admin rejects a claim | The claim status is updated and the claimant can view the decision. |

| T-12 | Admin views the dashboard | Basic report and claim counts are displayed correctly. |

## 20. Security and Privacy Considerations

Use Laravel’s authentication and authorization mechanisms.

Validate and authorize every report, claim, and administrative action on the server.

Use CSRF protection and Laravel’s normal form-handling protections.

Validate uploaded images by allowed file type, size, and content handling.

Keep full-size images and claim evidence out of public storage.

Avoid publishing personal phone numbers, full identity numbers, or secret ownership clues.

Use authorization checks when displaying or downloading private evidence.

Protect admin account creation and administrative routes.

Avoid collecting unnecessary personal data.

Apply sensible database backups and environment-variable management.

Define a reasonable retention approach for old reports and claim information.

The deployed system should also be reviewed against applicable Sri Lankan privacy and data-protection obligations.

## 21. Project Limitations

The quality of matching depends on how accurately users describe their items and locations.

Basic keyword matching can miss genuine matches or suggest irrelevant reports.

The application cannot independently guarantee ownership or the recovery of an item.

Admins must manually review found-item reports and claims.

The project will not operate physical collection centres or a nationwide delivery service.

Email notifications may be omitted from the first version if they create unnecessary setup complexity.

The system’s usefulness depends on people submitting and maintaining accurate reports.

## 22. Expected Outcomes

At completion, the project is expected to deliver:

A working Laravel 13 and Blade web application using MySQL.

Public item browsing with blurred thumbnails and protected full details.

Registration, login, and User/Admin access control.

Lost and found report creation and management.

Search and filtering.

A basic automatic matching feature.

Claim submission and status tracking.

Admin listing moderation and claim management.

A simple admin dashboard.

Documentation and testing evidence appropriate for an HNDIT individual project.

## 23. Proposed Project Timeline

The following is an illustrative eight-week schedule and can be adjusted to match the institute’s submission dates.

| Week | Planned activity |

| --- | --- |

| 1 | Requirements analysis and proposal finalization |

| 2 | Wireframes, database design, and Laravel project setup |

| 3 | Authentication, roles, categories, and item-report database |

| 4 | Lost/found reporting, image uploads, and report management |

| 5 | Public browsing, blurred previews, protected details, and search |

| 6 | Basic matching, claims, and claim reference generation |

| 7 | Admin dashboard, moderation, status management, and testing |

| 8 | Fixes, final testing, documentation, and demonstration |

## 24. Conclusion

FindIt is proposed as a simple public Lost and Found Management System that organizes item reports and helps people identify possible matches. Its visitor browsing feature makes published listings discoverable without requiring an account, while authentication protects full photographs and detailed information.

Using Laravel 13, Blade templates, a compatible starter kit, and MySQL provides a practical foundation for an individual HNDIT project. The implementation focuses on core web development concepts: authentication, authorization, CRUD operations, file uploads, relational database design, search, basic matching, claim workflows, and administrative management.

By keeping advanced features outside the initial scope, the project remains achievable while delivering a useful prototype that can be evaluated, demonstrated, and extended in the future.

## 25. Suggested References

Use the official documentation for the exact versions and packages used during development. Add the access date and any references required by the institute’s academic referencing guidelines.

Laravel Documentation: https://laravel.com/docs

Laravel Starter Kits: https://laravel.com/docs/starter-kits

Laravel Blade Templates: https://laravel.com/docs/blade

Laravel File Storage: https://laravel.com/docs/filesystem

Laravel Authentication: https://laravel.com/docs/authentication

MySQL Documentation: https://dev.mysql.com/doc/

Document status: Refactored project proposal draft. Confirm the starter kit and frontend styling approach during project setup, then update the implementation details to reflect the packages actually used.
