# 🌾 AGRI SEED HUB SYSTEM
## LIST OF FIGURES (TABLE OF FIGURES)

> **Document Type:** Project Report Preliminary Section  
> **Applicable For:** B.E. / B.Tech / MCA / B.Sc / BCA Final Year Project Report & Dissertation  
> **System Name:** Agri Seed Hub System

---

## 📑 TABLE: LIST OF FIGURES

| Figure No. | Figure Title / Caption | Page No. |
| :---: | :--- | :---: |
| **Figure 1.1** | Scope and Boundary of Agri Seed Hub Ecosystem | 04 |
| **Figure 2.1** | Existing Manual Seed Procurement & Distribution Workflow | 09 |
| **Figure 2.2** | Proposed Digital Logistics & Stock Management Architecture | 14 |
| **Figure 3.1** | Three-Tier Client-Server System Architecture Diagram | 18 |
| **Figure 3.2** | Level 0 Data Flow Diagram (DFD) – Context Analysis | 21 |
| **Figure 3.3** | Level 1 Data Flow Diagram (DFD) – Farmer & Admin Interactions | 22 |
| **Figure 3.4** | Level 2 Data Flow Diagram (DFD) – Order Booking & Stock Deduction Pipeline | 23 |
| **Figure 3.5** | Entity-Relationship (ER) Diagram of SeedHub Relational Database | 25 |
| **Figure 3.6** | Unified Modeling Language (UML) – Use Case Diagram | 27 |
| **Figure 3.7** | UML Class Diagram – Entities & Relationships | 29 |
| **Figure 3.8** | UML Sequence Diagram – Seed Booking & Multi-Mode Payment Simulator | 31 |
| **Figure 3.9** | UML Sequence Diagram – Admin Order Approval & Inventory Trigger | 32 |
| **Figure 3.10** | UML Activity Diagram – End-to-End Seed Logistics Dispatch Cycle | 34 |
| **Figure 3.11** | Database Relational Schema Design (MySQL Tables & Foreign Keys) | 36 |
| **Figure 4.1** | Public Landing Home Page with Hero Banner & Services Overview | 40 |
| **Figure 4.2** | Farmer Account Registration and Bcrypt Password Hashing Form | 42 |
| **Figure 4.3** | Farmer Secure Login Authentication Interface | 43 |
| **Figure 4.4** | Farmer Interactive Dashboard with Spending & Booking Metrics | 45 |
| **Figure 4.5** | Dynamic Seed Variety Catalog with Category & Type Filtering | 47 |
| **Figure 4.6** | Seed Variety Detail Modal (Germination Rate, Expiry & Pricing) | 48 |
| **Figure 4.7** | Shopping Cart & Order Checkout with Default Delivery Address | 50 |
| **Figure 4.8** | Multi-Option Payment Gateway Simulator (UPI Dynamic QR, Card & COD) | 52 |
| **Figure 4.9** | Step-by-Step Visual Shipment Tracker (*Pending ➔ Packed ➔ Shipped ➔ Delivered*) | 54 |
| **Figure 4.10** | System-Generated Printable Digital Tax Invoice & Order Receipt | 55 |
| **Figure 4.11** | Administrator Secure Authentication Portal | 57 |
| **Figure 4.12** | Admin Executive Dashboard with Chart.js Dynamic Business Intelligence | 59 |
| **Figure 4.13** | Seed Inventory Management (CRUD) with Expiry & Unit Price Controls | 61 |
| **Figure 4.14** | Real-Time Low-Stock Threshold Warning Alert Indicator | 62 |
| **Figure 4.15** | Farmer Accounts Directory & Account Status Control (Active / Suspended) | 64 |
| **Figure 4.16** | Order Processing & Warehouse Dispatch Logistics Center | 66 |
| **Figure 4.17** | System Reports Generation Module with Live Filters | 68 |
| **Figure 4.18** | One-Click Data Export to CSV / Excel Spreadsheet Format | 69 |
| **Figure 4.19** | Print-Ready Clean PDF Layout for Administrative Auditing | 70 |
| **Figure 5.1** | Black-Box & Unit Testing Verification Workflow | 74 |
| **Figure 5.2** | Mobile & Desktop Responsive Viewport Testing Comparison | 76 |

---

## 📌 Breakdown by Chapters (Detailed Reference)

### CHAPTER 1 & 2: INTRODUCTION & SYSTEM ANALYSIS
* **Figure 1.1:** Illustrates how farmers, administrators, and seed logistics are connected in one unified portal.
* **Figure 2.1:** Highlights delays, middlemen commissions, and lack of stock visibility in traditional seed stores.
* **Figure 2.2:** Depicts the computerized workflow where orders trigger automated stock adjustments.

### CHAPTER 3: SYSTEM DESIGN & MODELLING (UML & DFD)
* **Figure 3.1 (Architecture):** Presentation Layer (Bootstrap/CSS) ➔ Application Layer (PHP / PDO) ➔ Data Layer (MySQL).
* **Figure 3.2 to 3.4 (DFD Levels):** Step-by-step movement of data from user input to database tables (`seeds`, `orders`, `stock`, `payments`, `deliveries`).
* **Figure 3.5 (ER Diagram):** Primary Key - Foreign Key links between `farmers`, `orders`, `order_items`, `seeds`, `stock`, `payments`, and `deliveries`.
* **Figure 3.6 to 3.10 (UML Diagrams):** Standard object-oriented models required for project evaluations.

### CHAPTER 4: IMPLEMENTATION & USER INTERFACES (SCREENSHOTS)
* **Figures 4.1 – 4.10:** Complete farmer workflow (Homepage ➔ Register ➔ Browse Catalog ➔ Cart ➔ Checkout ➔ Payment ➔ Track ➔ Invoice).
* **Figures 4.11 – 4.19:** Complete admin operations (Login ➔ Dashboard Charts ➔ Seed Inventory CRUD ➔ Low-Stock Warning ➔ Farmers List ➔ Order Approvals ➔ Reports Export).

### CHAPTER 5: TESTING & VALIDATION
* **Figure 5.1 & 5.2:** Test cases validation, form validation scripts, and responsive layout across smartphone, tablet, and PC screens.
