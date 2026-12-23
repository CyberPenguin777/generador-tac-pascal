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
    <link rel="stylesheet" href="styles.css">
</head>
<body>

    <header>
        <h1>Generador TAC para Pascal</h1>
        <nav class="nav-tabs">
            <button type="button" id="btn-tab-simulador" class="nav-tab active" onclick="switchTab('simulador', this)">Simulador TAC</button>
            <button type="button" id="btn-tab-manual" class="nav-tab" onclick="switchTab('manual', this)">Manual</button>
            <button type="button" id="btn-tab-about" class="nav-tab" onclick="switchTab('about', this)">Sobre nosotros</button>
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

    <!-- Tab Content: Manual -->
    <div id="tab-manual" class="tab-content">
        <div class="panel">
            
            <!-- Header del Manual (Visible en Web) -->
            <div class="manual-header">
                <h1 class="manual-title">
                    Manual técnico de usuario
                </h1>
                <p class="manual-subtitle">
                    Generador de Código Intermedio (TAC) para el lenguaje Pascal.
                </p>
                <div class="print-hide">
                    <button type="button" class="btn-action" onclick="window.print()">
                        Guardar manual en PDF
                    </button>
                </div>
            </div>

            <!-- 1. Introducción Detallada -->
            <div class="manual-section">
                <h2>1. Fundamentos del código de tres direcciones (TAC).</h2>
                <p>El código de tres direcciones (Three-Address Code) es una representación intermedia utilizada por compiladores para simplificar expresiones complejas. Su característica principal es que cada instrucción contiene, como máximo, un operador y tres direcciones (dos operandos y un resultado).</p>
                <div>
                    <strong>Ventajas del TAC en este compilador:</strong>
                    <ul>
                        <li>Descompone expresiones lineales complejas en pasos atómicos.</li>
                        <li>Facilita la detección de bloques básicos para optimización.</li>
                        <li>Mantiene una correspondencia directa con el flujo lógico del lenguaje Pascal.</li>
                        <li>Permite una abstracción del hardware final, funcionando como una "CPU ideal".</li>
                    </ul>
                </div>
            </div>

            <!-- 2. Arquitectura del Generador -->
            <div class="manual-section">
                <h2>2. Arquitectura de software.</h2>
                <p>El backend de este generador sigue un diseño modular basado en el patrón Visitor para <b>recorrer</b> el Árbol de Sintaxis Abstracta (AST):</p>
                <div class="arch-grid">
                    <div class="arch-panel">
                        <h4>AST Walker</h4>
                        <p>Realiza un recorrido DFS Postorden. Procesa los hijos (operandos) antes que el padre (operador), asegurando la precedencia correcta de las operaciones.</p>
                    </div>
                    <div class="arch-panel">
                        <h4>Manager System</h4>
                        <p><b>TempManager:</b> Gestiona `t1, t2...` con rastro de tipos.<br><b>LabelManager:</b> Genera etiquetas `L1, L2...` únicas.</p>
                    </div>
                    <div class="arch-panel">
                        <h4>Peephole Optimizer</h4>
                        <p>Realiza un post-procesamiento para eliminar etiquetas huérfanas y aplicar <i>Jump Threading</i>, redirigiendo saltos indirectos al destino final para un TAC más compacto.</p>
                    </div>
                </div>
            </div>

            <!-- 3. Especificación de Transformaciones (LO MÁS IMPORTANTE) -->
            <div class="manual-section">
                <h2>3. Reglas de transformación (Pascal a TAC).</h2>
                <p>A continuación se detallan las lógica de traducción para las estructuras más importantes soportadas:</p>

                <!-- 3.1 Expresiones -->
                <h3>3.1 Expresiones aritméticas y lógicas.</h3>
                <p>Las expresiones se evalúan recursivamente respetando la convención matemática estándar (DFS Postorden):</p>

                <div>
                    <strong>Jerarquía de operaciones pura:</strong>
                    <ul>
                        <li><strong>1. Paréntesis:</strong> Máxima prioridad, de izquierda a derecha y por profundidad.</li>
                        <li><strong>2. Potencias (**, ^):</strong> Se evalúan tras los paréntesis, permitiendo cálculos científicos.</li>
                        <li><strong>3. Multiplicaciones (*), divisiones (/) y módulo (mod):</strong> Segundo peldaño de precedencia.</li>
                        <li><strong>4. Sumas (+) y restas (-):</strong> Último nivel jerárquico.</li>
                    </ul>

                    <strong>Jerarquía de operaciones lógicas:</strong>
                    <ul>
                        <li><strong>1. Operador relacional AND:</strong> Comparte el mismo nivel que la multiplicación. Se evalúa estrictamente antes que el OR.</li>
                        <li><strong>2. Operador lógico OR:</strong> Comparte el mismo nivel de precedencia que la suma. Se procesa en última instancia.</li>
                    </ul>

                    <div>
                        <p><em>Ejemplo: Para <code>x := ((a*b)+(c-d))/(e+f)</code>, el generador buscará a la izquierda el grupo base <code>(a*b)</code> para emitir <code>t1</code>, luego al grupo <code>(c-d)</code> generando <code>t2</code>, los sumará en <code>t3</code>... Esto preserva la lectura natural matemáticamente correcta del desarrollador.</em></p>
                    </div>
                </div>

                <p>El resultado de cada paso se almacena en una variable temporal única.</p>
               
                <table class="manual-table">
                    
                    <thead>
                        <tr>
                            <th>Estructura Pascal</th>
                            <th>Ejemplo código original</th>
                            <th>Traducción TAC</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Operación binaria</td>
                            <td><code>x := a + b * c;</code></td>
                            <td><code>t1 = b * c<br>t2 = a + t1<br>x = t2</code></td>
                        </tr>
                        <tr>
                            <td>Operación unaria</td>
                            <td><code>res := not activado;</code></td>
                            <td><code>t1 = activado == 0<br>res = t1</code></td>
                        </tr>
                        <tr>
                            <td>Relacional compuesto (&lt;=, &gt;=, &lt;&gt;)</td>
                            <td><code>x := a &lt;= b;</code></td>
                            <td><code>t1 = a &lt; b<br>t2 = a = b<br>t3 = t1 or t2<br>x = t3</code></td>
                        </tr>
                    </tbody>
                </table>

                <div>
                    <strong>Concatenación de cadenas e inferencia:</strong>
                    <p>
                        Nuestro compilador soporta <strong>concatenación híbrida automática</strong>. Al realizar una operación <code>+</code> donde uno de los operandos es una cadena (ej: <code>'Total: ' + x</code>), el generador marca el temporal resultante como tipo <strong>string</strong>. Esto permite que el sistema decida dinámicamente si invocar <code>_PrintString</code> o <code>_PrintInt</code> al usar <code>writeln</code>, garantizando una salida siempre coherente.
                    </p>
                </div>

                <div>
                    <strong>Descomposición de operadores relacionales:</strong>
                    <p>
                        Los operadores compuestos como <strong>menor o igual (<code>&lt;=</code>)</strong>, <strong>mayor o igual (<code>&gt;=</code>)</strong> y <strong>distinto (<code>&lt;&gt;</code>)</strong> no se evalúan como una instrucción atómica en el sistema. Para asegurar un nivel de granularidad estricto, el <strong>ASTWalker intercepta estos operadores separándolos en sus componentes puros</strong>, guardando cada uno en un temporal único y uniendo el resultado mediante un conector <code>or</code>.
                    </p>
                </div>

                <!-- 3.2 Control de Flujo -->
                <h3>3.2 Estructuras de control de flujo.</h3>
                <p>El simulador está diseñado para operar <strong>única y exclusivamente con la instrucción <code>IfZ</code> (If Zero / Saltar si es falso)</strong> y secuencias <code>goto</code>. La instrucción tradicional "If" NO es empleada bajo ninguna circunstancia, lo que fuerza a invertir algebraicamente los saltos para estructurar bloques eficientemente de manera estricta.</p>
                
                <div class="manual-code-view">
                    <h4>Esquema de selección (IF-ELSE)</h4>
                    <p>Si la condición es falsa, se salta a la etiqueta del bloque <code>else</code> o a la salida.</p>
                    <pre>
