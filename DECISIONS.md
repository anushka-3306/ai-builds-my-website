# Engineering Decisions — SiteCraft AI

## 1. Project Overview

SiteCraft AI is an AI-powered website generation platform that transforms business information into functional, editable and publishable websites.

The system allows users to create business profiles, provide information through website URLs and uploaded documents, extract and verify business facts, generate website content using AI, preview different website versions and publish approved websites through public URLs.

The following sections document the major architectural, technical and product decisions made during development.

---

## 2. Technology Stack

### Backend — Laravel and PHP

**Decision:** Use Laravel as the backend framework.

**Reasoning:**
- Laravel provides a structured MVC architecture.
- Eloquent ORM simplifies database operations and relationships.
- Built-in authentication and middleware support secure API development.
- Laravel's validation, storage and routing facilities simplify source management and file uploads.
- Its service-oriented structure allows AI-related functionality to remain separate from controllers.

### Database — MySQL

**Decision:** Use MySQL for persistent application data.

**Reasoning:**
- The application contains relational entities such as users, businesses, sources, extracted facts, website generations and publication records.
- Relational constraints and transactions help maintain data consistency.
- JSON columns support flexible information such as extracted metadata, design configurations and generated section content.

### Frontend — Vue.js

**Decision:** Use Vue.js for the user interface.

**Reasoning:**
- Component-based development allows dashboards and business workspace sections to remain modular.
- Reactive state management makes it easier to update generated website previews, business information and publication status.
- Vue integrates well with API-driven Laravel applications.

### AI Integration — Gemini API

**Decision:** Use an external generative AI model through an API for fact extraction and website generation.

**Reasoning:**
- A language model can interpret unstructured business information and convert it into structured facts.
- The same capability can generate website content and section structures from verified business information.
- Keeping the AI integration inside backend services avoids exposing API credentials to the frontend.

---

## 3. Business Source Ingestion

**Decision:** Support both website URL ingestion and document uploads.

**Reasoning:**

Businesses may already have information available in different formats. Requiring users to manually enter all their business details would create unnecessary friction.

The platform therefore supports:
- Website URLs.
- PDF documents.
- TXT files.
- DOC and DOCX documents.

Extracted text is stored against its corresponding business source so that it can be used during fact extraction and subsequent website generation.

For website sources, webpage content is extracted using HTML parsing. Image extraction is handled separately so that textual information and image metadata can be processed independently.

**Trade-off:** Webpage extraction depends on publicly accessible pages and the HTML structure of the source website. JavaScript-rendered or heavily protected pages may not expose all their content to the extractor.

---

## 4. Fact Extraction and Verification

**Decision:** Separate fact extraction from fact verification.

A language model can identify useful information from business sources, but generated information should not automatically become trusted business information.

The system classifies extracted facts into three categories:

- `source_supported`
- `illustrative`
- `needs_confirmation`

It also evaluates whether a fact is relevant to the business.

Only business-relevant extracted facts are retained for the fact review workflow.

### Verification approach

**Decision:** Require business-owner verification before extracted facts can be used as trusted website-generation inputs.

**Reasoning:**
- A fact appearing in a source does not automatically make it appropriate for a customer-facing website.
- Internal policies, employment information and unrelated website content should not become marketing claims.
- Owner verification provides an additional review stage before information is used for generation.

The system records verification information and maintains audit logs for relevant review actions.

**Important distinction:** Source support and business relevance are separate checks. A statement can appear in a source but still be irrelevant to the website being generated.

---

## 5. Factual Accuracy and Hallucination Prevention

**Decision:** Adopt a source-grounded generation approach instead of allowing the AI model to freely invent business information.

The website generation service retrieves verified, source-supported facts and uses an allowlist of permitted fact categories.

The generation prompt instructs the model to:
- Use the supplied verified business information.
- Avoid inventing addresses, contact information, prices, opening hours, awards or other business claims.
- Avoid treating illustrative information as verified information.
- Omit unsupported details or flag them for confirmation.
- Generate content appropriate to the business category.

### Validation

Generated content is checked against the available verified facts.

