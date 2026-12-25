# Art concept: Filament Document Signing

- **Job:** sends a PDF from a Filament record to signers and gives back the stamped PDF with an audit certificate.
- **Concept family:** object + marked-up document. The yellow "Sign here" tab that sticks out of every paper
  contract points at a signature line on the plugin's real output: the demo contract page (with its real footer
  stamp "Signed electronically · Reference MRH9-D0G5-AAVD · Page 1 of 1") and a crop of its real signature
  certificate (Jane Fixture, typed). Demo data, labelled on the page itself ("Fixture document… Not a real agreement").
- **Icon:** the "×" and the line every contract has, signed past the line. Pen blue tile, white ×/line, yellow signature.
- **Type:** Newsreader (OFL, Google Fonts) for display and text; IBM Plex Mono (OFL) only for the maker's mark.
- **Palette:** desk #DCE2E9, ink #13161A, pen blue #1F3FD1, sign-here yellow #F5E94A. Solid fills only. Brown scan 0.
- **Human touch:** the yellow tab, both sheets tilted against each other, a signature that overshoots its line.
- **Rebuild:** `zsh art/src/render.sh` (set PLAYWRIGHT_CORE to any playwright-core install).
