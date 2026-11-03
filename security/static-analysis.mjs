import fs from 'node:fs';
import path from 'node:path';

const root = process.cwd();
const reportDir = path.join(root, 'security', 'reports');
const failOn = process.argv.find((arg) => arg.startsWith('--fail-on='))?.split('=')[1];

const severityOrder = { critical: 0, high: 1, medium: 2, low: 3, info: 4 };

const rules = [
    {
        id: 'dangerous-function',
        severity: 'critical',
        description: 'Funcion peligrosa que puede ejecutar comandos del sistema o codigo arbitrario.',
        pattern: /\b(eval|exec|shell_exec|system|passthru|proc_open|popen|pcntl_exec)\s*\(/g,
        include: /\.(php|blade\.php)$/,
    },
    {
        id: 'unserialize',
        severity: 'high',
        description: 'Uso de unserialize sobre datos no confiables puede habilitar deserializacion insegura.',
        pattern: /\bunserialize\s*\(/g,
        include: /\.php$/,
    },
    {
        id: 'raw-sql',
        severity: 'medium',
        description: 'SQL construido con APIs raw; revisar si los valores provienen de entrada del usuario.',
        pattern: /\b(DB::raw|selectRaw|whereRaw|orderByRaw|havingRaw|fromRaw|joinRaw|unprepared)\s*\(/g,
        include: /\.php$/,
    },
    {
        id: 'unescaped-blade',
        severity: 'medium',
        description: 'Blade sin escapar ({!! !!}); revisar el origen del contenido.',
        pattern: /\{!![\s\S]*?!!\}/g,
        include: /\.blade\.php$/,
        filter: (match) => !/\$attributes->merge|twoFactorQrCodeSvg|__\(/.test(match),
    },
    {
        id: 'env-outside-config',
        severity: 'medium',
        description: 'env() fuera de config/ se rompe con la cache de configuracion y puede filtrar valores.',
        pattern: /\benv\s*\(/g,
        include: /^app\/.*\.php$/,
    },
    {
        id: 'mass-assignment',
        severity: 'medium',
        description: 'Modelo sin lista blanca de atributos; revisar asignacion masiva.',
        pattern: /\$guarded\s*=\s*\[\s*\]/g,
        include: /^app\/.*\.php$/,
    },
    {
        id: 'weak-password-hash',
        severity: 'high',
        description: 'Hash debil para contrasenas; usar Hash::make / bcrypt / argon2.',
        pattern: /\b(md5|sha1)\s*\(/g,
        include: /\.php$/,
        filter: (match, text, index) => /password|passwd|pwd/i.test(snippetOf(text, index)),
    },
    {
        id: 'csrf-disabled',
        severity: 'high',
        description: 'Excepcion de CSRF detectada; verificar que la ruta sea realmente stateless.',
        pattern: /(withoutMiddleware\s*\([^)]*VerifyCsrfToken|validateCsrfTokens\s*\(|except\s*=>\s*\[)/g,
        include: /\.php$/,
    },
    {
        id: 'authorization-true',
        severity: 'high',
        description: 'FormRequest autoriza siempre; la autorizacion depende solo del middleware de sesion.',
        pattern: /function\s+authorize\s*\(\s*\)\s*(?::\s*bool\s*)?\{\s*return\s+true\s*;/g,
        include: /\.php$/,
    },
    {
        id: 'external-cdn',
        severity: 'medium',
        description: 'Recurso de terceros sin integrity (SRI); riesgo de supply chain y disponibilidad.',
        pattern: /<(script|link)\b[^>]*(src|href)=["']https?:\/\/[^"']+["'][^>]*>/g,
        include: /\.blade\.php$/,
        filter: (match) => !/\bintegrity\s*=/.test(match),
    },
];

const skipDirs = new Set(['vendor', 'node_modules', 'storage', '.git', 'test-results', 'build', 'coverage']);
const scanRoots = ['app', 'routes', 'config', 'bootstrap', 'database', 'resources/views', 'public'];

function walk(relativePath) {
    const absolute = path.join(root, relativePath);
    if (!fs.existsSync(absolute)) return [];

    const stats = fs.statSync(absolute);
    if (stats.isFile()) return [relativePath];

    const entries = fs.readdirSync(absolute, { withFileTypes: true });
    return entries.flatMap((entry) => {
        if (entry.isDirectory() && skipDirs.has(entry.name)) return [];
        return walk(path.join(relativePath, entry.name));
    });
}

function readText(relativePath) {
    const absolute = path.join(root, relativePath);
    const stats = fs.statSync(absolute);
    if (stats.size > 1_500_000) return null;

    const buffer = fs.readFileSync(absolute);
    if (buffer.includes(0)) return null;

    return buffer.toString('utf8');
}

function lineOf(text, index) {
    return text.slice(0, index).split(/\r?\n/).length;
}

function snippetOf(text, index) {
    const start = text.lastIndexOf('\n', index) + 1;
    const end = text.indexOf('\n', index);
    return text.slice(start, end === -1 ? undefined : end).trim().slice(0, 240);
}

function scanFile(relativePath, text, findings) {
    const normalized = relativePath.replaceAll('\\', '/');

    for (const rule of rules) {
        if (rule.include && !rule.include.test(normalized)) continue;

        for (const match of text.matchAll(rule.pattern)) {
            if (rule.filter && !rule.filter(match[0], text, match.index ?? 0)) continue;

            findings.push({
                rule: rule.id,
                severity: rule.severity,
                description: rule.description,
                file: normalized,
                line: lineOf(text, match.index ?? 0),
                snippet: snippetOf(text, match.index ?? 0),
            });
        }
    }
}

function scanEnvironment(findings) {
    const envPath = path.join(root, '.env');
    if (!fs.existsSync(envPath)) return;

    const lines = fs.readFileSync(envPath, 'utf8').split(/\r?\n/);

    lines.forEach((line, index) => {
        const normalized = line.trim();

        if (/^APP_DEBUG\s*=\s*true$/i.test(normalized)) {
            findings.push({
                rule: 'debug-enabled',
                severity: 'high',
                description: 'APP_DEBUG=true en el entorno analizado; expone trazas y datos internos.',
                file: '.env',
                line: index + 1,
                snippet: normalized,
            });
        }

        if (/^SESSION_ENCRYPT\s*=\s*false$/i.test(normalized)) {
            findings.push({
                rule: 'session-not-encrypted',
                severity: 'low',
                description: 'SESSION_ENCRYPT=false; la cookie de sesion no se cifra en reposo.',
                file: '.env',
                line: index + 1,
                snippet: normalized,
            });
        }

        if (/^SESSION_SECURE_COOKIE\s*=\s*false$/i.test(normalized)) {
            findings.push({
                rule: 'session-cookie-not-secure',
                severity: 'medium',
                description: 'SESSION_SECURE_COOKIE=false permite enviar la cookie por HTTP.',
                file: '.env',
                line: index + 1,
                snippet: normalized,
            });
        }
    });
}

function scanSecurityHeaders(findings) {
    const candidates = ['bootstrap/app.php', 'app/Http/Middleware', 'config/session.php'];
    const headerNames = [
        'content-security-policy',
        'x-frame-options',
        'x-content-type-options',
        'referrer-policy',
        'strict-transport-security',
    ];

    const haystack = candidates
        .flatMap((candidate) => walk(candidate))
        .filter((file) => file.endsWith('.php'))
        .map((file) => readText(file) ?? '')
        .join('\n')
        .toLowerCase();

    const missing = headerNames.filter((header) => !haystack.includes(header));

    if (missing.length > 0) {
        findings.push({
            rule: 'missing-security-headers',
            severity: 'high',
            description: `No se configura un middleware de cabeceras de seguridad (${missing.join(', ')}).`,
            file: 'bootstrap/app.php',
            line: 1,
            snippet: 'No se encontro middleware de cabeceras de seguridad.',
        });
    }
}

function scanRoleAuthorization(findings) {
    const adminRoutes = path.join(root, 'routes', 'admin.php');
    if (!fs.existsSync(adminRoutes)) return;

    const text = fs.readFileSync(adminRoutes, 'utf8');

    if (/Route::resource\(\s*['"]roles['"]/.test(text) && !/\b(can:|role:|permission:|authorize)/.test(text)) {
        findings.push({
            rule: 'admin-routes-without-role-check',
            severity: 'high',
            description: 'El CRUD de roles no declara autorizacion por rol/permiso; solo depende de auth.',
            file: 'routes/admin.php',
            line: lineOf(text, text.search(/Route::resource\(\s*['"]roles['"]/)),
            snippet: 'Route::resource(\'roles\', RoleController::class)',
        });
    }

    if (/\b(post|put|patch|delete)\s*\(/.test(text) && !/throttle/i.test(text)) {
        findings.push({
            rule: 'admin-routes-without-throttle',
            severity: 'medium',
            description: 'Las rutas administrativas de escritura no declaran rate limiting.',
            file: 'routes/admin.php',
            line: 1,
            snippet: 'No se encontro throttle en routes/admin.php.',
        });
    }
}

const files = scanRoots
    .flatMap((scanRoot) => walk(scanRoot))
    .filter((file) => /\.(php|blade\.php|js|json|env)$/.test(file));

const findings = [];

for (const file of files) {
    const text = readText(file);
    if (text) scanFile(file, text, findings);
}

scanEnvironment(findings);
scanSecurityHeaders(findings);
scanRoleAuthorization(findings);

findings.sort((a, b) => {
    const severity = severityOrder[a.severity] - severityOrder[b.severity];
    if (severity !== 0) return severity;
    return `${a.file}:${a.line}`.localeCompare(`${b.file}:${b.line}`);
});

const summary = findings.reduce(
    (accumulator, finding) => {
        accumulator[finding.severity] += 1;
        return accumulator;
    },
    { critical: 0, high: 0, medium: 0, low: 0, info: 0 },
);

const report = {
    generatedAt: new Date().toISOString(),
    root,
    filesScanned: files.length,
    totalFindings: findings.length,
    summary,
    findings,
};

fs.mkdirSync(reportDir, { recursive: true });
fs.writeFileSync(path.join(reportDir, 'static-analysis.json'), `${JSON.stringify(report, null, 2)}\n`);

const markdown = [
    '# Analisis estatico',
    '',
    `Generado: ${report.generatedAt}`,
    `Archivos analizados: ${report.filesScanned}`,
    `Hallazgos: ${report.totalFindings} (critical ${summary.critical}, high ${summary.high}, medium ${summary.medium}, low ${summary.low})`,
    '',
    '| Severidad | Regla | Archivo | Linea | Evidencia |',
    '| --- | --- | --- | --- | --- |',
    ...findings.map(
        (finding) =>
            `| ${finding.severity} | ${finding.rule} | ${finding.file} | ${finding.line} | ${finding.snippet.replaceAll('|', '\\|')} |`,
    ),
    '',
].join('\n');

fs.writeFileSync(path.join(reportDir, 'static-analysis.md'), markdown);

console.log(`Analisis estatico: ${files.length} archivos, ${findings.length} hallazgos.`);
console.log(`critical=${summary.critical} high=${summary.high} medium=${summary.medium} low=${summary.low}`);
console.log(`Reportes: security/reports/static-analysis.json y security/reports/static-analysis.md`);

if (failOn && severityOrder[failOn] !== undefined) {
    const threshold = severityOrder[failOn];
    const blocking = findings.filter((finding) => severityOrder[finding.severity] <= threshold);

    if (blocking.length > 0) {
        console.error(`Fallo: ${blocking.length} hallazgo(s) con severidad >= ${failOn}.`);
        process.exit(1);
    }
}
