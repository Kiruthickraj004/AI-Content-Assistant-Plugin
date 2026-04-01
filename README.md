
# AI Content Assistant (AICA) for WordPress

An intelligent content orchestration tool that integrates Google Gemini AI directly into the WordPress administrative workflow. This plugin allows users to generate, edit, and programmatically publish structured blog content without leaving the dashboard.

## 🚀 Core Features

* **Native AI Integration:** Direct connection to the Google Gemini API for high-fidelity content generation.
* **Asynchronous Workflow:** Full AJAX-based interface for a seamless "Single Page Application" feel within WordPress.
* **Live Content Review:** Embedded TinyMCE (WordPress Classic Editor) instance allowing for real-time editing of AI-generated HTML.
* **One-Click Draft Engine:** Programmatic post creation using the `wp_insert_post` API, automatically mapping AI content to the WordPress database.
* **Secure Credential Management:** Encrypted-at-rest API key storage using the WordPress `Options` API.
* **Tone-Aware Generation:** Contextual prompt engineering supporting Professional, Casual, and SEO-optimized outputs.

## 🛠️ Technical Stack

* **Backend:** PHP 7.4+ / WordPress Core API
* **Frontend:** JavaScript (jQuery), CSS3, HTML5
* **AI Engine:** Google Gemini Pro (REST API)
* **Database:** MySQL (via WordPress Options and Posts tables)

## 📂 Architecture & Key Functions

The plugin follows a decoupled architecture, separating the UI from the processing logic.

### 1. The AJAX Handler (`aica_handle_ajax_request`)
Manages the server-side communication with Gemini. It implements:
* **Input Sanitization:** Using `sanitize_text_field`.
* **Remote Post:** Utilizing `wp_remote_post` for secure, non-blocking API calls.
* **Regex Post-Processing:** Cleaning AI Markdown and converting it to valid WordPress HTML.

### 2. The Persistence Layer (`aica_handle_create_draft`)
Demonstrates CRUD operations by:
* Converting generated HTML into a structured WordPress `post` object.
* Handling user capabilities (`manage_options`) to ensure security.

### 3. The UI Bridge
Uses the `wp_editor()` function to synchronize external API data with the WordPress TinyMCE visual interface.

## ⚙️ Installation & Setup

1.  Clone this repository into your `/wp-content/plugins/` directory.
2.  Activate the **AI Content Assistant** via the WordPress Plugins menu.
3.  Navigate to the **AI Assistant** tab in the sidebar.
4.  Enter your **Gemini API Key** in the settings card.
5.  Enter a topic, choose a tone, and click **Generate Content**.

## 🛡️ Security Best Practices Implemented

* **Non-Disclosure of Keys:** The API key is stored in the database and never exposed in the frontend source code.
* **Capability Checks:** All AJAX actions are wrapped in `current_user_can('manage_options')` to prevent unauthorized access.
* **Data Sanitization:** All user inputs and API outputs are sanitized before being rendered or stored.

---
