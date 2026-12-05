/**
 * Junta el resultado de todas las etapas en resumen.json: lo único que lee n8n.
 *
 * Uso (en el job "Veredicto" del pipeline):
 *   node scripts/resumen.mjs generar > resumen.json
 *   node scripts/resumen.mjs verificar resumen.json
 *
 * `generar` toma los datos de variables de entorno que llena GitHub Actions.
 * `verificar` decide: termina en error si alguna etapa no pasó.
 */

import fs from 'node:fs';

const ETAPAS = {
    calidad: 'Calidad y pruebas',
    e2e: 'Pruebas end-to-end',
    zap: 'Seguridad dinámica (ZAP)',
    secretos: 'Escaneo de secretos',
};
const MAX_TEXTO = 200;

/**
 * Quita saltos de línea y caracteres de control, y recorta.
 *
 * El nombre de la rama lo elige quien abre el PR: es entrada no confiable.
 */
function limpiar(texto) {
    return [...String(texto)]
        .map((c) => (/\p{C}/u.test(c) ? ' ' : c))
        .join('')
        .slice(0, MAX_TEXTO);
}

function lista(texto) {
    try {
        const valor = JSON.parse(texto || '[]');

        return Array.isArray(valor) ? valor : [];
    } catch {
        return [];
    }
}

function objeto(texto) {
    try {
        const valor = JSON.parse(texto || '{}');

        return valor && typeof valor === 'object' && !Array.isArray(valor) ? valor : {};
    } catch {
        return {};
    }
}

function entero(texto) {
    return texto && /^\d+$/.test(texto) ? Number(texto) : null;
}

function generar() {
    const needs = JSON.parse(process.env.NEEDS);
    const etapas = {};

    for (const [clave, nombre] of Object.entries(ETAPAS)) {
        const job = needs[clave] ?? {};
        const salidas = job.outputs ?? {};
        const etapa = { nombre, resultado: job.result ?? 'desconocido' };

        if (clave === 'calidad') {
            etapa.lint_hallazgos = entero(salidas.lint_hallazgos) ?? 0;
            etapa.pruebas_fallidas = lista(salidas.pruebas_fallidas);
        } else if (clave === 'e2e') {
            etapa.pruebas_fallidas = lista(salidas.pruebas_fallidas);
        } else if (clave === 'secretos') {
            etapa.analisis_estatico = objeto(salidas.analisis_estatico);
        } else if (clave === 'zap') {
            etapa.alertas = lista(salidas.alertas);
        }

        etapas[clave] = etapa;
    }

    const servidor = process.env.GITHUB_SERVER_URL ?? 'https://github.com';
    const repo = process.env.GITHUB_REPOSITORY ?? '';
    const runId = process.env.GITHUB_RUN_ID ?? '';
    const aprobado = Object.values(etapas).every((e) => e.resultado === 'success');

    const resumen = {
        version: 1,
        repo,
        run_id: entero(runId),
        run_url: `${servidor}/${repo}/actions/runs/${runId}`,
        evento: process.env.GITHUB_EVENT_NAME ?? '',
        rama: limpiar(process.env.RAMA ?? ''),
        sha: process.env.SHA ?? '',
        pr: entero(process.env.PR),
        motivo: process.env.MOTIVO ? limpiar(process.env.MOTIVO) : null,
        veredicto: aprobado ? 'aprobado' : 'rechazado',
        etapas,
    };

    console.log(JSON.stringify(resumen, null, 2));
}

function verificar(ruta) {
    const resumen = JSON.parse(fs.readFileSync(ruta, 'utf8'));

    for (const etapa of Object.values(resumen.etapas)) {
        const marca = etapa.resultado === 'success' ? 'OK   ' : 'FALLÓ';
        console.log(`${marca} ${etapa.nombre}: ${etapa.resultado}`);
    }

    console.log(`Veredicto: ${resumen.veredicto}`);
    process.exit(resumen.veredicto === 'aprobado' ? 0 : 1);
}

const comandos = { generar, verificar };
const [comando, ...argumentos] = process.argv.slice(2);

if (!comandos[comando]) {
    console.error(`Comando desconocido: ${comando}. Use: ${Object.keys(comandos).join(', ')}`);
    process.exit(2);
}

comandos[comando](...argumentos);
