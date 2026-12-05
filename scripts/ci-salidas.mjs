/**
 * Extrae datos pequeños de los reportes de cada etapa, para armar resumen.json.
 *
 * Solo usa módulos de node: corre en el runner sin instalar nada.
 *
 * Uso:
 *   node scripts/ci-salidas.mjs pint security/reports/pint.json
 *   node scripts/ci-salidas.mjs fallidas storage/playwright/junit.xml
 *   node scripts/ci-salidas.mjs estatico security/reports/static-analysis.json
 *   node scripts/ci-salidas.mjs zap security/reports/zap-baseline.json security/zap/rules.tsv
 *
 * Cada comando imprime una sola línea (un número o un JSON compacto) para $GITHUB_OUTPUT.
 */

import fs from 'node:fs';

const MAX_ELEMENTOS = 20;
const MAX_TEXTO = 200;

/**
 * Quita saltos de línea y caracteres de control, y recorta.
 *
 * Estos textos los acaba leyendo un agente de IA en n8n. Un nombre de prueba con
 * saltos de línea o con instrucciones largas es un intento de prompt injection.
 */
function limpiar(texto) {
    return [...String(texto)]
        .map((c) => (/\p{C}/u.test(c) ? ' ' : c))
        .join('')
        .slice(0, MAX_TEXTO);
}

function leerJson(ruta) {
    if (!fs.existsSync(ruta)) {
        return null;
    }

    try {
        return JSON.parse(fs.readFileSync(ruta, 'utf8'));
    } catch {
        return null;
    }
}

/** Cuenta los archivos que Pint dejaría distintos. */
function pint(ruta) {
    const reporte = leerJson(ruta);

    if (!reporte) {
        console.log(0);

        return;
    }

    const archivos = reporte.files ?? reporte.summary?.files ?? [];
    console.log(Array.isArray(archivos) ? archivos.length : 0);
}

/**
 * Nombres de las pruebas fallidas de un reporte JUnit.
 *
 * Sirve igual para Pest (--log-junit) y para Playwright, que escriben el mismo formato.
 */
function fallidas(ruta) {
    if (!fs.existsSync(ruta)) {
        console.log('[]');

        return;
    }

    const xml = fs.readFileSync(ruta, 'utf8');
    const nombres = [];

    for (const caso of xml.matchAll(/<testcase\b([^>]*)(\/>|>([\s\S]*?)<\/testcase>)/g)) {
        const cuerpo = caso[3] ?? '';

        if (!/<(failure|error)\b/.test(cuerpo)) {
            continue;
        }

        const clase = caso[1].match(/\bclassname="([^"]*)"/)?.[1] ?? '';
        const nombre = caso[1].match(/\bname="([^"]*)"/)?.[1] ?? '';
        nombres.push(limpiar(clase ? `${clase}::${nombre}` : nombre));
    }

    console.log(JSON.stringify(nombres.slice(0, MAX_ELEMENTOS)));
}

/** Resumen por severidad del análisis estático propio del proyecto. */
function estatico(ruta) {
    const reporte = leerJson(ruta);
    const resumen = reporte?.summary ?? {};

    console.log(
        JSON.stringify({
            critical: Number(resumen.critical ?? 0),
            high: Number(resumen.high ?? 0),
            medium: Number(resumen.medium ?? 0),
            low: Number(resumen.low ?? 0),
        })
    );
}

function leerPolitica(ruta) {
    const politica = {};

    if (!fs.existsSync(ruta)) {
        return politica;
    }

    for (const linea of fs.readFileSync(ruta, 'utf8').split(/\r?\n/)) {
        if (!linea.trim() || linea.startsWith('#')) {
            continue;
        }

        const [idRegla, accion] = linea.split('\t');
        politica[idRegla] = accion;
    }

    return politica;
}

/** Alertas de ZAP que no están silenciadas, con las que rompen el pipeline primero. */
function zap(rutaReporte, rutaReglas) {
    const reporte = leerJson(rutaReporte);

    if (!reporte) {
        console.log('[]');

        return;
    }

    const politica = leerPolitica(rutaReglas);
    const alertas = [];

    for (const sitio of reporte.site ?? []) {
        for (const alerta of sitio.alerts ?? []) {
            // Lo que no está en rules.tsv es WARN, igual que en ZAP.
            const accion = politica[alerta.pluginid] ?? 'WARN';

            if (accion === 'IGNORE') {
                continue;
            }

            alertas.push({
                id: alerta.pluginid,
                nombre: limpiar(alerta.name),
                riesgo: limpiar(alerta.riskdesc),
                accion,
                instancias: Number(alerta.count ?? 0),
            });
        }
    }

    alertas.sort((a, b) => (a.accion === 'FAIL' ? 0 : 1) - (b.accion === 'FAIL' ? 0 : 1));
    console.log(JSON.stringify(alertas.slice(0, MAX_ELEMENTOS)));
}

const comandos = { pint, fallidas, estatico, zap };
const [comando, ...argumentos] = process.argv.slice(2);

if (!comandos[comando]) {
    console.error(`Comando desconocido: ${comando}. Use: ${Object.keys(comandos).join(', ')}`);
    process.exit(2);
}

comandos[comando](...argumentos);
