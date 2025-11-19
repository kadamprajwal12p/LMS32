# Overview

LicenseHub is an enterprise software license management system designed to track, monitor, and manage software licenses efficiently. It offers features like automated expiry notifications, multi-currency cost tracking, client management, and detailed reporting. The system aims to centralize software procurement, renewal cycles, and compliance tracking to streamline operations and enhance regulatory adherence, ultimately improving regulatory adherence and operational efficiency.

# Recent Changes

## November 19, 2025
- **Critical Quantity Management Fix**:
  - **Fixed Quantity Corruption Bug**: Changed JavaScript `||` operator to `??` (nullish coalescing) in ManageLicenseModal.tsx to properly handle zero quantity values
  - **Problem Solved**: Previously, editing a fully-sold license (quantity = 0) would reset it to 1 because `||` treats 0 as falsy
  - **Backend Protection**: Removed `quantity` field from UPDATE query in LicenseController.php to prevent manual quantity edits
  - **Data Integrity**: Quantity is now exclusively managed through sales transactions, preventing accidental inventory duplication
  - **Example**: 1 laptop purchased → sold (quantity = 0) → editing now preserves quantity = 0 instead of resetting to 1

- **Serial Number Unique Constraint Fix**:
  - **Fixed Edit Save Error**: Resolved `SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry '' for key 'serial_no'` error
  - **Root Cause**: Database UNIQUE constraint on serial_no field doesn't allow multiple empty strings, but allows multiple NULL values
  - **Solution Implemented**: Convert empty and whitespace-only serial_no/invoice_no values to NULL before database operations
  - **Trim Logic**: Trim first, then check if empty to properly handle whitespace-only inputs (e.g., "   " → NULL)
  - **Applied To**: Both LicenseController::store() and LicenseController::update() methods
  - **Edge Cases Handled**: Empty strings, whitespace-only strings, NULL values all convert to NULL; legitimate values like "0" are preserved

- **Vendor Detail Page Fix**:
  - **Fixed "Vendor not found" Error**: Changed navigation in Vendors page to use vendor ID instead of vendor name
  - **URL Parameter Updated**: Vendor detail links now use `/vendors/{id}` instead of `/vendors/{name}`
  - **Resolved Navigation Issues**: Eliminated URL encoding problems and vendor name collision issues
  - **Improved Routing**: Vendor detail page now correctly receives UUID-based vendor identifiers
  - **Added Quantity Column**: Renamed "Users" column to "Quantity" in vendor detail purchases table for better clarity on how many products were purchased
  - **Fixed Quantity Display**: Updated VendorsController to ensure quantity never shows 0, minimum value is always 1 using `max(1, intval($l['quantity']))` logic

- **Selling License Bug Fixes**:
  - **Fixed 500 Internal Server Error**: Added missing `expiry_date` field to INSERT statement in `SalesController.php`
  - **Auto-populate Expiry Date**: Sale expiry date now automatically defaults to purchase's expiration date if not provided by frontend
  - **Auth User ID Fixed**: Updated hardcoded user ID in `Auth.php` to match actual database records (`2A4F4B55-F9BD-4FEA-8418-22D4E96E26AE`)
  - **Full MySQL Integration Verified**: Confirmed complete MySQL database integration with no JSON file storage, all data properly persisted
  - **Invoice Generation Working**: Auto-incrementing invoice numbers (CYB0001 format) successfully generated from MySQL

## November 18, 2025
- **Purchase License Table Enhanced with Clearer GST Calculation Display**:
  - **Added Subtotal Column**: New column showing Amount × Quantity calculation before GST for better transparency
  - **Restructured Purchase Details Section**: Now displays 4 columns instead of 3:
    - **Per Unit**: Shows individual item cost (cost_per_user)
    - **Subtotal**: Displays total before GST (Per Unit × Quantity)
    - **GST (18%)**: Calculated on subtotal amount for accuracy
    - **Total**: Final amount (Subtotal + GST)
  - **Improved Calculation Logic**: 
    - For new data: Uses `cost_per_user × quantity` for accurate subtotal calculation
    - For historical data: Falls back to stored `total_cost_inr` or `total_cost` to preserve existing records
    - GST always calculated as 18% of subtotal
    - Total always calculated as Subtotal + GST
  - **Example Calculation**: 5 laptops @ ₹75,431 each
    - Per Unit: ₹75,431
    - Subtotal: ₹3,77,155 (75,431 × 5)
    - GST: ₹67,887.90 (18% of ₹3,77,155)
    - Total: ₹4,45,042.90
  - **Robust Data Handling**: Fallback logic ensures no regressions for records lacking per-unit pricing data

