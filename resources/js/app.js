// Botão "Copiar resumo para WhatsApp".
// navigator.clipboard só funciona em https ou localhost; no celular pela rede (http://192.168...)
// usamos o jeito antigo e, se nem isso der, mostramos o texto para copiar na mão.
document.addEventListener('click', async (evento) => {
    const botao = evento.target.closest('[data-copiar]');
    if (!botao) return;

    const campo = document.getElementById(botao.dataset.copiar);
    const aviso = document.getElementById(botao.dataset.aviso);
    let copiou = false;

    if (navigator.clipboard && window.isSecureContext) {
        try {
            await navigator.clipboard.writeText(campo.value);
            copiou = true;
        } catch {
            // segue para o jeito antigo
        }
    }

    if (!copiou) {
        campo.select();
        try {
            copiou = document.execCommand('copy');
        } catch {
            copiou = false;
        }
    }

    if (copiou) {
        aviso.textContent = 'Copiado! Agora é só colar no WhatsApp.';
    } else {
        campo.classList.remove('sr-only');
        campo.select();
        aviso.textContent = 'Não deu para copiar sozinho. Segure o dedo no texto abaixo e copie.';
    }
});

// Na hospedagem: guarda as telas no celular (ver public/sw.js). As outras abas são guardadas
// uma vez por visita, para trocar de aba também abrir na hora.
if (document.body.dataset.guardarTelas !== undefined && 'serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js')
        .then(() => navigator.serviceWorker.ready)
        .then((registro) => {
            if (sessionStorage.getItem('telas-guardadas')) return;
            const telas = [...document.querySelectorAll('nav a')].map((a) => new URL(a.href)).map((u) => u.origin + u.pathname);
            registro.active?.postMessage({ guardar: telas });
            sessionStorage.setItem('telas-guardadas', '1');
        })
        .catch(() => {});
}

// Ao chegar numa lista vindo do resumo (#produto-123), já abre o "Por que estou vendo isso?".
const alvo = location.hash ? document.getElementById(location.hash.slice(1)) : null;
alvo?.querySelector('details')?.setAttribute('open', '');
