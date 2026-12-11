// ====== Cola offline (IndexedDB) para la cuadrilla tecnica — C9 ======
// - Cada registro lleva owner_id (usuario autenticado, inyectado por el
//   servidor en window.__nexoUserId). Nunca se confia en un owner_id que
//   venga del cliente ni de los datos de la accion.
// - No se almacenan headers ni secretos: el token CSRF se lee fresco de la
//   meta de la pagina al sincronizar, en el contexto de la sesion actual.
// - Solo se sincronizan registros del usuario de la sesion vigente y dentro
//   de la vigencia offline (__nexoOfflineValidUntil). Si el servidor
//   redirige (sesion invalida / usuario desactivado), la sincronizacion se
//   detiene y no se borra nada.
// - Al cerrar sesion se purgan los registros del usuario que se va.

const DB_NAME = 'nexo-offline';
const DB_VERSION = 2;
const STORE = 'cola_offline';

function usuarioActualId() {
    const id = window.__nexoUserId;
    if (id === null || id === undefined || id === '') return null;
    const n = Number(id);
    return Number.isFinite(n) ? n : null;
}

function vigenciaOfflineOk() {
    const hasta = window.__nexoOfflineValidUntil ? Date.parse(window.__nexoOfflineValidUntil) : NaN;
    return Number.isFinite(hasta) && Date.now() <= hasta;
}

function abrirDb() {
    return new Promise((resolve, reject) => {
        const req = indexedDB.open(DB_NAME, DB_VERSION);
        req.onupgradeneeded = () => {
            const db = req.result;
            if (!db.objectStoreNames.contains(STORE)) {
                db.createObjectStore(STORE, { keyPath: 'id', autoIncrement: true });
            }
            const store = req.transaction.objectStore(STORE);
            if (!store.indexNames.contains('owner_id')) {
                store.createIndex('owner_id', 'owner_id', { unique: false });
            }
        };
        req.onsuccess = () => resolve(req.result);
        req.onerror = () => reject(req.error);
    });
}

function leerTodos(db) {
    return new Promise((resolve) => {
        const tx = db.transaction(STORE, 'readonly');
        const req = tx.objectStore(STORE).getAll();
        req.onsuccess = () => resolve(req.result || []);
        req.onerror = () => resolve([]);
    });
}

function borrarItem(db, id) {
    return new Promise((resolve) => {
        const tx = db.transaction(STORE, 'readwrite');
        tx.objectStore(STORE).delete(id);
        tx.oncomplete = () => resolve();
        tx.onerror = () => resolve();
    });
}

async function encolar(accion) {
    const ownerId = usuarioActualId();
    if (ownerId === null) {
        throw new Error('Sin sesion activa: no se puede encolar offline.');
    }
    if (!vigenciaOfflineOk()) {
        throw new Error('La autorizacion offline vencio: reconectate para volver a registrar.');
    }

    const db = await abrirDb();
    return new Promise((resolve, reject) => {
        const tx = db.transaction(STORE, 'readwrite');
        const req = tx.objectStore(STORE).add({
            url: accion.url,
            method: accion.method || 'POST',
            // OJO: no se guardan headers (pueden contener el CSRF token).
            // Al sincronizar se construyen frescos con la sesion vigente.
            body: accion.body || null,
            owner_id: ownerId,
            creado_at: new Date().toISOString(),
            descripcion: accion.descripcion || accion.url,
        });
        req.onsuccess = () => resolve(req.result);
        req.onerror = () => reject(req.error);
    });
}

async function contarPendientes() {
    const ownerId = usuarioActualId();
    if (ownerId === null) return 0;

    const db = await abrirDb();
    const items = await leerTodos(db);
    return items.filter((i) => i.owner_id === ownerId).length;
}

function headersFrescos() {
    const headers = { 'Content-Type': 'application/json', 'Accept': 'application/json' };
    const meta = document.querySelector('meta[name="csrf-token"]');
    if (meta && meta.content) {
        headers['X-CSRF-TOKEN'] = meta.content;
    }
    return headers;
}

