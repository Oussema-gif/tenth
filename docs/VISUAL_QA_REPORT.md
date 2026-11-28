# Visual QA report

Headless Chromium captured the running app on 28 November 2026. The screenshot set used isolated sample tenants. Desktop captures used 1440 × 1000 and phone captures used 390 × 844.

- Public hero, dashboard, card designer, rewards, Arabic dark dashboard, mobile wallet, mobile scanner and platform console were captured. Review the [actual screenshots](../Documentation/images).
- The public page passed a horizontal overflow check at 360, 390, 768, 1024, 1440 and 1920 pixels in reduced-motion mode. Playwright verified switching to French and Arabic, including right-to-left document direction.
- Desktop inspection confirmed that the hero and local photography render, merchant program previews fit beside the editor, and ledger-backed charts display populated demo data.
- Phone captures confirm a bottom wallet nav and a visible manual scanner form. The keyboard-driven grading of supported workflows and real camera access remain open. The Arabic dashboard still includes English chart labels and ledger terms.
- Bundle compilation succeeded. Lighthouse, Core Web Vitals, Safari, Firefox, screen readers, full keyboard traversal and mid-range device motion performance remain unmeasured.
- The installer capture shows the live setup page of an archive extracted onto a fresh local directory. The marketplace image set uses nine real application captures.
