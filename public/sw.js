// Guarda as telas no celular. Depois da primeira visita, elas abrem na hora, mesmo com o
// servidor grátis "dormindo", e são atualizadas em segundo plano para a próxima vez.
// Só é registrado em produção (ver data-guardar-telas no layout).
const CACHE = 'radar-telas-v1';

self.addEventListener('install', () => self.skipWaiting());

self.addEventListener('activate', (evento) => {
    evento.waitUntil(
        caches.keys()
            .then((nomes) => Promise.all(nomes.filter((nome) => nome !== CACHE).map((nome) => caches.delete(nome))))
            .then(() => self.clients.claim()),
    );
});

// A página pede para guardar as outras abas, assim trocar de aba também é instantâneo.
self.addEventListener('message', (evento) => {
    if (Array.isArray(evento.data?.guardar)) {
        evento.waitUntil(guardar(evento.data.guardar));
    }
});

async function guardar(enderecos) {
    const cache = await caches.open(CACHE);
    for (const endereco of enderecos) {
        try {
            const resposta = await fetch(endereco);
            if (resposta.ok) await cache.put(endereco, resposta);
        } catch {
            // sem internet: tenta de novo na próxima visita
        }
    }
}

self.addEventListener('fetch', (evento) => {
    const pedido = evento.request;
    const url = new URL(pedido.url);
    if (pedido.method !== 'GET' || url.origin !== self.location.origin) return;

    // CSS e JS têm o nome trocado a cada versão: o que está guardado nunca fica velho.
    if (url.pathname.startsWith('/build/')) {
        evento.respondWith(
            caches.match(pedido).then((guardada) => guardada || fetch(pedido).then((resposta) => {
                const copia = resposta.clone();
                caches.open(CACHE).then((cache) => cache.put(pedido, copia));
                return resposta;
            })),
        );
        return;
    }

    // Telas: mostra a guardada na hora e busca a nova em segundo plano.
    if (pedido.mode === 'navigate') {
        evento.respondWith((async () => {
            const cache = await caches.open(CACHE);
            const chave = url.origin + url.pathname;
            const guardada = await cache.match(chave);
            const daRede = fetch(pedido).then((resposta) => {
                if (resposta.ok) cache.put(chave, resposta.clone());
                return resposta;
            });

            if (guardada) {
                evento.waitUntil(daRede.catch(() => {}));
                return guardada;
            }
            return daRede;
        })());
    }
});