async function sincronizarManual() {
    const ownerId = usuarioActualId();
    if (ownerId === null) return 0;
    if (!vigenciaOfflineOk()) return 0;

    const db = await abrirDb();
    const items = await leerTodos(db);

    let ok = 0;
    for (const item of items) {
        // Registros sin propietario verificable: nunca reproducirlos.
        if (item.owner_id === undefined || item.owner_id === null) {
            await borrarItem(db, item.id);
            continue;
        }
        // Registros de otro usuario: no tocarlos ni reproducirlos.
        if (item.owner_id !== ownerId) {
            continue;
        }

        try {
            const resp = await fetch(item.url, {
                method: item.method || 'POST',
                headers: headersFrescos(),
                body: item.body || null,
                credentials: 'same-origin',
            });

            // Si el servidor redirige (login), la sesion ya no es valida
            // (expiro o el usuario fue desactivado): detener, no borrar.
            if (resp.redirected) {
                break;
            }

            const tipo = resp.headers.get('content-type') || '';
            if (resp.ok && tipo.includes('application/json')) {
                await borrarItem(db, item.id);
                ok++;
            }
        } catch (e) {
            // sigue offline: se reintenta en el proximo sync
        }
    }

    actualizarIndicador();
    return ok;
}

/** Purga los registros del usuario actual (al cerrar sesion). No toca
 *  los registros de otros usuarios ni la suscripcion push. */
async function cerrarSesionLocal() {
    const ownerId = usuarioActualId();
    if (ownerId !== null) {
        const db = await abrirDb();
        const items = await leerTodos(db);
        for (const item of items) {
            if (item.owner_id === ownerId || item.owner_id === undefined || item.owner_id === null) {
                await borrarItem(db, item.id);
            }
        }
    }

    if ('serviceWorker' in navigator && navigator.serviceWorker.controller) {
        navigator.serviceWorker.controller.postMessage({ type: 'NEXO_PURGE_PRIVATE' });
    }
    if ('caches' in window) {
        await caches.delete('nexo-v1').catch(() => {});
    }
}

function actualizarIndicador() {
    contarPendientes().then((n) => {
        const el = document.getElementById('pendientes-sync');
        if (el) {
            el.textContent = n > 0
                ? `⏳ ${n} acción(es) pendiente(s) de sincronización`
                : '';
            el.classList.toggle('hidden', n === 0);
        }
    });
}

// wrapper de fetch para acciones GPS: si no hay red, encola (sin headers)
async function fetchConFallbackOffline(url, opciones, descripcion) {
    if (!navigator.onLine) {
        await encolar({
            url,
            method: opciones.method || 'POST',
            body: opciones.body || null,
            descripcion,
        });
        if ('serviceWorker' in navigator && 'SyncManager' in window) {
            const reg = await navigator.serviceWorker.ready;
            try { await reg.sync.register('nexo-sync'); } catch (e) { /* ignore */ }
        }
        actualizarIndicador();
        return { ok: true, offline: true };
    }

    try {
        const resp = await fetch(url, opciones);
        if (!resp.ok) throw new Error('HTTP ' + resp.status);
        return await resp.json();
    } catch (e) {
        // red cayo durante el request: encolar
        await encolar({
            url,
            method: opciones.method || 'POST',
            body: opciones.body || null,
            descripcion,
        });
        actualizarIndicador();
        return { ok: true, offline: true };
    }
}

// expone globalmente
window.nexoOffline = { encolar, contarPendientes, sincronizarManual, fetchConFallbackOffline, actualizarIndicador, cerrarSesionLocal };

// al cargar, actualiza indicador y reintenta sync (solo items propios)
document.addEventListener('DOMContentLoaded', () => {
    actualizarIndicador();
    if (navigator.onLine) sincronizarManual();
});

window.addEventListener('online', () => {
    sincronizarManual();
});

// El Service Worker avisa por Background Sync; la reproduccion ocurre aca,
// en el contexto de la sesion vigente (nunca en segundo plano sin usuario).
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.addEventListener('message', (event) => {
        if (event.data && event.data.type === 'NEXO_SYNC' && navigator.onLine) {
            sincronizarManual();
        }
    });
}
