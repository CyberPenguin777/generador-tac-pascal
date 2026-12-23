# Correspondencia entre nodos del árbol y código TAC

El campo `type` de cada nodo indica cómo interpretarlo. Los nombres de la primera columna coinciden con [NodeTypes.php](tac-generator/nodes/NodeTypes.php). Los números de temporales y etiquetas dependen de las instrucciones que ya se hayan emitido.

## Programa y expresiones

| Nodo | Datos de entrada | Traducción |
| --- | --- | --- |
| `Program` | `functions` y `body` | Las subrutinas preceden a `main:`. El bloque principal empieza con `BeginFunc` y termina con `End`. |
| `Block` | `statements` | Se recorre cada sentencia en el orden del bloque. |
| `Assignment` | `identifier` y `expression` | Se calcula la expresión y se copia el resultado, por ejemplo `x = t1`. |
| `Identifier` | `name` | Se usa el nombre directamente. |
| `Literal` | `value` y `data_type` | Los booleanos se representan con `1` o `0`. El texto se escribe entre comillas dobles. |
| `ArrayAccess` | `name` e `index` | Una lectura con índice simple se representa como `datos[i]`. |
| `BinaryOp` | `left`, `operator` y `right` | Una operación como `a mod b` produce `t1 = a % b`. |
| `UnaryOp` | `operator` y `operand` | `-x` produce `t1 = - x`. Para `not listo` se compara `listo` con cero. |

## Comparaciones y lógica

El [ejercicio 3](Ejercicios/ejercicio_03.pas) combina varias comparaciones. La expresión `a >= b` se descompone en dos pruebas. Basta con que una sea verdadera.

```text
t1 = a > b
t2 = a == b
t3 = t1 || t2
```

Para `a <= b` se combinan las pruebas de menor e igual. Para `a <> b` se combinan menor y mayor. El operador `and` se escribe `&&` y `or` se representa con dos barras verticales. La igualdad se escribe `==` para distinguirla de una asignación.

## Control de flujo

| Nodo | Traducción |
| --- | --- |
| `IfStatement` | `IfZ` salta a la rama `else` cuando la condición es falsa. Si falta esa rama, salta al final. |
| `WhileStatement` | Una etiqueta marca la prueba. Un salto vuelve a ella después del cuerpo. |
| `ForStatement` | Se inicializa el contador y se comprueba el límite antes de cada vuelta. Con `to` se usa `<=` y se suma uno. Con `downto` se usa `>=` y se resta uno. |

El recorrido de `ForStatement` genera directamente la comparación del límite. Por eso puede aparecer `<=` en la cabecera de un ciclo aunque una comparación escrita en una expresión se descomponga en varias instrucciones.

## Subrutinas y operaciones de entrada y salida

| Nodo | Traducción |
| --- | --- |
| `FunctionDecl` y `ProcedureDecl` | El nombre identifica la entrada. El cuerpo queda entre `BeginFunc` y `EndFunc`. La función añade `Return`. |
| `FunctionCall` | El resultado de `LCall` se guarda en un temporal. |
| `ProcedureCall` | Se emite `LCall` sin guardar un resultado. |
| `WriteStatement` | La salida se dirige a `_PrintInt` o `_PrintString` según el argumento que reconoce el generador. |
| `ReadStatement` | Se pasan los nombres de destino y se emite `Call` con la rutina de lectura. |

En el [ejercicio 10](Ejercicios/ejercicio_10.pas), `r := suma(5, 3)` produce este fragmento dentro del bloque principal.

```text
PushParam 3
PushParam 5
t2 = LCall suma
PopParams 8
r = t2
```

La llamada coloca los argumentos en la pila en orden inverso. El generador cuenta cuatro bytes por argumento, de ahí el 8 de `PopParams`. El temporal `t1` ya se usó en el cuerpo de `suma`. El siguiente, `t2`, recibe el valor que devuelve la función.