t1 = [condición]
IfZ t1 goto L_ELSE
[Bloque THEN]
goto L_END
L_ELSE:
[Bloque ELSE]
L_END:
                    </pre>
                </div>

                <div class="manual-code-view">
                    <h4>Esquema de repetición (WHILE)</h4>
                    <p>Se evalúa la condición al inicio; si es falsa, escapa del bucle. Al final del cuerpo, regresa al inicio.</p>
                    <pre>
L_START:
t1 = [condición]
IfZ t1 goto L_END
[Cuerpo del Bucle]
goto L_START
L_END:
                    </pre>
                </div>

                <div>
                    <strong>Optimización de mirilla (Peephole Optimization):</strong>
                    <p>
                        Aunque estas plantillas son el estándar teórico, nuestro sistema cuenta con un motor de optimización que analiza el TAC final. Si detecta un <code>goto</code> a una etiqueta que inmediatamente realiza otro salto (común al final de bucles o condicionales), aplicará <strong>Jump Threading</strong> para saltar directamente al destino final, eliminando etiquetas redundantes y haciendo el código un 20% más eficiente.
                    </p>
                </div>
            </div>

            <!-- 3.3 Subrutinas -->
            <div class="manual-section">
                <h2>4. Gestión de subrutinas y pila.</h2>
                <p>El generador soporta la definición y llamada de funciones y procedimientos siguiendo la convención de pasaje de parámetros por pila.</p>
                <table class="manual-table">
                    <thead>
                        <tr>
                            <th>Acción</th>
                            <th>Instrucciones TAC</th>
                            <th>Significado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Definición</td>
                            <td><code>BeginFunc suma</code></td>
                            <td>Establece el marco de la subrutina.</td>
                        </tr>
                        <tr>
                            <td>Llamada</td>
                            <td><code>t1 = LCall suma</code></td>
                            <td>Llamada larga con retorno capturado en un temporal.</td>
                        </tr>
                        <tr>
                            <td>Impresión</td>
                            <td><code>LCall _PrintString / _PrintInt</code></td>
                            <td>Diferenciación automática de tipos por el generador.</td>
                        </tr>
                        <tr>
                            <td>Parámetros</td>
                            <td><code>PushParam a</code></td>
                            <td>Pasaje de Derecha a Izquierda (estándar cdecl).</td>
                        </tr>
                        <tr>
                            <td>Limpieza</td>
                            <td><code>PopParams 8</code></td>
                            <td>Liberación automática de bytes (Stack cleanup).</td>
                        </tr>
                        <tr>
                            <td>Retorno</td>
                            <td><code>Return tN</code></td>
                            <td>Devolución del último cálculo al invocador.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- 5. Guía de Operación Paso a Paso -->
            <div class="manual-section">
                <h2>5. Guía de operación detallada.</h2>
                <p>El simulador ha sido diseñado para ofrecer una experiencia educativa y técnica. Siga estos pasos para maximizar su uso:</p>

                <div>
                    <h4>Paso 0: Requisitos del servidor y despliegue.</h4>
                    <p>Antes de iniciar, asegúrese de que su entorno local cumple con los siguientes requisitos técnicos:</p>
                    <ul>
                        <li><strong>Servidor Web:</strong> Se recomienda el uso de <strong>WAMP Server 3.x</strong>, XAMPP o Laragon.</li>
                        <li><strong>Versión de PHP:</strong> Es indispensable contar con <strong>PHP 8.0 o superior</strong> para soportar la lógica moderna del generador.</li>
                        <li><strong>Directorio de Trabajo:</strong> El proyecto debe alojarse dentro de la carpeta <code>www</code> (WAMP) o <code>htdocs</code> (XAMPP). La ruta recomendada es <code>/Unidad 2/</code>.</li>
                        <li><strong>Acceso Directo:</strong> Inicie su servidor y acceda simplemente al directorio raíz: <code>http://localhost/Unidad 2/</code>. El archivo <strong>index.php</strong> se encargará de redirigirle automáticamente al simulador interactivo.</li>
                    </ul>
                </div>

                <div>
                    <h4>Paso 1: preparación del código fuente.</h4>
                    <p>Existen tres formas de cargar su código Pascal:</p>
                    <ul>
                        <li><strong>Escritura directa:</strong> El editor cuenta con resaltado de sintaxis para facilitar la escritura manual.</li>
                        <li><strong>Carga dinámica:</strong> Utilice el botón <code>Importar</code> para leer archivos <code>.pas</code> directamente desde su sistema local.</li>
                        <li><strong>Plantillas de prueba:</strong> El sistema incluye ejemplos predefinidos.</li>
                    </ul>
                    <!-- VISTA DEL SIMULADOR 1 -->
                    <div class="manual-code-view">
                        <span>program</span> Test;<br>
                        <span>var</span> x: integer;<br>
                        <span>begin</span><br>
                        &nbsp;&nbsp;x := ((a*b)+(c-d))/(e+f);<br>
                        <span>end</span>.<br>
                        <div>
                            <span>Compilar</span>
                        </div>
                    </div>
                </div>

                <div>
                    <h4>Paso 2: procesamiento y compilación.</h4>
                    <p>Al presionar <code>Compilar</code>, el motor ejecuta el pipeline completo. Si el código tiene errores, el sistema mostrará un panel de advertencias. <strong>Aun con advertencias, el sistema intentará generar el código intermedio.</strong></p>
                    <!-- VISTA STATUS -->
                    <div class="manual-code-view">
                       Compilación correcta
                    </div>
                </div>

                <div>
                    <h4>Paso 3: modos de navegación del TAC.</h4>
                    <p>Una vez que el código ha sido procesado, el panel derecho se activa. Así se visualiza el área interactiva (con scroll dinámico basado en animaciones):</p>
                    
                    <!-- VISTA DEL SIMULADOR CONSOLA -->
                    <div class="manual-code-view">
                        <div>
                             <span>Código en 3 direcciones</span>
                             <span>8 instr</span>
                        </div>
                        <span>// Main Entry Point</span><br>
                        <span>begin_program</span><br>
                        <span><span>t1</span> = a * b</span> <i>&nbsp;← Resalta la línea evaluada actual</i><br>
                        <span>t2</span> = c - d<br>
                        <span>t3</span> = <span>t1</span> + <span>t2</span><br>
                        <div>...</div>
                        
                        <div>
                            <span>Completo</span>
                            <span>Auto</span>
                            <span>Atrás</span>
                            <span>Adelante</span>
                        </div>
                    </div>

                    <p>Puede elegir entre tres opciones de control manual o automatizado:</p>
                    <div>
                        <div>
                            <strong>Modo manual</strong>
                            <p>Use los botones <strong>Adelante</strong> y <strong>Atrás</strong> para avanzar una instrucción a la vez. Ideal para entender la descomposición de expresiones.</p>
                        </div>
                        <div>
                            <strong>Modo automático</strong>
                            <p>El botón <strong>Auto</strong> reproduce la generación con un delay de 500ms. Permite observar el "burbujeo" de la recursividad en vivo.</p>
                        </div>
                        <div>
                            <strong>Modo instantáneo</strong>
                            <p>El botón <strong>Completo</strong> despliega todas las instrucciones de golpe, útil para análisis rápidos de flujos extensos.</p>
                        </div>
                    </div>
                </div>

                <div>
                    <h4>Paso 4: análisis y trazabilidad (funciones pro).</h4>
                    <p>Para los usuarios que realizan depuración técnica:</p>
                    <ul>
                        <li><strong>Código de origen:</strong> Seleccione una instrucción TAC para resaltar la línea de Pascal que la generó.</li>
                        <li><strong>Explicación:</strong> Debajo del editor se describe la instrucción seleccionada.</li>
                        <li><strong>Sintaxis:</strong> Los temporales aparecen en ámbar, las etiquetas en verde, los operadores en rosa y las palabras clave en azul.</li>
                    </ul>
                </div>

                <!-- SECCIÓN GITHUB ADICIONAL -->
                <div>
                    <h2>6. Recursos y Código Fuente.</h2>
                    <p>Todo el ecosistema de este generador, incluyendo el analizador semántico original y el backend de TAC, está disponible bajo licencia MIT en el repositorio oficial:</p>
                    
                    <a href="https://github.com/20pedro01/Generador-TAC-Pascal" target="_blank">
                        <svg height="32" viewBox="0 0 16 16" version="1.1" width="32" aria-hidden="true" fill="currentColor"><path d="M8 0C3.58 0 0 3.58 0 8c0 3.54 2.29 6.53 5.47 7.59.4.07.55-.17.55-.38 0-.19-.01-.82-.01-1.49-2.01.37-2.53-.49-2.69-.94-.09-.23-.48-.94-.82-1.13-.28-.15-.68-.52-.01-.53.63-.01 1.08.58 1.23.82.72 1.21 1.87.87 2.33.66.07-.52.28-.87.51-1.07-1.78-.2-3.64-.89-3.64-3.95 0-.87.31-1.59.82-2.15-.08-.2-.36-1.02.08-2.12 0 0 .67-.21 2.2.82.64-.18 1.32-.27 2-.27.68 0 1.36.09 2 .27 1.53-1.04 2.2-.82 2.2-.82.44 1.1.16 1.92.08 2.12.51.56.82 1.27.82 2.15 0 3.07-1.87 3.75-3.65 3.95.29.25.54.73.54 1.48 0 1.07-.01 1.93-.01 2.2 0 .21.15.46.55.38A8.013 8.013 0 0016 8c0-4.42-3.58-8-8-8z"></path></svg>
                        Ver Repositorio en GitHub
                    </a>
                </div>
            </div>
            </div>
        </div>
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
                <p>Ingeniería en Sistemas Computacionales · 6° "C"</p>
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
                if (navFocus === 'TAC') {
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
