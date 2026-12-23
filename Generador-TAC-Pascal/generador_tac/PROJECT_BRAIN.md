# Mantenimiento del generador TAC

El proyecto traduce un subconjunto de Pascal a código intermedio. Para localizar un fallo, empieza por el primer punto donde el resultado se aparta de lo esperado.

## Dónde revisar un cambio

| Síntoma | Primera comprobación |
| --- | --- |
| El analizador rechaza una construcción válida. | Revisa el [parser](../analizador_semantico/core/parser.php) y los diagnósticos de la copia del analizador incluida en este repositorio. |
| Una sentencia desaparece de la salida. | Compara su campo `type` con [NodeTypes](tac-generator/nodes/NodeTypes.php) y busca el caso correspondiente en [ASTWalker](tac-generator/core/ASTWalker.php). |
| Una operación usa un temporal antes de calcularlo. | Revisa las dependencias que registra `flattenExpression()` y la selección de operaciones disponibles. |
| Un salto apunta a una etiqueta ausente. | Compara la lista antes y después de `InstructionList::optimize()`. |
| Una instrucción señala otra línea del editor. | Sigue el [recorrido del número de línea](Arquitectura_Software_TAC.md) hasta el navegador. |

Que el analizador reconozca una sentencia no garantiza que exista una traducción. Por ejemplo, el generador carece de un caso específico para `repeat...until`. Comprueba la salida antes de usar esa construcción en un ejercicio.

## Criterios para ampliar la traducción

Mantén las comprobaciones de tipos en el analizador semántico. Si cambia la estructura de un nodo, revisa primero las claves que entrega el parser. Una asignación lleva el nombre de destino en `identifier`, mientras que una referencia simple lo lleva en `name`.

Usa `TempManager::newTemp()` para resultados parciales y `LabelManager::newLabel()` para destinos de salto. Escribir nombres fijos puede hacer que dos ciclos anidados compartan una etiqueta. Conserva la línea de origen al añadir cada instrucción.

En una operación binaria caben dos operandos y un destino. Para `a + b * c`, guarda el producto en un temporal antes de emitir la suma. La [tabla de transformación](Tabla_Transformacion_AST_TAC.md) muestra las excepciones que requieren varias instrucciones.

## Pruebas de regresión

Inicia el [simulador local](../../README.md) e importa cada archivo. Pulsa **Compilar** y después **Completo**.

| Ejercicio | Resultado que conviene comprobar |
| --- | --- |
| [Expresión con paréntesis](Ejercicios/ejercicio_02.pas) | La división usa el numerador y el denominador ya calculados. |
| [Condición compuesta](Ejercicios/ejercicio_03.pas) | La comparación inicial combina dos resultados parciales. |
| [Dos ramas](Ejercicios/ejercicio_08.pas) | La primera rama salta al final para evitar la segunda. |
| [Ciclo](Ejercicios/ejercicio_09.pas) | El salto de regreso conduce a la prueba del contador. |
| [Llamada con resultado](Ejercicios/ejercicio_10.pas) | La llamada a `suma` guarda el resultado y libera ocho bytes. |
| [Negación lógica](Ejercicios/ejercicio_20.pas) | La prueba de `special_ready` compara su valor con cero. |

Compila dos veces el mismo archivo. La numeración debe comenzar en el mismo punto y la segunda salida debe contener una sola copia del programa.
