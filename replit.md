# PhyHunt Download

## Overview

This is a PHP-based web scraper application designed to extract YouTube video content from the PhyHunt educational platform (physics hunters). The application authenticates users via their mobile number and password, then scrapes course content from specified URLs to extract video IDs organized by course sections.

## System Architecture

### Backend Architecture
- **Language**: PHP
- **HTTP Client**: cURL for web scraping and authentication
- **Session Management**: Cookie-based authentication using temporary files
- **Request Handling**: Standard PHP POST request processing

### Authentication Flow
1. CSRF token extraction from login page
2. Form-based authentication using mobile number and password
3. Cookie-based session persistence for subsequent requests

## Key Components

### Authentication Module
- **Purpose**: Handles login to PyhHunt platform
- **Method**: Scrapes CSRF token and performs form-based login
- **Validation**: Checks for successful login by detecting dashboard-specific content

### Content Scraper
- **Purpose**: Extracts YouTube video IDs from course pages
- **Organization**: Groups videos by course sections
- **Target**: Processes user-specified URLs for content extraction

### Input Validation
- **Required Fields**: Mobile number, password, and target URL
- **Error Handling**: Provides user-friendly error messages in Bengali
- **Security**: Uses CSRF tokens for secure authentication

## Data Flow

1. **User Input**: User provides mobile number, password, and target course URL
2. **Authentication**: 
   - Fetch login page to extract CSRF token
   - Submit credentials with CSRF token
   - Validate login success
3. **Content Extraction**: 
   - Navigate to target URL using authenticated session
   - Parse HTML content to extract video information
   - Organize extracted data by course sections

## External Dependencies

### Third-Party Services
- **PyhHunt Platform**: External educational platform for authentication and content
- **YouTube**: Video hosting service (video IDs are extracted for YouTube content)

### PHP Extensions
- **cURL**: Required for HTTP requests and web scraping
- **Standard PHP Functions**: For file handling, string manipulation, and form processing

## Deployment Strategy

### Environment Requirements
- PHP-enabled web server
- cURL extension enabled
- Temporary directory access for cookie storage
- Web server with POST request support

### Security Considerations
- Temporary cookie files are used and should be properly cleaned up
- User credentials are processed server-side only
- CSRF protection is implemented for secure authentication

## User Preferences

Preferred communication style: Simple, everyday language.
UI Design: Professional icons instead of emoji icons, English language interface.

## Changelog

- July 04, 2025: Initial setup
- July 04, 2025: Updated UI to use professional SVG icons instead of emoji icons, converted all text from Bengali to English
- July 05, 2025: Removed "Download All Links" functionality as requested by user
- July 05, 2025: Updated app name to "PhyHunt Download" and subtitle to "Extract and organize course content from physics hunters"
- July 05, 2025: Improved UX by hiding input form when successful results are displayed (after Next button click)
- July 05, 2025: Added custom logo throughout the website (main header, favicon, mobile app icon)
- July 05, 2025: Removed background color and shadow from logo as requested by user
- July 05, 2025: Added social media links in footer (Gmail, GitHub, YouTube) with custom URLs provided by user
- July 05, 2025: Redesigned desktop layout with professional two-column design while preserving mobile layout
- July 05, 2025: Removed gradient colors and decorative card borders as requested by user
- July 05, 2025: Fixed mobile processing animation issue - updated JavaScript to properly handle both desktop and mobile forms, added missing spinner animation CSS, and corrected results container detection
- July 05, 2025: Added PWA (Progressive Web App) functionality with manifest.json, service worker for offline caching, and install prompt button
- July 05, 2025: Updated PWA install banner background to use gradient with reduced opacity for improved visual appeal
- July 05, 2025: Added blur effect to PWA install banner for modern frosted glass appearance
- July 05, 2025: Changed PWA install banner background color to #2d3447 (dark gray-blue)
- July 05, 2025: Fixed PWA banner covering content below by adding proper spacing when banner is visible
- July 05, 2025: Reduced PWA banner background opacity to 85% for more subtle translucent appearance
- July 05, 2025: Prevented PWA install banner from appearing on results page to avoid UI interference
- July 05, 2025: Updated progress indicator so step 1 is initially inactive rather than active
- July 05, 2025: Changed PWA install banner open button text color to #2d3447 for better visual consistency
- July 05, 2025: Added "Install for faster access" subtitle to PWA install banner below the app name
- July 05, 2025: Removed hover shadow effects from Next button and Back to Form buttons while keeping color and transform animations
- July 05, 2025: **Major PWA Session Management Fix**: Updated service worker to prioritize network requests for dynamic content, enhanced PHP backend with better cookie management and session validation, added client-side session expiration detection with user-friendly dialogs and cache clearing functionality