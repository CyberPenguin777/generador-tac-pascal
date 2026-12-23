<?php
/**
 * Visualizador TAC Pascal — Interfaz Web Interactiva
 * 
 * Conecta el pipeline completo del compilador:
 *   Pascal Code → Lexer → Parser → Semantic Analyzer → TAC Generator → Output
 * 
 * Implementado por: Infrastructure Agent — 2026-03-15
 * Supervisado por:  Supervisor Agent
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

// ─── Configuración de Rutas Dinámica (WAMP + InfinityFree) ───────────────────
// Intentamos detectar la raíz automáticamente
$htdocs = rtrim($_SERVER['DOCUMENT_ROOT'], '/\\');
$basePath = $htdocs;

// Para WAMP (si el proyecto está en una carpeta como 'Unidad 2')
// Si no existe en la raíz absoluta, buscamos 3 niveles arriba de este archivo
if (!file_exists($basePath . '/analizador_semantico/core/errorHandler.php')) {
    $basePath = dirname(__DIR__, 3);
}

// ─── Carga del Front-End (Analizador Semántico) ──────────────────────────────
require_once $basePath . '/analizador_semantico/core/errorHandler.php';
require_once $basePath . '/analizador_semantico/core/lexer.php';
require_once $basePath . '/analizador_semantico/core/parser.php';
require_once $basePath . '/analizador_semantico/core/symbolTable.php';
require_once $basePath . '/analizador_semantico/core/semanticAnalyzer.php';

// ─── Carga del Back-End (Generador TAC) ──────────────────────────────────────
require_once $basePath . '/generador_tac/tac-generator/core/TACGenerator.php';

use TACGenerator\Core\TACGenerator;

// ─── Estado de la interfaz ───────────────────────────────────────────────────
$sourceCode    = '';
$tacOutput     = '';
$astOutput     = '';
$statusMessage = '';
$statusClass   = '';
$semanticErrors = [];

// ─── Programa de ejemplo por defecto ─────────────────────────────────────────
$defaultCode = "program EjemploComplejo;\nvar\n  i, j, total, res: integer;\n\nfunction calcular(a, b: integer): integer;\nbegin\n  calcular := a * b + 10;\nend;\n\nbegin\n  total := 0;\n  for i := 1 to 5 do\n  begin\n    for j := 1 to 3 do\n    begin\n      res := calcular(i, j);\n      total := total + res;\n    end;\n  end;\n  writeln(total)\nend.";

// ─── Procesamiento POST ───────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sourceCode = $_POST['source_code'] ?? '';

    if (!empty(trim($sourceCode))) {
        try {
            // FASE 1: Análisis Léxico
            $errorHandler = new ErrorHandler();
            $lexer        = new Lexer($errorHandler);
            $tokens       = $lexer->tokenize($sourceCode);

            // FASE 2: Análisis Sintáctico
            $parser = new Parser($errorHandler);
            $ast    = $parser->parse($tokens);

            // FASE 3: Análisis Semántico
            $symbolTable     = new SymbolTable();
            $semanticAnalyzer = new SemanticAnalyzer($symbolTable, $errorHandler);
            $semanticAnalyzer->analyze($ast);

            // FASE 4: Generación de TAC
            $tacGenerator = new TACGenerator();
            $tacOutput    = $tacGenerator->generate($ast);
            $tacData      = \TACGenerator\Output\InstructionList::toJson(); // Obtener JSON estructurado

            // FASE 5: JSON Encoding
            $astOutput = json_encode($ast, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            
            // Verificar errores semánticos para el mensaje (Solo errores críticos cambian el status)
            if ($errorHandler->hasCriticalErrors()) {
                $semanticErrors = $errorHandler->getFormattedErrors();
                $statusMessage  = 'Error semántico crítico detectado. El generador TAC podría producir resultados inesperados.';
                $statusClass    = 'error';
            } else {
                $statusMessage = 'Compilación correcta';
                $statusClass   = 'success';
            }

        } catch (\Throwable $e) {
            $statusMessage = 'Error de compilación: ' . htmlspecialchars($e->getMessage());
            $statusClass   = 'error';
            $tacOutput     = '';
            $tacData       = '[]';
            $astOutput     = '';
        }
    } else {
        $statusMessage = 'Escribe o importa un programa Pascal para compilar.';
        $statusClass   = 'warning';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generador de código de tres direcciones para Pascal</title>
    <script src="theme.js"></script>
    <link rel="stylesheet" href="styles.css">
</head>
<body>

    <header>
        <h1>Generador TAC para Pascal</h1>
        <nav class="nav-tabs">
            <button type="button" id="btn-tab-simulador" class="nav-tab active" onclick="switchTab('simulador', this)">Simulador TAC</button>
            <button type="button" id="btn-tab-manual" class="nav-tab" onclick="switchTab('manual', this)">Manual</button>
            <button type="button" id="btn-tab-about" class="nav-tab" onclick="switchTab('about', this)">Sobre nosotros</button>
            <button type="button" id="theme-toggle"></button>
        </nav>
    </header>

    <!-- Tab Content: Simulador -->
    <div id="tab-simulador" class="tab-content active">
        <div class="status-bar <?php echo $statusMessage ? $statusClass . ' visible' : ''; ?>">
            <?php echo $statusMessage ? htmlspecialchars($statusMessage) : '&nbsp;'; ?>
        </div>

        <form method="POST" style="flex: 1; display: flex; flex-direction: column; gap: 1rem;">
            <div class="main-grid">
                <div class="panel">
                    <div class="panel-header">
                        <span class="panel-title">Código Pascal</span>
                        <div style="display: flex; gap: 0.5rem;">
                            <input type="file" id="import_file" accept=".pas" style="display: none;">
                            <button type="button" class="btn-action" onclick="document.getElementById('import_file').click()">Importar</button>
                            <button type="submit" class="btn-action btn-compile">Compilar</button>
                        </div>
                    </div>
                    <textarea aria-label="Código Pascal" name="source_code" id="source_code" spellcheck="false"><?php echo htmlspecialchars($sourceCode ?: $defaultCode); ?></textarea>
                </div>

                <div class="panel">
                    <div class="panel-header">
                        <span class="panel-title">Código en 3 direcciones</span>
                        <span id="instr-count">0</span>
                    </div>
                    <div class="output-container" id="tac-display">
                        <?php if (!$tacOutput): ?>
                        <div>Compila el programa para ver las instrucciones.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="control-deck">
                <div class="explain-box" id="explain-text">
                    <?php echo $tacOutput ? 'Usa Adelante para avanzar paso a paso o Completo para ver todas las instrucciones.' : 'Esperando compilación...'; ?>
                </div>
                <div class="action-btns">
                    <button type="button" class="btn-action" id="btn-show-all" <?php echo !$tacOutput ? 'disabled' : ''; ?>>Completo</button>
                    <button type="button" class="btn-action" id="btn-play" <?php echo !$tacOutput ? 'disabled' : ''; ?>>Auto</button>
                    <button type="button" class="btn-action" id="btn-prev" <?php echo !$tacOutput ? 'disabled' : ''; ?>>Atrás</button>
                    <button type="button" class="btn-action" id="btn-next" <?php echo !$tacOutput ? 'disabled' : ''; ?>>Adelante</button>
                    <button type="button" class="btn-action" id="btn-reset" <?php echo !$tacOutput ? 'disabled' : ''; ?>>Reiniciar</button>
                </div>
            </div>
        </form>
    </div>

    <div id="tab-manual" class="tab-content">
        <article class="panel">
            <section>
                <h1>Manual del generador TAC para Pascal</h1>
                <button type="button" class="print-hide" onclick="window.print()">Imprimir o guardar como PDF</button>
                <p>Una línea de Pascal puede requerir varias operaciones. El código de tres direcciones (TAC) permite ver en qué orden se realizan y dónde se guarda cada resultado parcial.</p>

                <h2>Compilar un programa</h2>
                <p>En <strong>Simulador TAC</strong>, pega el programa en el editor o pulsa <strong>Importar</strong> para abrir un archivo <code>.pas</code>. Después selecciona <strong>Compilar</strong>. Si aparece un error semántico, corrígelo antes de interpretar la salida.</p>
                <pre><code>program Compra;
var
  precio, cantidad, total: integer;
begin
  precio := 25;
  cantidad := 4;
  total := precio * cantidad + 10;
  writeln(total);
end.</code></pre>
                <p>Pulsa <strong>Completo</strong> y selecciona la instrucción <code>t1 = precio * cantidad</code>. El editor resalta la línea 7. Las dos instrucciones siguientes provienen de esa misma línea.</p>
                <pre><code>t1 = precio * cantidad
t2 = t1 + 10
total = t2</code></pre>
                <p>La primera instrucción usa tres direcciones. Dos identifican los operandos, <code>precio</code> y <code>cantidad</code>. La tercera indica el destino, <code>t1</code>. Este nombre temporal guarda el producto mientras se calcula la suma.</p>
                <p>El cargo de 10 se añade una vez por compra. Si escribes <code>precio * (cantidad + 10)</code>, la suma se calcula primero. Compara la nueva instrucción de <code>t1</code> con la anterior. La salida describe las operaciones, sin ejecutar la compra ni mostrar el importe final.</p>

                <h2>Recorrer las instrucciones</h2>
                <p>Usa <strong>Adelante</strong> y <strong>Atrás</strong> para revisar un paso a la vez. La explicación aparece debajo del editor. <strong>Auto</strong> inicia el recorrido y <strong>Pausa</strong> lo detiene. Con <strong>Reiniciar</strong> vuelves al principio y conservas el código fuente.</p>
            </section>

            <section>
                <h2>Seguir una decisión</h2>
                <p>Vuelve al ejemplo original. Para cobrar el cargo solo en compras de menos de cinco artículos, sustituye la línea 7 por este fragmento y compila de nuevo.</p>
                <pre><code>  total := precio * cantidad;
  if cantidad &lt; 5 then
    total := total + 10;</code></pre>
                <p>Busca la comparación con <code>5</code>. La instrucción <code>IfZ</code> toma el salto cuando el resultado es falso. Con cuatro artículos se suma el cargo. Con cinco, el salto lleva a la etiqueta situada después de la suma.</p>
                <p>Una etiqueta como <code>L1:</code> identifica un punto del código. A diferencia de <code>IfZ</code>, un salto <code>goto</code> lleva a su destino sin evaluar una condición. En un ciclo <code>while</code>, ese salto permite volver a la prueba al terminar cada vuelta.</p>
                <p>El simulador muestra las instrucciones en el orden en que se generaron. Por eso la suma sigue visible aunque cambies la cantidad a cinco.</p>

                <h2>Interpretar una llamada</h2>
                <p>Al final del ejemplo, <code>writeln(total)</code> solicita la impresión de un entero. En la salida se lee lo siguiente.</p>
                <pre><code>PushParam total
LCall _PrintInt
PopParams 4</code></pre>
                <p><code>PushParam</code> coloca el argumento en la pila, un espacio de memoria que la llamada usa de forma temporal. <code>LCall</code> invoca la rutina de impresión. Al regresar, <code>PopParams 4</code> libera los cuatro bytes reservados para el entero. El número indica espacio en memoria, no la cantidad de artículos.</p>

                <h2>Uso local</h2>
                <p>Con PHP 8 instalado, abre una terminal en la raíz del <a href="https://github.com/CyberPenguin777/generador-tac-pascal">repositorio del generador</a>. Ejecuta el comando y abre <a href="http://127.0.0.1:8000/">http://127.0.0.1:8000/</a> en el navegador.</p>
                <pre><code>php -S 127.0.0.1:8000 -t Generador-TAC-Pascal</code></pre>
            </section>
        </article>
    </div>

    <!-- Tab Content: About -->
    <div id="tab-about" class="tab-content">
        <div class="panel">
            
            

            <div class="team">
                <!-- Foto Equipo 1 -->
                <div>
                    <img src="media/equipo1.png?v=1" alt="Equipo 1">
                </div>

                <!-- Bloque Central: Info y Grid -->
                <div>
                    <h2>Equipo Penguin</h2>
                    <p>
                        Estudiantes de Ingeniería en Sistemas Computacionales<br>
                        <span>Instituto Tecnológico Superior de Valladolid (ITSVA)</span>
                    </p>

                    <div class="members">
                        <div class="panel">
                            <h3>Pedro Cauich Pat</h3>
                            <p>Arquitectura Back-End</p>
                        </div>
                        <div class="panel">
                            <h3>Brenda Chan Xooc</h3>
                            <p>Arquitectura Front-End</p>
                        </div>
                        <div class="panel">
                            <h3>Danneshe Corona Noh</h3>
                            <p>Calidad y pruebas</p>
                        </div>
                        <div class="panel">
                            <h3>Karla Cristina Pat Canche</h3>
                            <p>Documentación y presentación</p>
                        </div>
                    </div>
                </div>

                <!-- Foto Equipo 2 -->
                <div>
                    <img src="media/equipo2.png?v=1" alt="Equipo 2">
                </div>
            </div>

            <div>
                <p>Docente: Maestro José Leonel Pech May</p>
                <p>Ingeniería en Sistemas Computacionales<br>6° "C"</p>
            </div>
        </div>
    </div>

    <footer>
        Desarrollado por el equipo Penguin &copy; Copyright <?php echo date('Y'); ?>
    </footer>

    <script>
        const tacData = <?php echo isset($tacData) ? $tacData : '[]'; ?>;
        const display = document.getElementById('tac-display');
        const explain = document.getElementById('explain-text');
        const countBadge = document.getElementById('instr-count');
        
        let currentIdx = -1;
        let playInterval = null;
        let autoScroll = true;

        display.addEventListener('scroll', () => {
            const atBottom = display.scrollHeight - display.scrollTop <= display.clientHeight + 40;
            autoScroll = atBottom;
        });

        function formatTAC(line) {
            line = line.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
            line = line.replace(/([\+\-\*\/=]|div|mod)/g, '<span class="tac-op">$1</span>');
            line = line.replace(/\b(t\d+)\b/g, '<span class="tac-temp">$1</span>');
            line = line.replace(/^(L\d+:)/, '<span class="tac-label">$1</span>');
            line = line.replace(/\b(goto|IfZ)\s+(L\d+)\b/g, '$1 <span class="tac-label">$2</span>');
            line = line.replace(/\b(IfZ|goto|Call|PushParam|PopParams|begin_func|end_func|begin_program|end_program|return)\b/g, '<span class="tac-keyword">$1</span>');
            return line;
        }

        let navFocus = 'TAC'; // 'TAC' o 'EDITOR'
        const editor = document.getElementById('source_code');

        // Al pulsar en el editor, recuperamos el control manual
        editor.addEventListener('mousedown', () => {
            navFocus = 'EDITOR';
        });

        function showExplanation(idx) {
            if (idx < 0 || idx >= tacData.length) return;
            
            // Calcular el número de paso real (solo instrucciones no vacías)
            let stepNum = 0;
            for (let i = 0; i <= idx; i++) {
                if (tacData[i].instr.trim() !== '') stepNum++;
            }
            
            const lineRef = tacData[idx].line ? `<span style="color:var(--accent)">[Línea ${tacData[idx].line}]</span>` : '';
            // Forzar espacios mediante entidades HTML para una visualización perfecta
            explain.innerHTML = `<b>Paso ${stepNum}:</b>&nbsp; ${lineRef}&nbsp; ${tacData[idx].explain}`;
            
            // Resaltar visualmente la línea clickeada usando data-idx
            document.querySelectorAll('.tac-line').forEach(l => {
                if (l.getAttribute('data-idx') == idx) l.classList.add('active');
                else l.classList.remove('active');
            });
        }

        function highlightSource(lineNum, shouldFocus = false) {
            if (!lineNum || lineNum < 1) {
                clearSourceHighlight();
                return;
            }

            const lines = editor.value.split('\n');
            let start = 0;
            for (let i = 0; i < lineNum - 1; i++) {
                start += lines[i].length + 1;
            }
            const end = start + lines[lineNum - 1].length;
            
            // Para que la selección sea visible (Azul intenso), el editor NECESITA el foco.
            if (shouldFocus) {
                editor.focus({ preventScroll: true });
            }
            
            // Aplicar selección siempre
            editor.setSelectionRange(start, end);

            // Centrar suavemente
            const lineHeight = parseFloat(getComputedStyle(editor).lineHeight);
            const offset = (lineNum - 6) * lineHeight;
            editor.scrollTo({
                top: offset > 0 ? offset : 0,
                behavior: 'smooth'
            });
            
            // La línea ya está resaltada y centrada suavemente. 
            // Eliminamos el efecto de pulso para evitar el parpadeo constante durante la navegación.
        }

        function clearSourceHighlight() {
            editor.setSelectionRange(0, 0);
        }

        function renderAllUntil(index) {
            // Si el contenedor está vacío o la cantidad de líneas no coincide, recrear todo
            if (display.children.length !== tacData.length) {
                display.innerHTML = '';
                for (let i = 0; i < tacData.length; i++) {
                    const lineSpan = document.createElement('div');
                    const inst = tacData[i].instr;
                    const isSep = inst.trim() === '';
                    
                    lineSpan.className = isSep ? 'tac-separator' : 'tac-line';
                    lineSpan.setAttribute('data-idx', i);
                    lineSpan.innerHTML = formatTAC(inst) || '&nbsp;';
                    
                    if (!isSep) {
                        lineSpan.onclick = () => {
                            currentIdx = i;
                            navFocus = 'TAC'; 
                            showExplanation(i);
                            highlightSource(tacData[i].line, true);
                            
                            // El clic hace visible esta línea y anteriores
                            for (let j = 0; j <= i; j++) {
                                const l = display.querySelector(`[data-idx="${j}"]`);
                                if (l) l.classList.add('visible');
                            }
                            
                            document.querySelectorAll('.tac-line').forEach(l => {
                                 if (l.getAttribute('data-idx') == i) l.classList.add('active');
                                 else l.classList.remove('active');
                            });
                        };
                    }
                    display.appendChild(lineSpan);
                }
            }

            // Actualizar visibilidad y estado activo
            let realCount = 0;
            for (let i = 0; i < tacData.length; i++) {
                const line = display.children[i];
                const isSep = tacData[i].instr.trim() === '';

                if (i <= index) {
                    line.classList.add('visible');
                    if (!isSep) realCount++;
                }
                
                if (i === index && !isSep) {
                    line.classList.add('active');
                } else {
                    line.classList.remove('active');
                }
            }

            if (index >= 0) {
                const activeLine = display.querySelector(`.active[data-idx="${index}"]`);
                if (activeLine) {
                    activeLine.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
                
                let lastValid = index;
                while (lastValid >= 0 && tacData[lastValid].instr.trim() === '') lastValid--;
                
                if (lastValid >= 0) {
                    showExplanation(lastValid);
                    // Forzar el foco para que se vea el resaltado azul/gris síncronamente al navegar
                    highlightSource(tacData[lastValid].line, true);
                }
                countBadge.innerText = realCount;
                countBadge.toggleAttribute('data-single', realCount === 1);
            } else {
                if (index === -1) {
                    // Estado inicial/Reset: mantener instrucciones pero ocultas
                    for (let i = 0; i < display.children.length; i++) {
                        display.children[i].classList.remove('visible', 'active');
                    }
                    explain.innerText = "Simulador listo. Presione 'Adelante' o use las flechas del teclado.";
                    countBadge.innerText = "0";
                    countBadge.removeAttribute('data-single');
                    clearSourceHighlight();
                }
            }
        }

        function step() {
            if (currentIdx >= tacData.length - 1) {
                stopAuto();
                return;
            }
            currentIdx++;
            // Saltar separadores automáticamente
            while (currentIdx < tacData.length - 1 && tacData[currentIdx].instr.trim() === '') {
                currentIdx++;
            }
            renderAllUntil(currentIdx);
        }

        function stepBack() {
            stopAuto();
            if (currentIdx > 0) {
                currentIdx--;
                // Saltar separadores hacia atrás
                while (currentIdx > 0 && tacData[currentIdx].instr.trim() === '') {
                    currentIdx--;
                }
                renderAllUntil(currentIdx);
            }
            // Si currentIdx es 0, no hacemos nada para evitar el reset de visibilidad
        }

        function showAll() {
            stopAuto();
            // Revelar todo
            renderAllUntil(tacData.length - 1);
            
            // Reposicionar el simulador al principio para empezar la revisión
            currentIdx = 0;
            while (currentIdx < tacData.length - 1 && tacData[currentIdx].instr.trim() === '') {
                currentIdx++;
            }
            
            // Forzar visualmente el inicio
            showExplanation(currentIdx);
            highlightSource(tacData[currentIdx].line, true);
            display.scrollTo({ top: 0, behavior: 'smooth' });
            
            explain.innerHTML = `<b>Vista completa.</b> Selecciona una instrucción para ver su origen.`;
        }

        function reset() {
            stopAuto();
            currentIdx = -1;
            renderAllUntil(-1);
        }

        function startAuto() {
            if (currentIdx >= tacData.length - 1) reset();
            autoScroll = true;
            const btn = document.getElementById('btn-play');
            btn.innerHTML = "Pausa";
            btn.style.color = "var(--highlight)";
            playInterval = setInterval(step, 500);
        }

        function stopAuto() {
            if (playInterval) clearInterval(playInterval);
            playInterval = null;
            const btn = document.getElementById('btn-play');
            if (btn) {
                btn.innerHTML = "Auto";
                btn.style.color = "";
            }
        }

        function switchTab(tabId, btn) {
            document.querySelectorAll('.tab-content').forEach(c => {
                c.classList.remove('active');
                c.style.display = 'none';
            });
            document.querySelectorAll('.nav-tab').forEach(t => t.classList.remove('active'));
            
            const target = document.getElementById('tab-' + tabId);
            if (target) {
                target.classList.add('active');
                target.style.display = 'flex';
                // PERSISTENCIA: Actualizar el hash en la URL sin saltar
                if (history.pushState) {
                    history.pushState(null, null, '#' + tabId);
                } else {
                    location.hash = '#' + tabId;
                }
            }
            if (btn) btn.classList.add('active');
        }

        // Lógica para recuperar la pestaña al recargar
        window.addEventListener('DOMContentLoaded', () => {
            const hash = window.location.hash.replace('#', '');
            if (hash) {
                const btn = document.getElementById('btn-tab-' + hash);
                if (btn) {
                    switchTab(hash, btn);
                }
            }
        });

        if (tacData.length > 0) {
            document.getElementById('btn-next').onclick = step;
            document.getElementById('btn-prev').onclick = stepBack;
            document.getElementById('btn-reset').onclick = reset;
            document.getElementById('btn-show-all').onclick = showAll;
            document.getElementById('btn-play').onclick = () => {
                if (playInterval) stopAuto(); else startAuto();
            };

            // Implementar Control por Teclado (Flechas Arriba/Abajo)
            document.addEventListener('keydown', (e) => {
                // Solo capturamos flechas Arriba/Abajo
                if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;

                // Si estamos en modo de navegación TAC, capturamos las flechas aunque el editor tenga el foco azul
                if (navFocus === 'TAC' && document.querySelector('#tab-simulador.active')) {
                    e.preventDefault();
                    if (e.key === 'ArrowDown') step();
                    else stepBack();
                }
                // Si navFocus es 'EDITOR', el navegador actuará normalmente (moviendo el cursor dentro del textarea)
            });
        }

        if (window.history.replaceState) window.history.replaceState(null, null, window.location.href);

        // Lógica de importación de archivos
        document.getElementById('import_file').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (!file) return;

            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('source_code').value = e.target.result;
            };
            reader.readAsText(file);
        });
    </script>
</body>
</html>
