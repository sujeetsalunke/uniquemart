# Restore Pre-Redesign Snapshot (`2026-12-15`)

If you want to revert `website/` and `UI_UX_DESIGN_SYSTEM.md` back to the exact pre-redesign state, run:

```bash
cp planning/website/backups/pre-redesign-2026-12-15/app/page.tsx website/src/app/page.tsx
cp planning/website/backups/pre-redesign-2026-12-15/components/*.tsx website/src/components/
cp -R planning/website/backups/pre-redesign-2026-12-15/app/products website/src/app/
cp -R planning/website/backups/pre-redesign-2026-12-15/app/categories website/src/app/
cp -R planning/website/backups/pre-redesign-2026-12-15/app/budget website/src/app/
cp -R planning/website/backups/pre-redesign-2026-12-15/app/occasions website/src/app/
cp -R planning/website/backups/pre-redesign-2026-12-15/app/industries website/src/app/
cp -R planning/website/backups/pre-redesign-2026-12-15/app/search website/src/app/
cp planning/website/backups/pre-redesign-2026-12-15/UI_UX_DESIGN_SYSTEM.md planning/website/UI_UX_DESIGN_SYSTEM.md
```
