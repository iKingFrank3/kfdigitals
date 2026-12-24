// Tailwind build for the template engine (app/Templates/**).
// Palette colors are placeholder hex values here — the REAL palette is
// applied at render time via --c-* CSS variables on <body>, so one
// compiled stylesheet serves every palette.
/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    './app/Templates/Sections/**/*.php',
    './app/Services/TemplateRenderer.php',
  ],
  corePlugins: {
    // templates own their own reset-ish base below
    preflight: true,
  },
  theme: {
    extend: {
      colors: {
        cbg: '#ffffff',
        cink: '#111111',
        cprimary: '#2563eb',
        conp: '#ffffff',
        caccent: '#2563eb',
        csurface: '#f3f4f6',
        cmuted: '#6b7280',
      },
    },
  },
};
