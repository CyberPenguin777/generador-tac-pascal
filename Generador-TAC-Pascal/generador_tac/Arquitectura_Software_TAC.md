# Implementación del generador en PHP

El [punto de entrada](../index.php) redirige al [simulador](tac-generator/ui/visualizador_tac.php). Al pulsar **Compilar**, el navegador envía el texto de Pascal en el campo `source_code` de una petición POST.

## Del texto al árbol

El [analizador léxico](../analizador_semantico/core/lexer.php) separa el texto en unidades llamadas *tokens*. Por ejemplo, `:=` se reconoce como una sola unidad. El [analizador sintáctico](../analizador_semantico/core/parser.php) organiza los tokens en un árbol de arreglos asociativos de PHP.

El [analizador semántico](../analizador_semantico/core/semanticAnalyzer.php) consulta la [tabla de símbolos](../analizador_semantico/core/symbolTable.php) para comprobar los nombres y sus tipos. Los diagnósticos se registran en [ErrorHandler](../analizador_semantico/core/errorHandler.php).

La interfaz solicita la generación de TAC antes de consultar `hasCriticalErrors()`. Por eso puede mostrar instrucciones junto a un mensaje de error. Si la salida parece incoherente, revisa primero el programa de entrada.

## Qué ocurre durante una compilación

[`TACGenerator::generate()`](tac-generator/core/TACGenerator.php) recibe el árbol y devuelve texto. Cada llamada vacía la lista de instrucciones y reinicia los contadores. El primer temporal vuelve a ser `t1` aunque la compilación anterior haya creado otros.

| Componente | Responsabilidad |
| --- | --- |
| [NodeTypes](tac-generator/nodes/NodeTypes.php) | Define los nombres de nodos que reconoce el generador. |
| [ASTWalker](tac-generator/core/ASTWalker.php) | Recorre las sentencias y obtiene el resultado de cada expresión. |
| [TempManager](tac-generator/managers/TempManager.php) | Reserva un nombre para cada resultado parcial. |
| [LabelManager](tac-generator/managers/LabelManager.php) | Numera los destinos de los saltos. |
| [InstructionList](tac-generator/output/InstructionList.php) | Conserva las instrucciones en orden y simplifica los saltos antes de producir la salida. |

En `ASTWalker`, `generateStatement()` procesa una sentencia. Para una asignación, solicita a `generateExpression()` el valor que debe copiar. Si hay varias operaciones, `flattenExpression()` registra sus dependencias y `scheduleAndEmitOps()` decide el [orden de evaluación](Arquitectura_TAC.md).

## Cómo se resalta la línea de origen

El generador entrega el texto mediante `toString()`. Para la vista interactiva, el simulador llama a `toJson()`. Cada registro conserva la instrucción en `instr` y una explicación en `explain`. El campo `line` indica la línea de Pascal o vale `null` cuando no hay una línea asociada.

En el [ejercicio 1](Ejercicios/ejercicio_01.pas), la tercera instrucción visible es `t1 = a + b`. Su campo `line` vale 4. El número de instrucción y la línea del programa corresponden a posiciones distintas.

Si el texto generado es correcto pero se resalta otra línea, compara el campo `line` del nodo con el que recibe `InstructionList::add()`. Si ambos coinciden, revisa `highlightSource()` en el simulador.
