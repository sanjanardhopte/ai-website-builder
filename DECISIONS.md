# Decisions

Key choices, what I cut, and what I would do next.

## A note on how this was built

I used an AI assistant (Claude) while developing this project. I made the design decisions below, ran and tested every stage myself, and fixed the bugs that testing found. Two examples: a regression where a mistaken edit disabled the website-copy guard (found when my manual checks returned the wrong result), and conflicting phone numbers that the extractor first dropped silently.

## Key choices

### 1. Facts first, then the website
The AI never writes a site straight from messy sources. The pipeline is **sources, extracted facts, owner confirmation, website**. The facts table is the single source of truth, and each fact keeps a link to the source it came from.
*Why:* it makes "never invent facts" something the code can enforce, not just something the prompt asks for.

### 2. The AI proposes, code verifies
Gemini must return an exact quotation for every fact. The application checks that the quotation exists in the source, that every number in the fact appears in the quotation, and that phone digits match. Anything unverifiable is discarded.
*Why:* a prompt is a request, not a guarantee. This check catches invented values even when the model ignores its instructions.
*Tradeoff:* verification proves a fact is real, not that it is the right *kind* of fact. "Mumbai, Maharashtra" passed the check as an address, so I added a rule that re-files street-less values as `location` and keeps asking for a street address.

### 3. The AI writes as little as possible
Gemini writes only the headline and About text. Menu, prices, hours, services and contact details are copied from confirmed facts by code, and the AI never sees phone, email, address, hours or prices. Any sentence the AI writes that contains a digit, link, currency sign or a claim such as "best", "since" or "award-winning" is removed.
*Tradeoff:* the guard cannot catch every subtle invention (for example an adjective the facts never supported). The copy stays plain on purpose.

### 4. Ask instead of guess
Phone, email and address must have exactly one value, so the app asks when there are none or several. Different spellings of one phone number (for example `98765 43210` and `+91 98765-43210`) count as one value. The owner can pick, type their own, or choose "Don't show this". Typed values are validated.
*Why:* a business website with a wrong phone number is worse than one without it.

### 5. Blocked sites are respected
Instagram, Facebook, LinkedIn, X, TikTok and Google Maps pages are not scraped. They are marked `blocked`, with a message asking the owner to paste the details, and the owner can add them later with "Add more details".
*Why:* getting around blocking is fragile and breaks site rules. Asking the owner is honest and reliable.

### 6. Safe fetching
Owners type the links, so the server could be tricked into fetching internal addresses (SSRF). Every URL, and every redirect, must be http or https and resolve to a public IP. Fetches have timeouts, and the page size is capped.

### 7. No login: private draft links
Each site gets a 40-character random token, used in the draft URL. Published sites are served at `/s/{slug}` with no token.
*Tradeoff:* anyone with a draft link can edit that draft. Accounts are in "what's next".

### 8. Owner statements are trusted
If the owner writes "number one cafe in Mumbai", it is stored as their own claim and shown in the highlights, but the AI-written headline and About text must not repeat it. The editor lets owners type anything they like in their own sections.
*Why:* the owner is the authority on their own business. The rule is that the AI must not invent facts, not that the owner is audited.

### 9. Synchronous processing
Reading sources, extracting facts and generating copy run inside the web request. Each step takes seconds with a small Gemini model.
*Why:* it keeps the demo easy to run with no worker process. Queues are in "what's next".

### 10. Section-level editing
Each section saves and resets on its own, with confirmation messages inside the section, a live preview, and a warning about unsaved edits. Edited contact details also update the facts table so regenerating later cannot bring back an old phone number.

### 11. Gemini over REST, model in config
The Gemini call uses Laravel's HTTP client with structured JSON output and a model name read from `.env`, so a model can be swapped without code changes. A large model took about 80 seconds per call, while a flash-lite model answered in 2 to 15 seconds, so I switched.

## What I cut

- **Web search and same-name business disambiguation.** The assignment asks for web search and for handling several businesses with the same name. The app currently only uses sources the owner supplies, so a same-name business cannot leak into a site. But it also cannot find a business from its name alone. A real example is Britannia & Co. (a Mumbai Parsi cafe) versus Britannia Industries (the biscuit maker), where an automatic search could easily pick the wrong one. Cut for time.
- **Conflict questions for opening hours.** Only phone, email and address are checked for conflicts. If two sources give different hours, the app uses the source with the most hours.
- **Reading photos.** Photos are accepted and stored, then marked `skipped`.
- **User accounts and permissions.**
- **Background queues.**
- **Themes and templates.** There is one design.
- **Menu categories.** Items are listed flat, because categories were not stored as facts.
- **Per-fact review screen.** Wrong facts cannot be rejected one by one. The owner can only fix them in the editor.
- **Automated tests.** Testing was manual (see README).

## Known limitations

- A fact about the wrong business can pass verification if its quotation really exists in the source. The extractor is told to keep only the named business, and a leaked phone number would show up as a conflict question, but other leaked facts would not be caught.
- When facts come from several sources, lists such as menu, hours and services use the source with the most items, to avoid mixing two phrasings of the same list.
- "Write it again from scratch" replaces all edited sections.
- Free-tier Gemini can rate-limit (HTTP 429). The app retries twice and then shows the error.

## What I would do next

1. **"Find my business" step:** name and city go to Gemini with Google Search grounding, the owner picks the right candidate from a list, and its website becomes a source.
2. **Accounts**, with draft ownership.
3. **Photo reading** with a vision model, with the same quote-and-verify rule applied to what is read.
4. **A second AI pass** that checks each written sentence against the facts and drops any it cannot support.
5. **Queued jobs** with progress for slow sources.
6. **Conflict questions for hours**, and per-fact reject controls.
7. **Automated tests** for the verifier, the prose guard and the question builder, plus themes and menu categories.
