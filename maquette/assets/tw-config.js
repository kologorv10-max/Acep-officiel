/* ACEP Burkina — tokens de design (brandbook ACEP : vert pin, bleu turquoise, gris clair, anthracite ; typographie Poppins) */
tailwind.config = {
  theme: {
    extend: {
      fontFamily: { sans: ['Poppins', 'ui-sans-serif', 'system-ui', 'sans-serif'] },
      colors: {
        ink: '#1E2B28',                                   /* texte courant */
        muted: '#4B5B57',                                 /* texte secondaire (contraste AA sur blanc) */
        brand: { DEFAULT: '#02564A', deep: '#01403A', line: '#2C7166' }, /* vert pin — PANTONE 3292 C */
        mint: { DEFAULT: '#4FC9C0', soft: '#E3F5F3', hover: '#3DB8AF' }, /* bleu turquoise — PANTONE 325 C */
        cream: '#F4F4F2',                                 /* fond neutre (gris clair adouci) */
        gris: '#DADADA',                                  /* gris clair (couleur secondaire) */
        anthracite: '#2E2D2C',                            /* anthracite (couleur secondaire) */
      },
      boxShadow: {
        card: '0 1px 2px rgba(2,86,74,.05), 0 8px 24px rgba(2,86,74,.07)',
        pop: '0 14px 36px rgba(2,64,58,.18)',
      },
      borderRadius: { pill: '999px' },
      maxWidth: { site: '1200px' },
    },
  },
};
