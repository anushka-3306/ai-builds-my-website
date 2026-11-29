# SiteCraft AI — AI Builds My Website

**Turn business information into a professionally designed website using AI.**

SiteCraft AI is an AI-powered website generation platform that helps businesses transform their existing information into structured, responsive websites. Instead of starting from a blank template, business owners can provide their business details, upload documents, share website links and use AI-assisted research to build a website grounded in their actual business information.

The platform combines business information extraction, AI-powered content generation, factual verification, image extraction and website publishing into one workflow.

---

## Table of Contents

- [Overview](#overview)
- [Key Features](#key-features)
- [How It Works](#how-it-works)
- [System Architecture](#system-architecture)
- [Technology Stack](#technology-stack)
- [Project Structure](#project-structure)
- [Getting Started](#getting-started)
- [Environment Configuration](#environment-configuration)
- [Application Workflow](#application-workflow)
- [Factual Accuracy and Trust](#factual-accuracy-and-trust)
- [Website Publishing](#website-publishing)
- [API Overview](#api-overview)
- [Testing](#testing)
- [Security Considerations](#security-considerations)
- [Limitations](#limitations)
- [Future Enhancements](#future-enhancements)

---

## Overview

Traditional website development requires businesses to gather content, organize information, select images, write website copy and coordinate design and development.

SiteCraft AI simplifies this process through an AI-assisted workflow.

A business owner can:

1. Create a business profile.
2. Upload documents or provide existing website URLs.
3. Extract business information and images from the provided sources.
4. Use AI-assisted research and fact extraction.
5. Review and verify extracted business facts.
6. Generate a complete website with structured sections.
7. Preview and refine the generated website.
8. Publish the approved website through a public URL.

**Core principle:** AI-generated websites should represent the actual business, not an imagined version of it. SiteCraft AI therefore incorporates source-backed information and factual validation into its generation workflow.

---

## Key Features

### 1. Business Profile Management

- Create and manage business profiles.
- Store business name, category, location and description.
- Maintain business-specific information.
- Keep business data associated with authenticated users.

### 2. Multi-Source Business Information Extraction

Build a business knowledge base using different information sources.

**Supported inputs:**
- PDF documents
- DOC and DOCX documents
- TXT files
- Existing website URLs

The platform extracts text from uploaded documents and webpages, making the information available for downstream AI processing.

### 3. Website Content and Image Extraction

SiteCraft AI extracts more than just text from existing business websites.

**Text extraction**
- Retrieves webpage content.
- Processes and stores extracted text.
- Makes source information available for fact extraction.

**Image extraction**
- Extracts Open Graph and Twitter images.
- Identifies images from HTML image elements and responsive image sources.
- Resolves relative image URLs.
- Captures image metadata, including alternative text, dimensions and surrounding webpage context.
- Filters unsuitable image formats and very small images.

Extracted images can subsequently be considered during website generation.

### 4. AI-Assisted Business Research

The platform includes a business research workflow to gather and organize additional business information using AI-assisted processing.

Research output can contribute to the business knowledge base and subsequent website creation, subject to the application's source and verification workflow.

### 5. Intelligent Fact Extraction

The AI extraction pipeline identifies structured business information from the supplied sources.

Extracted information is classified into categories:

| Classification | Meaning |
|---|---|
| `source_supported` | Information supported by the provided source |
| `illustrative` | Illustrative content that should not be treated as an established business fact |
| `needs_confirmation` | Information requiring business-owner confirmation |

Business relevance is also considered so that unrelated webpage content does not automatically become part of the business profile.

### 6. AI-Powered Website Generation

Generate structured websites using verified business information.

The generation workflow includes:

- Business-aware generation prompts.
- Structured website sections.
- Category-aware content generation.
- Design configuration.
- Contextual image selection.
- Website-wide factual validation.
- Generation version tracking.

The platform also supports regenerating website content using natural-language instructions.

### 7. Website Preview and Editing

- Preview generated websites.
- Maintain multiple website generations.
- Edit individual website sections.
- Regenerate content using instructions.
- Preserve previous generations when creating new versions.
- Review factual validation results.

### 8. Website Publishing

Approved websites can be published through a public URL.

The publishing workflow includes:

- Publishing a selected website generation.
- Assigning a unique website slug.
- Serving the published HTML through a public route.
- Updating the published generation.
- Unpublishing a website.

Publishing is restricted to generations that satisfy the rendering and factual approval requirements.

---

## How It Works

```text
          BUSINESS PROFILE
                 |
                 v
       INFORMATION COLLECTION
                 |
       +---------+----------+
       |         |          |
       v         v          v
    Documents  Website    AI-Assisted
    Uploads     URLs      Research
       |         |          |
       +---------+----------+
                 |
                 v
       CONTENT & IMAGE EXTRACTION
                 |
                 v
          FACT EXTRACTION
                 |
                 v
       BUSINESS RELEVANCE FILTER
                 |
                 v
       FACTUAL CLASSIFICATION
                 |
                 v
        OWNER REVIEW & APPROVAL
                 |
                 v
        AI WEBSITE GENERATION
                 |
                 v
       WEBSITE-WIDE VALIDATION
                 |
                 v
         PREVIEW & REFINEMENT
                 |
                 v
        APPROVED WEBSITE
                 |
                 v
             PUBLISH
                 |
                 v
           PUBLIC WEBSITE
```

---

## System Architecture

SiteCraft AI follows a client-server architecture.

| Layer | Responsibility |
|---|---|
| Frontend | Business dashboard, source management, website generation, preview and publishing |
| Backend API | Authentication, business management, extraction, generation and publishing workflows |
| AI Services | Business research, structured fact extraction and website content generation |
| Database | Persistent storage of business data, sources, facts, generations, sections and publishing records |
| Public Website Layer | Serves published website HTML through public URLs |

### Architecture Overview

```text
                  VUE.JS FRONTEND
                        |
                        | REST API
                        v
                 LARAVEL BACKEND
                        |
          +-------------+-------------+
          |             |             |
          v             v             v
     AUTHENTICATION  BUSINESS      WEBSITE
       & USERS       MANAGEMENT   GENERATION
          |             |             |
          |             v             v
          |         SOURCE         GEMINI AI
          |        EXTRACTION          |
          |             |              |
          |             v              v
          |         FACT          VALIDATION
          |       EXTRACTION           |
          |             |              |
          +-------------+--------------+
                        |
                        v
                    MYSQL DB
                        |
                        v
                WEBSITE PUBLISHING
                        |
                        v
                  PUBLIC ROUTES
```

---

## Technology Stack

| Category | Technologies |
|---|---|
| Frontend | Vue.js, Vite, JavaScript |
| Styling | Tailwind CSS |
| Backend | PHP, Laravel |
| Database | MySQL |
| AI Integration | Google Gemini API |
| Authentication | Laravel Sanctum |
| Document Processing | PDF parsing and document text extraction |
| Web Extraction | Laravel HTTP Client, DOMDocument |
| Backend Testing | PHPUnit / Laravel Testing |
| Version Control | Git and GitHub |

---

## Project Structure

```text
ai-builds-my-website/
│
├── backend/
│   ├── app/
│   │   ├── Http/
│   │   │   └── Controllers/
│   │   │       └── Api/
│   │   │           ├── BusinessResearchController.php
│   │   │           ├── BusinessSourceController.php
│   │   │           ├── WebsiteGenerationController.php
│   │   │           └── WebsitePublishingController.php
│   │   │
│   │   ├── Models/
│   │   └── Services/
│   │       ├── BusinessResearchService.php
│   │       ├── GeminiService.php
│   │       ├── SourceTextExtractor.php
│   │       ├── WebpageTextExtractor.php
│   │       ├── WebsiteGenerationService.php
│   │       └── WebsiteHtmlRenderer.php
│   │
│   ├── config/
│   ├── database/
│   │   └── migrations/
│   ├── routes/
│   ├── tests/
│   ├── composer.json
│   └── .env.example
│
├── frontend/
│   ├── src/
│   │   ├── components/
│   │   ├── views/
│   │   └── ...
│   ├── public/
│   ├── vite.config.js
│   └── package.json
│
└── README.md
```

---

## Getting Started

### Prerequisites

Ensure the following tools are installed:

- PHP 8.3 or later
- Composer
- MySQL 8 or later
- Node.js and npm
- Git
- A Google Gemini API key

### 1. Clone the Repository

```bash
git clone https://github.com/anushka-3306/ai-builds-my-website.git

cd ai-builds-my-website
```

### 2. Backend Setup

Navigate to the backend directory:

```bash
cd backend
```

Install PHP dependencies:

```bash
composer install
```

Create the environment file:

```bash
cp .env.example .env
```

Generate the Laravel application key:

```bash
php artisan key:generate
```

Configure the database and AI credentials in `.env`.

Create the MySQL database:

```sql
CREATE DATABASE ai_website_builder;
```

Run database migrations:

```bash
php artisan migrate
```

Start the Laravel development server:

```bash
php artisan serve
```

The backend API will be available at:

`http://127.0.0.1:8000`

### 3. Frontend Setup

Open another terminal:

```bash
cd frontend
```

Install dependencies:

```bash
npm install
```

Create a `.env.local` file:

```env
VITE_API_URL=http://127.0.0.1:8000/api
VITE_PUBLIC_SITE_BASE_URL=http://127.0.0.1:8000
```

Start the frontend development server:

```bash
npm run dev
```

The frontend will be available at:

`http://localhost:5173`

---

## Environment Configuration

### Backend `.env`

Configure the following values in `backend/.env`:

```env
APP_NAME="SiteCraft AI"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ai_website_builder
DB_USERNAME=root
DB_PASSWORD=

GEMINI_API_KEY=your_gemini_api_key
```

Retain any additional variables required by the supplied `.env.example`.

### Frontend `.env.local`

```env
VITE_API_URL=http://127.0.0.1:8000/api
VITE_PUBLIC_SITE_BASE_URL=http://127.0.0.1:8000
```

**Important:** Never commit `.env`, `.env.local` or API credentials to version control.

---

## Application Workflow

### Step 1: Register and Create a Business

Users authenticate and create a business profile containing the available business information.

### Step 2: Add Business Sources

Upload documents or provide existing business website URLs.

The backend extracts and stores the source content.

### Step 3: Extract Business Information

The AI pipeline processes the available source content and extracts structured business facts.

Irrelevant information is filtered, and extracted facts are classified according to their verification requirements.

### Step 4: Review Extracted Facts

Business owners can inspect extracted information and verify eligible source-supported facts.

Information requiring confirmation remains subject to review.

### Step 5: Generate a Website

The generation service combines the approved business information with design and content-generation instructions.

The generated website contains structured sections and a design configuration.

### Step 6: Preview and Refine

The website is rendered for preview. Owners can edit or regenerate sections and create new website versions.

### Step 7: Publish

Once the generation satisfies the publishing requirements, the owner can publish it using the assigned public URL.

---

## Factual Accuracy and Trust

A central design consideration in SiteCraft AI is avoiding fabricated business information.

AI-generated content can sound convincing even when the underlying information is unsupported. The platform therefore incorporates several safeguards.

**Source-backed information**

Business facts are extracted from supplied sources rather than assumed to be true.

**Business relevance filtering**

Information unrelated to the business is excluded from the customer-facing fact extraction workflow.

**Fact classification**

Extracted information is classified into source-supported, illustrative and needs-confirmation categories.

**Owner verification**

Only eligible source-supported facts can be verified through the fact-review workflow.

**Website-wide validation**

Generated content is checked against the available verified business facts.

**Publishing safeguards**

A generation requiring factual review cannot be published merely because its HTML preview exists. The publishing workflow checks both rendering status and factual validation status.

The goal is to make website generation more reliable while keeping business owners involved in decisions that require confirmation.

---

## Website Publishing

Published websites are served through the Laravel backend.

The publishing workflow associates a published website record with a selected website generation and a unique slug.

Example local URL:

```text
http://127.0.0.1:8000/sites/your-business-slug
```

The public route serves the generated HTML without requiring dashboard authentication.

Unpublishing changes the website's publishing status, preventing it from being served as an active published website.

For demonstrations, temporary public access can be configured using a tunnelling service. Temporary development tunnels are not a substitute for production hosting.

---

## API Overview

The backend exposes authenticated REST API endpoints for the primary application workflows.

| Method | Endpoint | Purpose |
|---|---|---|
| POST | `/api/register` | Register a user |
| POST | `/api/login` | Authenticate a user |
| POST | `/api/logout` | Log out |
| GET | `/api/user` | Retrieve authenticated user |
| GET / POST | `/api/businesses` | List or create businesses |
| POST | `/api/businesses/{businessId}/sources` | Add a business source |
| POST | `/api/businesses/{businessId}/sources/{sourceId}/extract-images` | Extract website images |
| POST | `/api/businesses/{businessId}/generate` | Generate a website |
| POST | `/api/businesses/{businessId}/generations/{generationId}/publish` | Publish a generation |
| DELETE | `/api/businesses/{businessId}/publish` | Unpublish a website |
| GET | `/api/businesses/{businessId}/published` | Retrieve publishing status |

Additional endpoints support fact extraction, fact review, editing and regeneration.

Authenticated business operations are scoped to the owning user.

---

## Testing

The backend includes automated unit and feature tests covering important application workflows.

Run the backend test suite:

```bash
cd backend

php artisan test
```

Build the frontend for production:

```bash
cd frontend

npm run build
```

The tests cover areas including:

- Website content validation.
- Website generation.
- Website rendering.
- Publishing prerequisites.
- Section editing and version preservation.
- API authorization.
- Preview generation for websites requiring review.

---

## Security Considerations

SiteCraft AI incorporates several application-level security measures:

- Authentication through Laravel Sanctum.
- Owner-scoped business access.
- Validation of uploaded files and source URLs.
- Restrictions on unsupported URL schemes and private-network destinations during webpage extraction.
- HTML escaping and image URL validation during website rendering.
- Publishing restricted to eligible website generations.
- Environment-based management of API credentials.

For production deployment, additional hardening is necessary, including infrastructure-level network restrictions, rate limiting, secure file storage, monitoring and production-grade hosting configuration.

---

## Limitations

- AI-generated content depends on the quality and completeness of available business information.
- Some extracted facts require manual business-owner confirmation.
- Image matching relies on available image metadata and contextual information; it does not guarantee visual relevance.
- Some websites restrict automated content extraction.
- Public availability depends on the configured hosting environment.
- Temporary development tunnels may change URLs and are not intended for production use.

---

## Future Enhancements

Potential improvements include:

- Custom domain integration.
- Production deployment and managed hosting.
- Advanced visual website editing.
- More website themes and design systems.
- Improved semantic and visual image matching.
- Additional document and data-source integrations.
- SEO analysis and optimization.
- Website analytics and visitor insights.
- Expanded automated content verification.
- More granular website version management.

---

## Project Information

**Project:** SiteCraft AI — AI Builds My Website

**Organization:** Websites.co.in / InstaWeb Labs Private Limited

**Repository:** [GitHub Repository](https://github.com/anushka-3306/ai-builds-my-website)

**Developer:** Anushka Suvarna

---

*Built to make professional website creation simpler, faster and more accessible for businesses.*