The application also maintains validation information for generated website sections, allowing unsupported content to be identified and reviewed before publication.

**Reasoning:** A visually attractive website is not sufficient if it contains incorrect business information. Factual reliability is treated as a core product requirement.

**Trade-off:** Strict validation may result in incomplete sections or additional owner review. This is preferable to silently publishing unsupported claims.

---

## 6. Website Image Extraction and Selection

**Decision:** Extract images from the business's own supplied website sources rather than generating or inventing image URLs.

The image extraction service identifies images from:
- Open Graph metadata.
- Twitter image metadata.
- Image source elements.
- Lazy-loaded image attributes.
- Responsive image source sets.

The extracted image metadata includes:
- Image URL.
- Alternative text.
- Source page.
- Image dimensions, when available.
- Surrounding contextual information such as headings and nearby text.

### Image matching

**Decision:** Use contextual text matching to associate extracted images with generated website sections and product items.

The matching process considers:
- Product or service names.
- Image filenames.
- Alternative text.
- Nearby page headings and text.
- Image context metadata.

The system attempts to avoid irrelevant assets such as logos, icons and header/footer graphics when matching product imagery.

Only image URLs originating from the extracted image collection are accepted during image validation.

**Reasoning:** Using genuine business imagery makes generated websites more representative of the actual business and reduces reliance on generic stock images.

**Trade-off:** Image selection is based on metadata and textual context rather than full visual understanding. Consequently, a semantically plausible match may not always be visually correct and should be reviewed.

---

## 7. Structured Website Generation

**Decision:** Generate websites as structured sections rather than treating the entire website as one unstructured HTML response.

The AI model produces structured website content and design configuration.

The application stores generated sections separately, allowing individual sections to be reviewed and managed.

**Reasoning:**
- Individual sections can be edited or regenerated without treating the entire website as one indivisible block.
- Section-level validation information can be maintained.
- The renderer can consistently convert structured content into HTML.
- Generated content can be persisted and associated with a specific website generation version.

The website renderer is kept separate from the AI generation service. This separates content generation from HTML rendering and publication.

---

## 8. Website Versioning

**Decision:** Preserve website generations as separate versions.

Each generation is associated with a business and has its own version number, status, design configuration and generated content.

**Reasoning:**
- Users can maintain multiple website generations.
- Previous generations remain available for review.
- Publication can be associated with a specific approved generation.
- A new generation should not automatically replace the currently published version.

The publishing interface checks whether the selected generation is the version currently published, rather than relying only on the overall publication status of the business.

---

## 9. Website Publishing

**Decision:** Store generated website HTML and expose approved websites through a public URL.

The publishing workflow:
1. Checks whether the selected generation is eligible for publication.
2. Checks the validation status of its sections.
3. Renders the approved website.
4. Creates or updates the publication record.
5. Associates the published website with the selected generation.
6. Makes the website accessible through a public route using its unique slug.

**Reasoning:**
- Users should be able to share their generated websites without manually deploying each website.
- Separating publication records from generation records allows a business to retain multiple generations while publishing one selected version.
- A stable slug allows a published website to be updated through the same public link.

### Development deployment approach

During development and demonstration, Cloudflare Quick Tunnels expose the locally running Laravel and Vite development servers through temporary public URLs.

**Trade-off:** Quick Tunnel URLs are temporary and are not intended as a production hosting solution. A production deployment would require stable hosting, domain configuration, HTTPS, deployment automation and appropriate operational security.

---

## 10. Authentication and Data Isolation

**Decision:** Use Laravel Sanctum for API authentication and enforce business ownership checks.

Authenticated users can access and manage only their own businesses and associated resources.

**Reasoning:**
- Business information may contain sensitive operational and contact details.
- Authentication alone is insufficient; ownership checks are also required at the resource level.
- Owner-scoped database queries help prevent users from accessing another user's business records.

API credentials and AI API keys are maintained in backend environment configuration rather than exposed in frontend code.

---

## 11. Persistence and Auditability

**Decision:** Persist business data and website-generation information in MySQL.

The database maintains records for:
- Users.
- Businesses.
- Business sources.
- Extracted facts.
- Website generations.
- Website sections.
- Published websites.
- Audit logs.

