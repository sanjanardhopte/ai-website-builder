# AI Builds My Website

A Laravel + MySQL web app that turns whatever a business owner already has (a name and city, links, notes, PDFs, photos) into an editable website that can be published at a public URL.

**Golden rule: the app never invents facts. If it is unsure, it asks the owner.**

- Demo video (5 min, two real businesses): `https://drive.google.com/file/d/1y2Mls9SN216TS6ZiZ5FTtAmWW2gBEvPS/view?usp=sharing`
- Design decisions, cuts and next steps: [DECISIONS.md](DECISIONS.md)

## How it works

```
Sources  ->  Facts (with evidence)  ->  Questions  ->  Sections  ->  Public page
```

1. **Intake.** The owner enters a business name, city, an optional Google Business link, website and social links, notes, and up to 10 PDF or image files. Every input is saved as a *source*.
2. **Read sources.** Links are fetched safely and parsed (title, description, phone and email links, JSON-LD, visible text). PDFs are converted to text. Sites that refuse automated access (Instagram, Facebook, Google Maps and similar) are marked `blocked` and the owner is asked to paste the details instead.
3. **Find facts.** Gemini proposes facts as structured JSON, each with an exact quotation from the source. The application then verifies every fact itself (see below).
4. **Review.** If a phone number, email or address is missing, or two sources disagree, the owner is asked. They can pick a value, type one, or choose "Don't show this". Everything else is confirmed automatically.
5. **Generate.** Gemini writes only the headline and About text. Menu, hours, services and contact details are copied directly from confirmed facts.
6. **Edit.** Each section can be edited and saved separately, rewritten in a different style (hero and About), or reset from the confirmed facts. A live preview sits beside the editor.
7. **Publish.** Publishing creates a slug and serves the site at `/s/{slug}`. Unpublishing returns a 404.

All data is stored in MySQL: `sites`, `sources`, `facts`, `questions`, `sections`.

## How the golden rule is enforced

| Risk | Defence |
|---|---|
| AI invents a fact while extracting | Each fact needs an exact quotation. Code checks the quotation exists in the source, that every number in the fact appears in the quotation, and that phone digits match. Anything unverifiable is discarded. |
| Missing phone, email or address | A question is created instead of guessing. |
| Sources disagree | The owner chooses between the values, each shown with its source. Different spellings of one phone number are not treated as a conflict. |
| A "city only" value pretending to be an address | Values with no street-level detail are re-filed as `location`, so the owner is still asked for a street address. |
| AI invents details in the website copy | The AI never sees or writes phone numbers, hours, prices or email. Sentences it writes that contain digits, links, currency signs or boasts such as "best" or "award-winning" are removed. |
| An article about several businesses | The extractor is told to keep only facts about the named business. |
| Prompt injection inside scraped text | Source text is treated as data in the prompt, and every output passes the verification above. |
| Server fetching internal addresses (SSRF) | Every URL, and every redirect, must resolve to a public IP address. |

## Tech stack

- Laravel 13, PHP (developed on 8.5), MySQL
- Gemini API via Laravel's HTTP client (structured JSON output), no SDK
- `smalot/pdfparser` for PDF text
- Blade templates, plain CSS, no frontend build step

## Setup

Requirements: PHP and Composer (versions required by Laravel 13), MySQL, a free Gemini API key from Google AI Studio. Node is not needed.

```bash
git clone https://github.com/sanjanardhopte/ai-website-builder.git
cd ai-website-builder
composer install
cp .env.example .env          # on Windows PowerShell: copy .env.example .env
php artisan key:generate
```

Create an empty MySQL database:

```sql
CREATE DATABASE ai_website_builder CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Edit `.env`:

```dotenv
DB_DATABASE=ai_website_builder
DB_USERNAME=root
DB_PASSWORD=your_mysql_password

GEMINI_API_KEY=your_key_here
GEMINI_MODEL=gemini-3.5-flash-lite
```

`GEMINI_MODEL` can be any Gemini model that supports structured output. Smaller "flash-lite" models answered in a few seconds during development.

Then:

```bash
php artisan migrate
php artisan serve
```

Open http://127.0.0.1:8000.

**File uploads:** PHP's default `upload_max_filesize` is 2 MB. To accept the 10 MB limit used by the form, raise `upload_max_filesize` to 20M and `post_max_size` to 25M in `php.ini`, and make sure `upload_tmp_dir` points to a writable folder.

**API keys:** `.env` is git-ignored. No key is stored in this repository.

## Public URL for demos

The demo used a free Cloudflare quick tunnel:

```bash
php artisan serve
cloudflared tunnel --url http://127.0.0.1:8000
```

The tunnel prints a temporary `https://....trycloudflare.com` address, so any link from the demo video is no longer live. `bootstrap/app.php` trusts the proxy so that forms work behind the tunnel.

## Main files

| Path | Purpose |
|---|---|
| `app/Services/SourceReader.php` | Safe link fetching, HTML parsing, PDF text, blocked-site handling |
| `app/Services/FactExtractor.php` | Gemini extraction and the evidence verification |
| `app/Services/QuestionBuilder.php` | Missing and conflicting details, answer handling |
| `app/Services/SiteGenerator.php` | Section building and the prose guard |
| `app/Services/GeminiClient.php` | Gemini request wrapper |
| `app/Http/Controllers/` | `SiteController`, `EditorController`, `PublicSiteController` |
| `resources/views/` | Intake, sources, review, editor and public site templates |
| `database/migrations/` | Schema for the five tables |

## Testing

Testing was manual. Test sites were run through every stage, including blocked links, a localhost URL, an invalid domain, conflicting and equal phone numbers in different formats, missing details, hidden fields, an HTML injection attempt in the business name, publishing and unpublishing, and a bad API key. The fact verifier and prose guard were also checked directly in `php artisan tinker` with accepted and rejected examples. There are no automated tests yet (see DECISIONS.md).

## Known limitations

- Web search and same-name business disambiguation are not implemented. The owner supplies the sources.
- Conflicting opening hours are not asked about.
- Photos are stored but not read.
- No accounts: anyone with a draft's private link can edit it.