# User Preferences

Preferred communication style: Simple, everyday language.

# System Architecture

## Frontend Architecture
- **Framework**: React 18 with TypeScript.
- **Styling**: Tailwind CSS, supporting dark mode and responsive design.
- **State Management**: React Hooks.
- **Routing**: React Router DOM for SPA navigation.
- **Build Tool**: Vite.
- **Component Structure**: Modular, with reusable components.

## Backend Architecture
- **Runtime**: PHP 8.2+ (native cPanel support).
- **Architecture**: RESTful API with JSON responses.
- **Authentication**: Session-based authentication with PHP sessions.
- **Database Driver**: PDO (PHP Data Objects) for MySQL interaction.
- **Email Service**: PHP native `mail()` function with custom SimpleMailService wrapper for hybrid development/production email handling.

## Data Storage Solutions
- **Primary Database**: MySQL (cPanel hosted).
- **Key Tables**: `users`, `license_purchases`, `clients`, `currencies`, `email_notifications`, `notification_settings`, `vendors`, `tools`, `license_allocations`.

## Authentication & Authorization
- **Authentication**: Email/password with bcrypt hashing.
- **Session Management**: Basic session handling.
- **User Roles**: Supports Admin, Accounts, and User roles with CRUD permission controls.

## Notification System Architecture
- **Email Provider**: PHP native `mail()` function for universal email support, configured for high deliverability with SPF/DKIM/DMARC.
- **Trigger Points**: Configurable days before license expiry.
- **Delivery Method**: Professional HTML email templates with urgency-based color coding.
- **Recipients**: Client email addresses with automatic CC to admin.
- **Per-User Settings**: Notification preferences stored in `notification_settings` table.
- **Automated Scheduler**: Runs via cPanel cron job daily.
- **Configuration UI**: Web-based settings interface for notification configuration.
- **Duplicate Prevention**: Database-backed tracking prevents sending duplicate notifications.
- **Hybrid Email System**: Supports development mode (logs to files) and production mode (sends actual emails).

## UI/UX Decisions
- **Design Template**: Admin dashboard template.
- **Theming**: Dark mode support via Tailwind CSS.
- **Forms**: Multi-step license form, direct input fields for clients/vendors, comprehensive forms.
- **Currency Display**: Prioritizes INR display with real-time conversion for non-INR currencies; includes a dedicated currency management interface.
- **Dashboard Analytics**: Features a two-tab dashboard (Purchase and Sales Analytics) with consistent 2-column grid layouts, donut charts, and enhanced KPI sections.
- **Table Enhancements**: License tables feature smart invoice sorting, reordered columns, and new purchase cost breakdown details in the selling table.
- **Loading Indicators**: Both Purchase and Selling license tables display animated loading spinners with text during data fetching for better user experience.

## Technical Implementations
- **Cross-platform Compatibility**: `cross-env` for environment variables.
- **Automated Client/Vendor Creation**: License form automatically creates client and vendor records if new.
- **Data Validation**: Robust validation for fields (e.g., GST Number, exchange rates).
- **Dynamic API URL Detection**: Uses `window.location.origin` for dynamic API URL detection.
- **Environment Variable Handling**: PHP `load_env.php` for securely loading environment variables from `.env` files.
- **UUID Support**: Database tables (e.g., `vendors`) are configured to support UUIDs for primary keys.
- **Automatic Invoice Numbering**: Implemented an auto-incrementing invoice number system (e.g., CYB0001) shared across sales and purchases, with intelligent numeric sorting.
- **File Uploads**: Added bill/invoice upload capability (PDF, JPG, PNG, DOC, DOCX up to 10MB) to license purchase forms with validation.

# External Dependencies

## Core Services
- **cPanel MySQL Database**: Primary database storage.
- **PHP 8.2+**: Backend runtime with PDO for database interaction.
- **PHP mail()**: Native email sending (works with cPanel mail server).

## Development & Build Tools
- **Vite**: Frontend build tool and development server.
- **TypeScript**: For static type checking on frontend.
- **ESLint**: Code linting.
- **Tailwind CSS**: Utility-first CSS framework.
- **Concurrently**: For running PHP and React servers simultaneously in development.

## Frontend Libraries (React)
- **React**: v18.3.1 - UI library.
- **React Router DOM**: v6.22.2 - Client-side routing.
- **Recharts**: v2.12.2 - Data visualization.
- **Lucide React**: v0.344.0 - Icon library.
- **date-fns**: v3.3.1 - Date manipulation.