**Reasoning:**
- Users should be able to return to their work without repeating the ingestion and generation process.
- Website versions should remain associated with their source business.
- Publication status and generation history should be recoverable.
- Audit logs provide visibility into relevant verification actions.

Flexible JSON fields are used for information such as extracted image metadata, design configuration and section content.

---

## 12. Error Handling and External Dependencies

**Decision:** Handle AI and external website extraction failures separately from normal application operations.

External dependencies such as AI APIs and third-party websites may fail, return incomplete content or become temporarily unavailable.

The application therefore uses service-level error handling and stores generation status and error information.

**Reasoning:**
- A failed generation should not be treated as a successful website.
- Source extraction errors should be visible to the user.
- Existing business data and previous generations should remain available when a new operation fails.

---

## 13. Current Limitations

The current implementation focuses on demonstrating the complete business-to-website workflow. The following areas can be improved further:

1. **Advanced website extraction:** Support JavaScript-rendered websites and more complex page structures.
2. **Image intelligence:** Introduce visual image understanding to improve image-to-product matching.
3. **Production publishing:** Replace temporary development tunnels with permanent hosting and custom-domain support.
4. **Website editing:** Expand section-level editing and regeneration capabilities.
5. **Security hardening:** Strengthen URL ingestion against DNS rebinding, redirect-based SSRF and other network-level threats.
6. **Automated testing:** Expand integration and end-to-end testing across the complete source-to-publication workflow.
7. **AI evaluation:** Introduce systematic evaluation of factual accuracy, content quality and image relevance across different business categories.
8. **Scalability:** Introduce background jobs for long-running extraction and generation operations.

---

## 14. Scope Decisions — What We Cut and Why

During development, we prioritised completing the core business-to-website workflow within the available time. Some features were deliberately kept outside the initial implementation.

| Feature or approach | Decision | Reason |
|---|---|---|
| Permanent hosting and custom domains | Deferred | The current implementation uses Cloudflare Quick Tunnels for demonstrating public access. Production hosting requires additional infrastructure. |
| Fully automated website fact approval | Not implemented | Business owners should review and verify extracted information rather than automatically trusting AI-generated facts. |
| AI-generated or stock imagery | Excluded from the current image workflow | We prioritised using genuine images extracted from the business's supplied sources. |
| Full visual image understanding | Deferred | Current image matching uses metadata and surrounding textual context. Visual similarity analysis would require additional processing. |
| JavaScript-rendered website scraping | Deferred | The current extraction approach focuses on accessible HTML pages. |
| Custom-domain management | Deferred | A stable domain and DNS configuration are outside the current demonstration scope. |
| Complex drag-and-drop website editing | Deferred | The initial focus is on structured website generation, section-level content management and regeneration. |
| Production-scale background processing | Deferred | The current implementation focuses on demonstrating the complete workflow rather than large-scale asynchronous processing. |

These decisions were made to prioritise source-grounded generation, fact verification, structured website creation and publication over additional features that would increase implementation complexity.

---

## 15. What's Next

The following improvements are prioritised for future development.

### High priority
1. Deploy the application on permanent production infrastructure.
2. Implement stable public URLs and custom-domain support.
3. Strengthen URL ingestion security, including DNS rebinding and redirect-based SSRF protection.
4. Expand automated integration and end-to-end testing.
5. Improve section-level editing and regeneration.

### Medium priority
6. Introduce visual image understanding for more accurate image-to-product matching.
7. Support JavaScript-rendered business websites.
8. Introduce background jobs for long-running extraction and generation tasks.
9. Improve AI evaluation for factual accuracy and generated website quality.

### Long-term improvements
10. Introduce more advanced website design customisation.
11. Support additional business document and data formats.
12. Improve scalability, monitoring and operational reliability.

---

## 16. Final Design Principle

**Generate websites from verified business information, not from assumptions.**

SiteCraft AI brings together source ingestion, AI-assisted fact extraction, owner verification, contextual image selection, structured website generation and public publishing.

The objective is to make website creation accessible to businesses while maintaining control over the accuracy and relevance of the information presented.