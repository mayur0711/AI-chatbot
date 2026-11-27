# Phase 08 — Website Chat Widget

## Objective
Build a polished, lightweight, reusable widget that can be embedded into the existing custom PHP website.

## Technology
TypeScript compiled to a production JavaScript bundle; CSS isolated with Shadow DOM. Do not require the website to use React, Vue, or Laravel.

## Design
- Floating bottom-right launcher by default.
- Premium, minimal, professional style.
- Header: approved logo/icon, “The Vision Tech Assistant”, short subtitle, minimize and close.
- Welcome message and suggested questions.
- Customer messages right; assistant messages left.
- Typing/loading indicator.
- Retry/error states.
- Input and send button.
- Feedback controls.
- Privacy notice.
- Responsive mobile layout.
- Accessible labels, focus handling, and keyboard navigation.

## Suggested welcome copy
“Hi! Welcome to The Vision Tech. I'm your virtual assistant. I can help you explore our services, understand our process, and get answers to common questions. How can I help you today?”

Suggested prompts:
- What services do you offer?
- I need a Shopify website.
- Tell me about your digital marketing services.
- How can I start a project?

## Tasks
1. Build launcher and open/close behavior.
2. Build chat panel and message components.
3. Connect public API.
4. Implement loading and retry states.
5. Implement visitor session persistence without storing sensitive data.
6. Implement history restoration.
7. Implement streaming only if backend/API design supports it reliably; otherwise use normal responses.
8. Add configurable colors, position, dimensions, welcome text, and suggested prompts.
9. Lazy-load assets and minimize bundle size.
10. Provide a single script embed.
11. Test on the actual custom PHP site and common mobile/desktop sizes.

## Embed target
`<script src="https://chatwidget.thevisiontech.com/widget.js" data-chatbot-id="PUBLIC_CHATBOT_ID" async></script>`

The chatbot ID is a public identifier, not a secret. Do not put API keys, private tokens, or admin credentials in HTML.

## Acceptance criteria
- Widget works on existing PHP pages without converting the website.
- Widget CSS does not leak into or inherit unwanted site styles.
- Widget is responsive and keyboard accessible.
- Session resumes appropriately.
- Widget does not materially block page rendering.
