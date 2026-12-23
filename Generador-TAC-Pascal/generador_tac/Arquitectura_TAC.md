# Cómo se genera el código de tres direcciones

El árbol de sintaxis abstracta (AST) representa la estructura del programa. El código de tres direcciones (TAC) expresa esa estructura como una secuencia de instrucciones. En `t1 = a + b` hay dos operandos y un destino. Una copia como `x = t1` necesita solo dos nombres.

## Dependencias entre operaciones

El [ejercicio 2](Ejercicios/ejercicio_02.pas) calcula `x := ((a * b) + (c - d)) / (e + f)`. El árbol separa el numerador del denominador.

```mermaid
graph TD
    A["Asignar a x"] --> B["Dividir"]
    B --> C["Sumar los resultados"]
    B --> D["e + f"]
    C --> E["a * b"]
    C --> F["c - d"]
```

El generador recorre la expresión y anota qué resultados necesita cada operación. Cuando todos sus operandos están disponibles, la operación puede emitirse. El nombre temporal permite recuperar el resultado en otra instrucción.

| Instrucción del ejercicio 2 | Qué se obtiene |
| --- | --- |
| `t1 = a * b` | Primer término del numerador |
| `t2 = c - d` | Segundo término del numerador |
| `t3 = t1 + t2` | Numerador completo |
| `t4 = e + f` | Denominador |
| `t5 = t3 / t4` | Cociente |
| `x = t5` | Valor asignado a la variable de Pascal |

Si varias operaciones están listas, [ASTWalker](tac-generator/core/ASTWalker.php) da prioridad al nivel de paréntesis más profundo. A igual profundidad considera primero el grupo que apareció antes. Dentro del mismo grupo compara la precedencia de los operadores y resuelve los empates por posición en la expresión.

Esto explica por qué el [ejercicio 1](../README.md) intercala una división entre dos operaciones del lado izquierdo. Leer la fórmula de izquierda a derecha no basta para predecir la numeración de los temporales.

## Decisiones y saltos

En el [ejercicio 8](Ejercicios/ejercicio_08.pas), la condición `x > 0` determina qué valor se guarda en `y`. Este es el fragmento que corresponde al `if`.

```text
t1 = x > 0
IfZ t1 goto L1
y = x
goto L2
L1:
t2 = - x
y = t2
L2:
```

Si `x` vale 7, la condición es verdadera. Se asigna `y = x` y el salto a `L2` evita la segunda rama. Si vale −7, `IfZ` dirige el control a `L1` y la negación produce 7. En ambos recorridos la ejecución continuaría en `L2`.

Una etiqueta identifica una posición. A diferencia de un temporal, no almacena un resultado. El simulador permite inspeccionar ambas ramas aunque una ejecución concreta solo visite una de ellas.

## Ciclos y simplificación de saltos

En el [ejercicio 9](Ejercicios/ejercicio_09.pas), la etiqueta de entrada precede a la comparación `i < 10`. Al terminar el cuerpo del `while`, el salto de regreso obliga a evaluar otra vez la condición con el valor actualizado de `i`.

La [lista de instrucciones](tac-generator/output/InstructionList.php) simplifica algunos recorridos. Si `L1:` conduce directamente a `goto L2`, un salto dirigido a `L1` puede apuntar a `L2`. Después se retiran etiquetas que ya no reciben saltos. Una secuencia con números de etiqueta discontinuos puede ser válida.

## Referencia

A. V. Aho, M. S. Lam, R. Sethi y J. D. Ullman, *Compilers: Principles, Techniques, and Tools*, 2.ª edición, capítulo 6. El capítulo describe el código intermedio y la traducción del flujo de control. La [tabla de transformación](Tabla_Transformacion_AST_TAC.md) recoge la notación de este simulador.
