// T-253 — muatan CSS Studio AI Bijan (peraturan peringkat dokumen dalam fail, bukan inline).
//
// CSS Studio adalah semantik tersendiri (dulu `.st-page:has(> .st-grid)`), jadi ia
// diletak PERINGKAT DOKUMEN dan bukan dalam <body>. Dalam CMS papan pemuka, `<style>`
// yang cuba letak peraturan peringkat dokumen (atau `@import` dalam `<style>`) ditolak
// secara senyap — susun atur Studio rosak dan ikon SVG tersasar. Menambah kelas tema
// pada <html> ialah perubahan CSSOM biasa dan sentiasa diterima.
export function tandaTema() {
    if (document.documentElement) {
        document.documentElement.classList.add('st-tema');
    }
}

tandaTema();
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', tandaTema);
}
